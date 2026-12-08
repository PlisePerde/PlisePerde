<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceRequests\Actions;

use App\Actions\Service\CreateWarrantyPartOrder;
use App\Exceptions\Checkout\LegalAcceptanceRequiredException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Service\ServiceRequestException;
use App\Filament\Schemas\OrderLineFields;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\MinorUnits;
use App\Services\Localization\ShopClock;
use App\Services\Localization\TypedDecimal;
use App\Services\Regions\BaseCurrency;
use App\Services\Service\ServicePaidWork;
use App\Services\Service\ServiceWarrantyOverride;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Case steps of a service request (docs/06-panels/blueprints/admin-service-request.md §7): the customer's files, the paid offer
 * and its answer, the warranty part order, the paid order and a case-specific warranty end date.
 */
final class ServiceCaseActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [self::downloadFile(), self::offerPaidWork(), self::recordPaidDecision(), self::createPartOrder(), self::setWarrantyEnd()];
    }

    private static function downloadFile(): Action
    {
        return Action::make('downloadFile')
            ->label(__('service_admin.download_file'))
            ->visible(static fn (ServiceRequest $record): bool => Auth::user()?->can('update', $record) === true && DB::table('service_request_files')->where('service_request_id', $record->id)->exists())
            ->schema([Select::make('file')->label(__('service_admin.file'))->required()->options(static fn (ServiceRequest $record): array => self::files($record->id))])
            ->action(static function (ServiceRequest $record, array $data): StreamedResponse {
                $actor = self::actor($record);
                $file = DB::table('service_request_files')->where('service_request_id', $record->id)->where('id', (int) $data['file'])->first();
                abort_if($file === null || ! Storage::disk('local')->exists((string) $file->path), 404);
                app(AuditLogger::class)->record('documents', 'downloaded', 'Service request file downloaded', ['document' => 'service_file', 'request' => $record->public_id], $record, $actor);

                return Storage::disk('local')->download((string) $file->path, 'service-'.$record->public_id.'-'.$file->id.'.'.pathinfo((string) $file->path, PATHINFO_EXTENSION), ['Content-Type' => (string) $file->mime_type]);
            });
    }

    private static function offerPaidWork(): Action
    {
        return Action::make('offerPaidWork')
            ->label(__('service_admin.offer_paid_work'))
            ->visible(static fn (ServiceRequest $record): bool => Auth::user()?->can('update', $record) === true && app(ServicePaidWork::class)->mayOffer($record))
            ->schema([
                TextInput::make('amount')->label(__('service_admin.amount', ['currency' => app(BaseCurrency::class)->code()]))->required()->maxLength(20),
                Textarea::make('description')->label(__('service_admin.work'))->required()->maxLength(1000),
            ])
            ->action(static function (ServiceRequest $record, array $data): void {
                $actor = self::actor($record);
                $typed = TypedDecimal::normalise((string) $data['amount']);
                $minor = $typed === null ? 0 : MinorUnits::parse($typed);

                if ($minor < 1) {
                    Notification::make()->title(__('service_admin.amount_invalid'))->danger()->send();

                    return;
                }

                self::run(static fn () => app(ServicePaidWork::class)->offer($record, $minor, (string) $data['description'], $actor));
            });
    }

    private static function recordPaidDecision(): Action
    {
        return Action::make('recordPaidDecision')
            ->label(__('service_admin.record_decision'))
            ->visible(static fn (ServiceRequest $record): bool => Auth::user()?->can('update', $record) === true && app(ServicePaidWork::class)->isOpen(self::row($record)))
            ->schema([
                Select::make('decision')->label(__('service_admin.decision'))->required()->options(['approved' => __('service_admin.decisions.approved'), 'declined' => __('service_admin.decisions.declined')]),
                Textarea::make('note')->label(__('service_admin.how_confirmed'))->required()->maxLength(500),
            ])
            ->action(static function (ServiceRequest $record, array $data): void {
                $actor = self::actor($record);
                self::run(static fn () => app(ServicePaidWork::class)->decide($record->public_id, $data['decision'] === ServicePaidWork::APPROVED, 'staff', $actor->id, (string) $data['note']));
            });
    }

    private static function createPartOrder(): Action
    {
        return Action::make('createPartOrder')
            ->label(__('service_admin.part_order'))
            ->visible(static fn (ServiceRequest $record): bool => Auth::user()?->can('update', $record) === true && app(CreateWarrantyPartOrder::class)->isOpen($record))
            ->schema([OrderLineFields::repeater(config()->integer('panel_limits.returns.max_replacement_lines'))])
            ->action(static function (ServiceRequest $record, array $data): void {
                $actor = self::actor($record);

                try {
                    $order = app(CreateWarrantyPartOrder::class)->handle($record, OrderLineFields::linesFrom((array) ($data['lines'] ?? [])), $actor);
                } catch (ServiceRequestException|InvalidConfigurationException|LegalAcceptanceRequiredException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                Notification::make()->title(__('service_admin.part_order_created', ['number' => $order->order_number]))->success()->send();
            });
    }

    private static function setWarrantyEnd(): Action
    {
        return Action::make('setWarrantyEnd')
            ->label(__('service_admin.warranty_end'))
            ->visible(static fn (ServiceRequest $record): bool => Auth::user()?->can('update', $record) === true && $record->status !== 'closed')
            ->schema([
                Select::make('component')->label(__('service_admin.component'))->required()->options(static fn (ServiceRequest $record): array => app(ServiceWarrantyOverride::class)->components($record)),
                DatePicker::make('end_date')->label(__('service_admin.end_date'))->required(),
                Textarea::make('note')->label(__('service_admin.reason'))->required()->maxLength(500),
            ])
            ->action(static function (ServiceRequest $record, array $data): void {
                $actor = self::actor($record);
                self::run(static fn () => app(ServiceWarrantyOverride::class)->set($record, (string) $data['component'], substr((string) $data['end_date'], 0, 10), (string) $data['note'], $actor));
            });
    }

    /**
     * @return array<int, string>
     */
    private static function files(int $requestId): array
    {
        $clock = app(ShopClock::class);

        return DB::table('service_request_files')->where('service_request_id', $requestId)->orderBy('id')->get()
            ->mapWithKeys(static fn (stdClass $file): array => [(int) $file->id => (str_starts_with((string) $file->mime_type, 'video/') ? __('service_admin.video') : __('service_admin.photo')).' #'.$file->id.($file->created_at === null ? '' : ' · '.$clock->panelDateTime((string) $file->created_at))])->all();
    }

    private static function row(ServiceRequest $record): stdClass
    {
        return DB::table('service_requests')->where('id', $record->id)->firstOrFail();
    }

    private static function actor(ServiceRequest $record): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->can('update', $record), 403);

        return $user;
    }

    /**
     * @param  callable(): mixed  $step
     */
    private static function run(callable $step): void
    {
        try {
            $step();
        } catch (ServiceRequestException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();

            return;
        }

        Notification::make()->title(__('admin.service.updated'))->success()->send();
    }
}
