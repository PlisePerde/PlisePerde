<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Identity\CurrentSessionHash;
use App\Services\Identity\PasswordConfirmation;
use App\Services\Identity\SessionRevoker;
use App\Services\Identity\UserAgentLabel;
use App\Services\Localization\ShopClock;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Own active sessions and sign-out of every other device (T-1B.7.06). Needs the AuthenticateSession
 * middleware the panel already registers: the password hash in the session invalidates the other devices.
 */
final class ActiveSessions extends Page implements HasTable
{
    use InteractsWithTable;

    private const int USER_AGENT_LENGTH = 90;

    #[\Override]
    protected static ?string $slug = 'session';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    /**
     * Only the member's own sessions are listed, so every signed-in staff member may open it (RG-016).
     */
    public static function canAccess(): bool
    {
        return Auth::check();
    }

    public function getTitle(): string
    {
        return __('admin.sessions.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.sessions.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => array_column($this->sessions(), null, 'id'))
            ->columns([
                TextColumn::make('device')->label(__('admin.sessions.device'))->wrap()->tooltip(static fn (array $record): string => $record['agent']),
                TextColumn::make('current')
                    ->label(__('admin.sessions.status'))
                    ->badge()
                    ->color('success')
                    ->state(static fn (array $record): ?string => $record['current'] ? (string) __('admin.sessions.current') : null),
                TextColumn::make('ip')->label(__('admin.sessions.ip')),
                TextColumn::make('last_activity')->label(__('admin.sessions.last_activity')),
            ])
            ->recordActions([$this->closeOneAction()])
            ->paginated(false)
            ->emptyStateHeading(__('admin.sessions.empty'))
            ->emptyStateDescription(config('session.driver') === 'database' ? null : (string) __('admin.sessions.empty_driver'));
    }

    /**
     * @return list<array{id: string, device: string, agent: string, ip: string, last_activity: string, current: bool}>
     */
    public function sessions(): array
    {
        $current = session()->getId();

        $rows = DB::table('sessions')
            ->where('user_id', Auth::id())
            ->orderByDesc('last_activity')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (string) $row->id,
                'device' => UserAgentLabel::of((string) $row->user_agent) ?? (string) __('order_ops.sessions.unknown_device'),
                'agent' => mb_substr((string) $row->user_agent, 0, self::USER_AGENT_LENGTH),
                'ip' => (string) $row->ip_address,
                'last_activity' => app(ShopClock::class)->panelDateTime(now()->setTimestamp((int) $row->last_activity)),
                'current' => $row->id === $current,
            ])
            ->all();

        return array_values($rows);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('logoutOthers')
                ->label(__('admin.sessions.logout_others'))
                ->requiresConfirmation()
                ->schema([$this->passwordField()])
                ->action(function (array $data): void {
                    if (! $this->confirmsPassword((string) $data['password'])) {
                        return;
                    }

                    // The panel keeps this session by the new hash the guard writes; every other one is removed below.
                    Auth::logoutOtherDevices((string) $data['password']);
                    app(CurrentSessionHash::class)->refresh();
                    $current = $this->member();
                    $closed = app(SessionRevoker::class)->revokeAll($current, session()->getId());
                    $this->audit('other_sessions_closed', ['sessions' => $closed]);

                    Notification::make()->success()->title(__('admin.sessions.logged_out'))->send();
                }),
        ];
    }

    private function closeOneAction(): Action
    {
        return Action::make('closeSession')
            ->label(__('order_ops.sessions.close'))
            ->color('danger')
            ->visible(static fn (array $record): bool => ! $record['current'])
            ->requiresConfirmation()
            ->modalDescription(__('order_ops.sessions.close_help'))
            ->schema([$this->passwordField()])
            ->action(function (array $record, array $data): void {
                if (! $this->confirmsPassword((string) $data['password'])) {
                    return;
                }

                abort_if($record['id'] === session()->getId(), 403);
                $closed = app(SessionRevoker::class)->revokeOne($this->member(), (string) $record['id']);

                if (! $closed) {
                    Notification::make()->warning()->title(__('order_ops.sessions.already_closed'))->send();

                    return;
                }

                $this->audit('session_closed', ['device' => $record['device']]);
                Notification::make()->success()->title(__('order_ops.sessions.closed'))->send();
            });
    }

    private function passwordField(): TextInput
    {
        return TextInput::make('password')->label(__('admin.sessions.password'))->password()->required();
    }

    /**
     * The password check must not become a password guessing tool for a stolen session: the shared per-member counter of
     * PasswordConfirmation applies, and every refused attempt is written to the audit log.
     */
    private function confirmsPassword(string $password): bool
    {
        $confirmation = app(PasswordConfirmation::class);
        $member = $this->member();

        if ($confirmation->isBlocked($member)) {
            Notification::make()->danger()->title(__('admin.sessions.too_many'))->send();

            return false;
        }

        if (! $confirmation->check($member, $password)) {
            $this->audit('session_password_refused', []);
            Notification::make()->danger()->title(__('admin.sessions.wrong_password'))->send();

            return false;
        }

        return true;
    }

    private function member(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function audit(string $event, array $properties): void
    {
        app(AuditLogger::class)->record('auth', $event, 'Own sessions handled', $properties, $this->member(), $this->member());
    }
}
