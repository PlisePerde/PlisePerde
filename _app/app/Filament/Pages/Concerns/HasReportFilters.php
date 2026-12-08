<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Filament\Support\ReportPeriodFilters;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\View\PanelsRenderHook;

/**
 * The page-level filter form of a report page (docs/06-panels/blueprints/admin-dashboard-widgets.md §7): the form sits above the
 * widgets, opens on the default period and is never kept in the session, so a report always opens on a fresh range.
 */
trait HasReportFilters
{
    use HasFiltersForm;

    public function persistsFiltersInSession(): bool
    {
        return false;
    }

    public function mountHasReportFilters(): void
    {
        if (blank($this->filters)) {
            $this->filters = $this->defaultReportFilters();
        }

        $this->getFiltersForm()->fill($this->filters);
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columnSpanFull()->columns(['default' => 1, 'md' => 3])->schema($this->reportFilterFields()),
        ]);
    }

    /**
     * Filament draws the header widgets above the page body, so the filter form is the first part of the header-widget schema:
     * it stays on top while the page keeps the plan's header/footer split. Not hidden when a page has no header widgets.
     */
    #[Unexposed]
    public function headerWidgets(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('filtersForm')->columnSpanFull(),
            RenderHook::make(PanelsRenderHook::PAGE_HEADER_WIDGETS_START),
            Grid::make($this->getHeaderWidgetsColumns())
                ->schema(fn (): array => $this->getWidgetsSchemaComponents($this->getHeaderWidgets())),
            RenderHook::make(PanelsRenderHook::PAGE_HEADER_WIDGETS_END),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultReportFilters(): array
    {
        return ReportPeriodFilters::defaultPeriod();
    }

    /**
     * @return list<Component>
     */
    protected function reportFilterFields(): array
    {
        return ReportPeriodFilters::schema();
    }
}
