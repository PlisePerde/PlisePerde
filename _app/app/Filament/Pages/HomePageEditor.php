<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Exceptions\Content\PageException;
use App\Filament\Concerns\HomeBlockFields;
use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Schemas\TranslationTabs;
use App\Filament\Support\ContentPreviewActions;
use App\Filament\Support\DefaultHomeSectionsAction;
use App\Filament\Support\RevisionHistoryAction;
use App\Models\Locale;
use App\Models\Page;
use App\Models\User;
use App\Services\Content\HomeDrafts;
use App\Services\Content\HomePageSaver;
use App\Services\Content\HomeSliderBlock;
use App\Services\Content\HomeStartingBlocks;
use App\Services\Content\Revisions\ContentSnapshot;
use App\Services\Content\Revisions\RevisionRestorer;
use App\Services\Localization\LanguageLabel;
use App\Services\Localization\Locales;
use App\Services\Localization\ShopClock;
use App\Services\Routing\ContentUrl;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page as PanelPage;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

/**
 * Blocks of the home page per language (docs/06-panels/blueprints/admin-home-page.md). A language uses its blocks only when it is
 * marked ready; otherwise the storefront keeps the default home layout. Work can be kept as a draft and previewed before it is
 * published (BN-01); every publication keeps a version that can be restored into the draft (BN-02).
 *
 * @property-read Schema $form
 */
final class HomePageEditor extends PanelPage
{
    use HasUnsavedDataChangesAlert;
    use HomeBlockFields;
    use ShowsMenuTabs;

    #[\Override]
    protected static ?string $slug = 'home-page';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    #[\Override]
    protected string $view = 'filament.pages.form-page';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var list<string> languages whose blocks are the default layout, not saved yet */
    #[Locked]
    public array $startingLanguages = [];

    /** The version of the page as this editor opened it. */
    #[Locked]
    public string $seenVersion = '';

    /** The draft as this editor opened it; empty when there was none. */
    #[Locked]
    public string $seenDraft = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('Update:Page');
    }

    public static function getNavigationLabel(): string
    {
        return __('home_content.admin.home_page.title');
    }

    public function getTitle(): string
    {
        return __('home_content.admin.home_page.title');
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
        $this->load();
    }

    public function getSubheading(): ?string
    {
        $draft = app(HomeDrafts::class)->find();

        if ($draft === null) {
            return $this->startingLanguages === [] ? null : (string) __('home_content.admin.home_page.starting_notice', ['languages' => implode(', ', array_map(static fn (string $code): string => LanguageLabel::of($code, app()->getLocale()), $this->startingLanguages))]);
        }

        return (string) __('content_followups.home.draft_notice', ['when' => app(ShopClock::class)->panelDateTime($draft['saved_at']), 'who' => $draft['saved_by'] ?? '—']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TranslationTabs::languages(static fn (Locale $locale): array => [
                Toggle::make('translations.'.$locale->code.'.is_ready')->label(__('home_content.admin.home_page.ready'))->helperText(__('home_content.admin.home_page.ready_help')),
                self::blocksField('translations.'.$locale->code.'.blocks'),
            ]),
        ])->statePath('data');
    }

    public function save(): void
    {
        $actor = $this->actor();

        $this->attempt(function () use ($actor): void {
            app(HomePageSaver::class)->save((array) $this->form->getState(), $actor, $this->seenVersion, $this->seenDraft);
            $this->remember();
        }, 'home_content.admin.home_page.saved');
    }

    public function saveDraft(): void
    {
        $actor = $this->actor();

        $this->attempt(function () use ($actor): void {
            app(HomeDrafts::class)->save((array) $this->form->getState(), $actor, $this->seenDraft);
            $this->remember();
        }, 'content_followups.home.draft_saved');
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')->label(__('home_content.admin.home_page.save'))
                ->authorize(static fn (): bool => self::canAccess())
                // A language marked ready goes live the moment it is saved.
                ->requiresConfirmation(fn (): bool => $this->hasReadyLanguage())
                ->modalDescription(__('order_ops.content.live_confirm'))
                ->action(fn () => $this->save()),
            Action::make('saveDraft')->label(__('content_followups.home.save_draft'))->color('gray')
                ->authorize(static fn (): bool => self::canAccess())
                ->action(fn () => $this->saveDraft()),
            ActionGroup::make($this->previewActions())->label(__('content_followups.home.preview'))->button()->color('gray'),
            Action::make('discardDraft')->label(__('content_followups.home.discard'))->color('danger')
                ->authorize(static fn (): bool => self::canAccess())
                ->visible(static fn (): bool => app(HomeDrafts::class)->find() !== null)
                ->requiresConfirmation()->modalDescription(__('content_followups.home.discard_help'))
                ->action(function (): void {
                    app(HomeDrafts::class)->discard($this->actor());
                    $this->load();
                    Notification::make()->success()->title(__('content_followups.home.discarded'))->send();
                }),
            $this->copyLanguage(),
            DefaultHomeSectionsAction::make(static fn (): bool => self::canAccess(), fn (string $language, array $blocks) => $this->appendBlocks($language, $blocks)),
            RevisionHistoryAction::make(
                static fn (): ?Page => app(HomePageSaver::class)->current(),
                fn (): array => $this->contentNow(),
                fn (string $revision) => $this->restore($revision),
                static fn (): bool => self::canAccess(),
                'content_followups.revisions.help_home',
            ),
            Action::make('viewOnSite')->label(__('order_ops.content.view_on_site'))->color('gray')->url(app(ContentUrl::class)->home(), shouldOpenInNewTab: true),
        ];
    }

    /**
     * The saved draft (or the published blocks without one) as visitors would see it, per language, through a signed address
     * that runs out.
     *
     * @return list<Action>
     */
    private function previewActions(): array
    {
        return array_values(app(Locales::class)->active()->map(static fn ($locale): Action => Action::make('preview_'.$locale->code)
            ->label((string) $locale->name)
            ->visible(static fn (): bool => self::canAccess() && app(HomePageSaver::class)->current() instanceof Page)
            ->url(static function () use ($locale): ?string {
                $page = app(HomePageSaver::class)->current();

                return $page instanceof Page ? ContentPreviewActions::signedUrl($page, (string) $locale->code) : null;
            }, shouldOpenInNewTab: true))->all());
    }

    /**
     * The block layout of one language as the starting point of another (BN-04). Only the form changes; the target is not
     * ready until its texts are translated.
     */
    private function copyLanguage(): Action
    {
        $languages = static fn (): array => app(Locales::class)->active()->mapWithKeys(static fn ($locale): array => [(string) $locale->code => LanguageLabel::of((string) $locale->code, app()->getLocale())])->all();

        return Action::make('copyLanguage')->label(__('content_followups.home.copy'))->color('gray')
            ->authorize(static fn (): bool => self::canAccess())
            ->modalDescription(__('content_followups.home.copy_help'))
            ->fillForm(static fn (): array => ['from' => app(Locales::class)->default()->code])
            ->schema([
                Select::make('from')->label(__('content_followups.home.copy_from'))->required()->options($languages),
                Select::make('to')->label(__('content_followups.home.copy_to'))->required()->different('from')->options($languages),
            ])
            ->action(function (array $data): void {
                abort_unless(self::canAccess(), 403);
                $codes = app(Locales::class)->codes();
                abort_unless(in_array($data['from'], $codes, true) && in_array($data['to'], $codes, true) && $data['from'] !== $data['to'], 422);

                $copy = [];

                foreach ((array) ($this->data['translations'][$data['from']]['blocks'] ?? []) as $block) {
                    $copy[(string) Str::uuid()] = $block;
                }

                $this->data['translations'][$data['to']] = ['is_ready' => false, 'blocks' => $copy];
                Notification::make()->success()->title(__('content_followups.home.copied'))->send();
            });
    }

    /**
     * The slider opens a page, so it goes to the front, and only when the language has none; everything else goes to the end.
     *
     * @param  list<array<string, mixed>>  $blocks  stored blocks to add to the ones the language already has
     */
    private function appendBlocks(string $language, array $blocks): void
    {
        $row = (array) ($this->data['translations'][$language] ?? []);
        $current = (array) ($row['blocks'] ?? []);

        foreach ($blocks as $block) {
            $added = [(string) Str::uuid() => ['type' => $block['type'], 'data' => $this->formData($block)]];

            if ($block['type'] !== HomeSliderBlock::TYPE) {
                $current += $added;
            } elseif (! in_array(HomeSliderBlock::TYPE, array_column($current, 'type'), true)) {
                $current = $added + $current;
            }
        }

        $this->data['translations'][$language] = ['is_ready' => (bool) ($row['is_ready'] ?? false), 'blocks' => $current];
    }

    /**
     * The repeater of a block keys its items by an id, as the form does for the ones it adds itself.
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function formData(array $block): array
    {
        foreach (['items', 'slides'] as $repeater) {
            if (is_array($block[$repeater] ?? null)) {
                $block[$repeater] = collect($block[$repeater])->mapWithKeys(static fn (mixed $item): array => [(string) Str::uuid() => $item])->all();
            }
        }

        return $block;
    }

    private function restore(string $revision): void
    {
        $actor = $this->actor();
        $page = app(HomePageSaver::class)->current();
        abort_unless($page instanceof Page, 404);

        $this->attempt(function () use ($actor, $page, $revision): void {
            app(RevisionRestorer::class)->restore($page, $revision, $actor, $this->seenDraft);
            $this->load();
        }, 'content_followups.revisions.restored_to_draft');
    }

    /**
     * What a version is compared with: the draft, or the published page while there is none.
     *
     * @return array{v: int, translations: array<string, array<string, mixed>>}
     */
    private function contentNow(): array
    {
        $draft = app(HomeDrafts::class)->find();
        $page = app(HomePageSaver::class)->current();

        return match (true) {
            $draft !== null => ContentSnapshot::canonical($draft['translations']),
            $page instanceof Page => app(ContentSnapshot::class)->of($page),
            default => ContentSnapshot::canonical([]),
        };
    }

    private function load(): void
    {
        $draft = app(HomeDrafts::class)->find();
        $this->form->fill($draft === null ? $this->withStartingBlocks(self::stateOf(app(HomePageSaver::class)->current())) : self::stateFrom($draft['translations']));
        $this->remember();
    }

    /**
     * A language without blocks shows the default layout on the shop; the editor opens with that very layout, marked ready,
     * so saving keeps it on the page and every part of it can be changed (spec 068).
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function withStartingBlocks(array $state): array
    {
        $this->startingLanguages = [];

        foreach (app(Locales::class)->active() as $locale) {
            $code = (string) $locale->code;

            if (($state['translations'][$code]['blocks'] ?? []) !== []) {
                continue;
            }

            $this->startingLanguages[] = $code;
            $state['translations'][$code] = ['is_ready' => true, 'blocks' => array_map(static fn (array $block): array => ['type' => $block['type'], 'data' => $block], app(HomeStartingBlocks::class)->for($code))];
        }

        return $state;
    }

    private function remember(): void
    {
        $this->seenVersion = app(HomePageSaver::class)->version();
        $this->seenDraft = app(HomeDrafts::class)->version();
        $this->rememberData();
    }

    private function actor(): User
    {
        abort_unless(self::canAccess(), 403);
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }

    /**
     * @param  Closure(): void  $step
     */
    private function attempt(Closure $step, string $done): void
    {
        try {
            $step();
        } catch (PageException $exception) {
            Notification::make()->danger()->title(__('admin.pages.errors.'.$exception->reason, ['locale' => Str::upper((string) $exception->locale)]))->send();

            return;
        }

        Notification::make()->success()->title(__($done))->send();
    }

    private function hasReadyLanguage(): bool
    {
        return array_any((array) ($this->data['translations'] ?? []), static fn (mixed $row): bool => is_array($row) && (bool) ($row['is_ready'] ?? false));
    }

    /**
     * The state the form starts from: the readiness and the blocks of every language.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(?Page $page): array
    {
        $translations = [];

        if ($page instanceof Page) {
            foreach ($page->translations as $translation) {
                $translations[$translation->locale] = ['is_ready' => $translation->is_ready, 'blocks' => (array) ($translation->content_blocks['blocks'] ?? [])];
            }
        }

        return self::stateFrom($translations);
    }

    /**
     * @param  array<array-key, array<string, mixed>>  $translations  locale => is_ready and stored blocks
     * @return array<string, mixed>
     */
    private static function stateFrom(array $translations): array
    {
        return ['translations' => array_map(static fn (array $row): array => [
            'is_ready' => (bool) ($row['is_ready'] ?? false),
            'blocks' => array_map(static fn (array $block): array => ['type' => $block['type'], 'data' => $block], array_values((array) ($row['blocks'] ?? []))),
        ], $translations)];
    }
}
