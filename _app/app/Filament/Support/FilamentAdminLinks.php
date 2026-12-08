<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Contracts\AdminLinks;
use App\Filament\Pages\MarginReport;
use App\Filament\Pages\PurchaseSuggestionsPage;
use App\Filament\PanelIds;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\BankTransfers\BankTransferResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\DealerApplications\DealerApplicationResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\ProductionJobs\ProductionJobResource;
use App\Filament\Resources\ReturnRequests\ReturnRequestResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Filament\Resources\StockAlerts\StockAlertResource;
use App\Filament\Resources\StoreReviews\StoreReviewResource;
use App\Models\ProductionJob;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * The admin screen addresses, built by the panel itself.
 */
final class FilamentAdminLinks implements AdminLinks
{
    public function marginReport(): string
    {
        return MarginReport::getUrl(panel: PanelIds::ADMIN);
    }

    public function productionJob(ProductionJob $job): string
    {
        return ProductionJobResource::getUrl('view', ['record' => $job], panel: PanelIds::ADMIN);
    }

    public function mayOpenProductionJob(User $user, ProductionJob $job): bool
    {
        $panel = Filament::getPanel(PanelIds::ADMIN);

        return $panel !== null && $user->canAccessPanel($panel) && Gate::forUser($user)->allows('view', $job);
    }

    public function purchaseSuggestions(): string
    {
        return PurchaseSuggestionsPage::getUrl(panel: PanelIds::ADMIN);
    }

    public function appointment(string $publicId): string
    {
        return AppointmentResource::getUrl('view', ['record' => $publicId], panel: PanelIds::ADMIN);
    }

    public function contactMessage(string $publicId): string
    {
        return ContactMessageResource::getUrl('view', ['record' => $publicId], panel: 'admin');
    }

    public function serviceRequest(string $publicId): string
    {
        return ServiceRequestResource::getUrl('view', ['record' => $publicId], panel: PanelIds::ADMIN);
    }

    public function returnRequest(string $publicId): string
    {
        return ReturnRequestResource::getUrl('view', ['record' => $publicId], panel: PanelIds::ADMIN);
    }

    public function stockAlerts(): string
    {
        return StockAlertResource::getUrl('index', panel: PanelIds::ADMIN);
    }

    public function orders(): string
    {
        return OrderResource::getUrl('index', panel: PanelIds::ADMIN);
    }

    public function returnRequests(): string
    {
        return ReturnRequestResource::getUrl('index', panel: PanelIds::ADMIN);
    }

    public function dealerApplications(): string
    {
        return DealerApplicationResource::getUrl('index', panel: PanelIds::ADMIN);
    }

    public function bankTransfers(): string
    {
        return BankTransferResource::getUrl('index', panel: PanelIds::ADMIN);
    }

    public function reviews(bool $store): string
    {
        return $this->reviewResource($store)::getUrl('index', panel: PanelIds::ADMIN);
    }

    public function mayListReviews(User $user, bool $store): bool
    {
        $panel = Filament::getPanel(PanelIds::ADMIN) ?? throw new RuntimeException('The admin panel is not registered.');

        return $user->canAccessPanel($panel) && $user->can('viewAny', $this->reviewResource($store)::getModel());
    }

    /**
     * @return class-string<resource>
     */
    private function reviewResource(bool $store): string
    {
        return $store ? StoreReviewResource::class : ReviewResource::class;
    }
}
