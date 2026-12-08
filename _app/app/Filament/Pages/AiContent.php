<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AiContentType;
use App\Exceptions\Ai\AiContentException;
use App\Filament\Pages\Settings\IntegrationSettingsPage;
use App\Filament\Schemas\FormLayout;
use App\Filament\Support\AiAppliedLink;
use App\Filament\Support\AiHistoryTable;
use App\Filament\Widgets\Content\PendingDraftsTableWidget;
use App\Models\AiGeneration;
use App\Models\User;
use App\Services\Ai\AiContentApplier;
use App\Services\Ai\AiContentGenerator;
use App\Services\Ai\AiFactsLoader;
use App\Services\Ai\AiProviders;
use App\Services\Ai\AiTargetOptions;
use App\Services\Ai\AiUsageLimit;
use App\Services\Localization\Locales;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;

/**
 * AI content screen: generate, edit the preview, apply (docs/06-panels/blueprints/admin-ai-content.md, ICR-54..ICR-64).
 * Generating changes nothing; applying checks the permission again, refuses a conflicting product text and writes drafts only.
 *
 * @property-read Schema $form
 */
final class AiContent extends Page implements HasTable
{
    use InteractsWithTable;

    private const string PERMISSION = 'use_ai_content';

    #[\Override]
    protected static ?string $slug = 'ai-content';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public ?string $generationId = null;

    public string $preview = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(self::PERMISSION);
    }

    public static function getNavigationLabel(): string
    {
        return __('ai_content.title');
    }

    public function getTitle(): string
    {
        return __('ai_content.title');
    }

    public function mount(): void
    {
        $this->form->fill(['type' => AiContentType::ProductDescription->value, 'locale' => app(Locales::class)->default()->code]);
    }

    public function form(Schema $schema): Schema
    {
        $targets = app(AiTargetOptions::class);
        $typeOf = static fn (Get $get): ?AiContentType => AiContentType::tryFrom((string) $get('type'));

        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.content_request'), [
                Select::make('type')->label(__('ai_content.fields.type'))->required()->live()
                    ->options(collect(AiContentType::cases())->mapWithKeys(static fn (AiContentType $type): array => [$type->value => __('ai_content.types.'.$type->value)])->all()),
                Select::make('locale')->label(__('ai_content.fields.locale'))->required()
                    ->options(app(Locales::class)->active()->mapWithKeys(static fn ($locale): array => [(string) $locale->code => $locale->name.' ('.$locale->code.')'])->all()),
                Select::make('target_id')->label(__('ai_content.fields.target'))->searchable()
                    ->visible(static fn (Get $get): bool => $typeOf($get)?->needsTarget() ?? false)
                    ->required(static fn (Get $get): bool => $typeOf($get)?->needsTarget() ?? false)
                    ->getSearchResultsUsing(fn (string $search, Get $get): array => ($type = $typeOf($get)) instanceof AiContentType ? $targets->search($type, $search) : [])
                    ->getOptionLabelUsing(fn (mixed $value, Get $get): ?string => ($type = $typeOf($get)) instanceof AiContentType ? $targets->label($type, $value) : null),
                TextInput::make('topic')->label(__('ai_content.fields.topic'))->maxLength(config()->integer('ai.max_topic_chars'))
                    ->visible(static fn (Get $get): bool => $typeOf($get)?->needsTopic() ?? false)
                    ->required(static fn (Get $get): bool => $typeOf($get)?->needsTopic() ?? false),
                Textarea::make('instruction')->label(__('ai_content.fields.instruction'))->helperText(__('ai_content.fields.instruction_help'))->maxLength(config()->integer('ai.max_instruction_chars'))->rows(3)->columnSpanFull(),
            ]),
        ])->statePath('data');
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [PendingDraftsTableWidget::class];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(__('ai_content.not_configured'))->warning()->visible(fn (): bool => ! $this->providerReady())
                ->actions([
                    Action::make('openIntegrationSettings')->label(__('admin.settings.pages.integrations'))->color('gray')
                        ->url(fn (): string => IntegrationSettingsPage::getUrl())
                        ->visible(static fn (): bool => IntegrationSettingsPage::canAccess()),
                ]),
            Callout::make(__('ai_content.legal_warning'))->danger()->visible(fn (): bool => $this->selectedType() === AiContentType::LegalDraft),
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('generate'),
            $this->previewSection(),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return AiHistoryTable::make($table, function (AiGeneration $generation): void {
            $this->generationId = $generation->public_id;
            $this->preview = $generation->output;
        });
    }

    public function getSubheading(): string
    {
        $limit = app(AiUsageLimit::class);
        $days = config()->integer('ai.limits.usage_window_days');
        $own = $limit->tokensInWindow((int) Auth::id());
        $lines = [
            (string) __('order_ops.ai.usage', ['count' => $limit->madeToday((int) Auth::id()), 'limit' => config()->integer('ai.limits.per_day')]),
            (string) __('content_followups.ai.tokens_own', ['days' => $days, 'input' => Number::format($own['input'], locale: app()->getLocale()), 'output' => Number::format($own['output'], locale: app()->getLocale())]),
        ];

        if (AiHistoryTable::seesEverybody()) {
            $all = $limit->tokensInWindow(null);
            $lines[] = (string) __('content_followups.ai.tokens_all', ['input' => Number::format($all['input'], locale: app()->getLocale()), 'output' => Number::format($all['output'], locale: app()->getLocale())]);
        }

        return implode(' ', $lines);
    }

    private function previewSection(): Section
    {
        return Section::make(__('ai_content.preview'))
            ->description(__('ai_content.preview_help'))
            ->visible(fn (): bool => $this->generation() instanceof AiGeneration)
            ->schema([
                Textarea::make('preview')->label(__('ai_content.preview'))->hiddenLabel()->rows(12)->extraInputAttributes(['class' => 'tabular-nums'])->live(debounce: 500),
                $this->findingList(__('ai_content.facts_heading'), 'info', fn (): array => $this->catalogLines()),
                $this->findingList(__('ai_content.conflicts_heading'), 'danger', fn (): array => $this->findingLines($this->review()['conflicts'])),
                $this->findingList(__('ai_content.notes_heading'), 'warning', fn (): array => $this->findingLines($this->review()['notes'])),
            ]);
    }

    /**
     * @param  Closure(): list<string>  $lines
     */
    private function findingList(string $heading, string $color, Closure $lines): Callout
    {
        return Callout::make($heading)
            ->color($color)
            ->visible(fn (): bool => $lines() !== [])
            ->footer(fn (): array => [UnorderedList::make(array_map(Text::make(...), $lines()))]);
    }

    /**
     * @param  list<array{kind: string, found: string}>  $findings
     * @return list<string>
     */
    private function findingLines(array $findings): array
    {
        return array_map(static fn (array $finding): string => __('ai_content.kinds.'.$finding['kind']).': '.$finding['found'], $findings);
    }

    public function providerReady(): bool
    {
        return app(AiProviders::class)->isConfigured();
    }

    public function selectedType(): ?AiContentType
    {
        return AiContentType::tryFrom((string) ($this->data['type'] ?? ''));
    }

    public function generation(): ?AiGeneration
    {
        $user = Auth::user();

        if ($this->generationId === null || ! $user instanceof User) {
            return null;
        }

        return AiGeneration::query()->where('public_id', $this->generationId)->where('user_id', $user->id)->first();
    }

    /**
     * @return array{conflicts: list<array{kind: string, found: string}>, notes: list<array{kind: string, found: string}>}
     */
    public function review(): array
    {
        $generation = $this->generation();

        return $generation instanceof AiGeneration ? app(AiContentApplier::class)->review($generation, $this->preview) : ['conflicts' => [], 'notes' => []];
    }

    /**
     * Catalog values shown beside a product text so a person can compare them with the claims (ICR-64).
     *
     * @return list<string>
     */
    public function catalogLines(): array
    {
        $generation = $this->generation();

        if (! $generation instanceof AiGeneration || $generation->content_type !== AiContentType::ProductDescription) {
            return [];
        }

        return app(AiFactsLoader::class)->load($generation->content_type, $generation->target_id, $generation->locale)->lines ?? [];
    }

    public function canApply(): bool
    {
        $generation = $this->generation();

        return $generation instanceof AiGeneration && $generation->status === AiGeneration::STATUS_GENERATED && trim($this->preview) !== '' && $this->review()['conflicts'] === [];
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')->label(__('ai_content.generate'))->icon(Heroicon::OutlinedSparkles)
                ->disabled(fn (): bool => ! $this->providerReady())
                ->action(fn () => $this->generate()),
            Action::make('apply')->label(__('ai_content.apply'))->color('success')
                ->requiresConfirmation()->modalDescription(__('ai_content.apply_confirm'))
                ->disabled(fn (): bool => ! $this->canApply())
                ->action(fn () => $this->applyPreview()),
        ];
    }

    public function generate(): void
    {
        $user = $this->actor();
        $values = $this->form->getState();
        $type = AiContentType::from((string) $values['type']);

        try {
            $generation = app(AiContentGenerator::class)->generate(
                $user,
                $type,
                (string) $values['locale'],
                isset($values['target_id']) && $type->needsTarget() ? (int) $values['target_id'] : null,
                $type->needsTopic() ? (string) ($values['topic'] ?? '') : null,
                (string) ($values['instruction'] ?? ''),
            );
        } catch (AiContentException $exception) {
            $this->fail($exception);

            return;
        }

        $this->generationId = $generation->public_id;
        $this->preview = $generation->output;
        Notification::make()->success()->title(__('ai_content.generated'))->send();
    }

    public function applyPreview(): void
    {
        $user = $this->actor();
        $generation = $this->generation();

        if (! $generation instanceof AiGeneration) {
            return;
        }

        try {
            $appliedTo = app(AiContentApplier::class)->apply($generation, $this->preview, $user);
        } catch (AiContentException $exception) {
            $this->fail($exception);

            return;
        } catch (AuthorizationException) {
            Notification::make()->danger()->title(__('ai_content.errors.forbidden'))->send();

            return;
        }

        $url = AiAppliedLink::url($appliedTo);
        Notification::make()->success()->title(__('ai_content.applied_'.($generation->content_type->needsTarget() ? 'in_place' : 'draft')))
            ->actions($url === null ? [] : [Action::make('openTarget')->label(__('order_ops.ai.open_target'))->url($url)])
            ->send();
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->can(self::PERMISSION), 403);

        return $user;
    }

    private function fail(AiContentException $exception): void
    {
        Notification::make()->danger()->title(__('ai_content.errors.'.$exception->reason))->send();
    }
}
