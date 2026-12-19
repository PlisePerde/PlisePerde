<?php

declare(strict_types=1);

namespace App\Filament\Navigation;

use App\Filament\Pages\AbandonedCartReport;
use App\Filament\Pages\AccountingExport;
use App\Filament\Pages\ActiveSessions;
use App\Filament\Pages\AddressReport;
use App\Filament\Pages\AiContent;
use App\Filament\Pages\AppointmentCalendar;
use App\Filament\Pages\AppointmentReport;
use App\Filament\Pages\Automations;
use App\Filament\Pages\BackupArchive;
use App\Filament\Pages\BulkPrice;
use App\Filament\Pages\CampaignReport;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\HomePageEditor;
use App\Filament\Pages\InstallationTask;
use App\Filament\Pages\MarginReport;
use App\Filament\Pages\MerchantCenter;
use App\Filament\Pages\NotificationTemplates;
use App\Filament\Pages\ProductionSchedule;
use App\Filament\Pages\PurchaseSuggestionsPage;
use App\Filament\Pages\SalesReport;
use App\Filament\Pages\SearchAnalytics;
use App\Filament\Pages\Seo\SeoAppointmentPage;
use App\Filament\Pages\Seo\SeoBlogIndexPage;
use App\Filament\Pages\Seo\SeoComparePage;
use App\Filament\Pages\Seo\SeoContactPage;
use App\Filament\Pages\Seo\SeoCookiePreferencesPage;
use App\Filament\Pages\Seo\SeoFavoritesPage;
use App\Filament\Pages\Seo\SeoHomePage;
use App\Filament\Pages\Seo\SeoPrivacyRequestPage;
use App\Filament\Pages\Seo\SeoSiteMapPage;
use App\Filament\Pages\SeoReport;
use App\Filament\Pages\Settings\AiBotSettingsPage;
use App\Filament\Pages\Settings\AppearanceSettingsPage;
use App\Filament\Pages\Settings\BackupSettingsPage;
use App\Filament\Pages\Settings\ContactSettingsPage;
use App\Filament\Pages\Settings\EInvoiceSettingsPage;
use App\Filament\Pages\Settings\GeneralSettingsPage;
use App\Filament\Pages\Settings\IntegrationSettingsPage;
use App\Filament\Pages\Settings\LegalSettingsPage;
use App\Filament\Pages\Settings\MaintenanceSettingsPage;
use App\Filament\Pages\Settings\MessagingSettingsPage;
use App\Filament\Pages\Settings\PaymentSettingsPage;
use App\Filament\Pages\Settings\RegionSettingsPage;
use App\Filament\Pages\Settings\SecuritySettingsPage;
use App\Filament\Pages\Settings\SeoSettingsPage;
use App\Filament\Pages\Settings\ServiceSettingsPage;
use App\Filament\Pages\Settings\ShippingSettingsPage;
use App\Filament\Pages\Settings\TaxSettingsPage;
use App\Filament\Pages\SettingsTransfer;
use App\Filament\Pages\WebVitalsReport;
use App\Filament\Resources\ActivityLogs\AuditLogResource;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\BackInStockSubscriptions\BackInStockSubscriptionResource;
use App\Filament\Resources\BankStatements\BankStatementLineResource;
use App\Filament\Resources\BankTransfers\BankTransferResource;
use App\Filament\Resources\Banners\BannerResource;
use App\Filament\Resources\BlogCategories\BlogCategoryResource;
use App\Filament\Resources\Brands\BrandResource;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Filament\Resources\CashOnDelivery\CashOnDeliveryResource;
use App\Filament\Resources\CatalogPages\CatalogPageResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Colours\ColourResource;
use App\Filament\Resources\ColourSeries\ColourSeriesResource;
use App\Filament\Resources\Comparisons\ComparisonResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\CorporatePages\ChildSafetyPageResource;
use App\Filament\Resources\CorporatePages\CorporatePageResource;
use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Resources\CustomerGroups\CustomerGroupResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\DealerApplications\DealerApplicationResource;
use App\Filament\Resources\FailedJobs\FailedJobResource;
use App\Filament\Resources\FaqQuestions\FaqQuestionResource;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\FxRates\FxRateResource;
use App\Filament\Resources\Holidays\HolidayResource;
use App\Filament\Resources\InfoPages\ColoursInfoPageResource;
use App\Filament\Resources\InfoPages\FaqInfoPageResource;
use App\Filament\Resources\InfoPages\FeaturesInfoPageResource;
use App\Filament\Resources\InfoPages\ModelsInfoPageResource;
use App\Filament\Resources\InfoPages\PriceCalculatorInfoPageResource;
use App\Filament\Resources\InfoPages\PricesInfoPageResource;
use App\Filament\Resources\InfoPages\ReviewsInfoPageResource;
use App\Filament\Resources\InfoPages\VarietiesInfoPageResource;
use App\Filament\Resources\InstallationChecklistItems\InstallationChecklistItemResource;
use App\Filament\Resources\InstallationTeams\InstallationTeamResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\IysErrors\IysErrorResource;
use App\Filament\Resources\LegalDocuments\LegalDocumentResource;
use App\Filament\Resources\Locales\LocaleResource;
use App\Filament\Resources\Materials\MaterialResource;
use App\Filament\Resources\MaterialShortages\MaterialShortageResource;
use App\Filament\Resources\MediaFiles\MediaFileResource;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\MessageLogs\MessageLogResource;
use App\Filament\Resources\Mountings\MountingResource;
use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Filament\Resources\NotFoundHits\NotFoundHitResource;
use App\Filament\Resources\Offers\OfferResource;
use App\Filament\Resources\OptionGroups\OptionGroupResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\PaymentFindings\PaymentFindingResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\PrivacyRequests\PrivacyRequestResource;
use App\Filament\Resources\ProductionCapacities\ProductionCapacityResource;
use App\Filament\Resources\ProductionJobs\ProductionJobResource;
use App\Filament\Resources\ProductQuestions\ProductQuestionResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Filament\Resources\QualityChecklistItems\QualityChecklistItemResource;
use App\Filament\Resources\Recipes\RecipeResource;
use App\Filament\Resources\ReconciliationFindings\ReconciliationFindingResource;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Filament\Resources\ReturnRequests\ReturnRequestResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\SearchSynonyms\SearchSynonymResource;
use App\Filament\Resources\Segments\SegmentResource;
use App\Filament\Resources\ServiceOfferings\ServiceOfferingResource;
use App\Filament\Resources\ServiceRegions\ServiceRegionResource;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Filament\Resources\Shipments\ShipmentResource;
use App\Filament\Resources\ShippingCarriers\ShippingCarrierResource;
use App\Filament\Resources\ShortLinks\ShortLinkResource;
use App\Filament\Resources\StockAlerts\StockAlertResource;
use App\Filament\Resources\StockCounts\StockCountResource;
use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Filament\Resources\StoreReviews\StoreReviewResource;
use App\Filament\Resources\Suppliers\SupplierResource;
use App\Filament\Resources\SuppressedAddresses\SuppressedAddressResource;
use App\Filament\Resources\Systems\SystemResource;
use App\Filament\Resources\TaxClasses\TaxClassResource;
use App\Filament\Resources\TextOverrides\TextOverrideResource;
use App\Filament\Resources\UsageAreas\UsageAreaResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Videos\VideoResource;
use App\Filament\Resources\WarrantyPolicies\WarrantyPolicyResource;
use App\Filament\Resources\Zones\ZoneResource;

/**
 * The order and grouping of the admin menu, kept in one place (admin-sidebar-menu.md of the owner, admin-map.md section 2).
 * A new screen is added here; MenuCoverageTest fails while a screen is missing.
 */
final class AdminMenuMap
{
    /** The link above the groups. */
    public const array TOP = [Dashboard::class];

    /** The own screens of the signed-in person, listed between the profile and the way back to the shop. */
    public const array ACCOUNT = [ActiveSessions::class];

    /**
     * @return list<MenuBranch>
     */
    public static function main(): array
    {
        return [
            MenuBranch::make('orders', [
                OrderResource::class,
                ShipmentResource::class,
                ReturnRequestResource::class,
                MaterialShortageResource::class,
            ]),
            MenuBranch::make('products', [
                ProductResource::class,
                CategoryResource::class,
                BrandResource::class,
                OptionGroupResource::class,
                MenuEntry::tabbed('colours', [ColourResource::class => 'colour_list', ColourSeriesResource::class => 'colour_series']),
                BulkPrice::class,
                MenuEntry::tabbed('reviews', [ReviewResource::class => 'review_product', StoreReviewResource::class => 'review_store']),
                ProductQuestionResource::class,
            ]),
            MenuBranch::make('stock', [
                MaterialResource::class,
                StockMovementResource::class,
                StockCountResource::class,
                StockAlertResource::class,
            ]),
            MenuBranch::make('purchasing', [
                SupplierResource::class,
                PurchaseSuggestionsPage::class,
                PurchaseOrderResource::class,
            ]),
            MenuBranch::make('production', [
                RecipeResource::class,
                QualityChecklistItemResource::class,
                ProductionCapacityResource::class,
                ProductionJobResource::class,
                ProductionSchedule::class,
            ]),
            MenuBranch::make('field_service', [
                InstallationTeamResource::class,
                InstallationChecklistItemResource::class,
                AppointmentCalendar::class,
                AppointmentResource::class,
                InstallationTask::class,
                ServiceRequestResource::class,
            ]),
            MenuBranch::make('customers', [
                CustomerResource::class,
                DealerApplicationResource::class,
                ContactMessageResource::class,
                PrivacyRequestResource::class,
            ]),
            MenuBranch::make('finance', [
                BankTransferResource::class,
                CashOnDeliveryResource::class,
                BankStatementLineResource::class,
                PaymentFindingResource::class,
                InvoiceResource::class,
                ReconciliationFindingResource::class,
                AccountingExport::class,
            ]),
            MenuBranch::make('marketing', [
                SegmentResource::class,
                CampaignResource::class,
                CouponResource::class,
                OfferResource::class,
                ShortLinkResource::class,
                MerchantCenter::class,
            ]),
            MenuBranch::make('outreach', [
                NewsletterSubscriberResource::class,
                BackInStockSubscriptionResource::class,
                Automations::class,
                MessageLogResource::class,
                IysErrorResource::class,
                SuppressedAddressResource::class,
            ]),
            MenuBranch::make('reports', [
                SalesReport::class,
                MarginReport::class,
                CampaignReport::class,
                AbandonedCartReport::class,
                AppointmentReport::class,
            ]),
            MenuBranch::make('content', [
                MediaFileResource::class,
                PageResource::class,
                CorporatePageResource::class,
                SystemResource::class,
                ComparisonResource::class,
                ServiceRegionResource::class,
                UsageAreaResource::class,
                ServiceOfferingResource::class,
                MountingResource::class,
                CatalogPageResource::class,
                FaqInfoPageResource::class,
                FeaturesInfoPageResource::class,
                PriceCalculatorInfoPageResource::class,
                PricesInfoPageResource::class,
                ColoursInfoPageResource::class,
                VarietiesInfoPageResource::class,
                ModelsInfoPageResource::class,
                ReviewsInfoPageResource::class,
                VideoResource::class,
                FaqResource::class,
                FaqQuestionResource::class,
                MenuEntry::tabbed('blog', [PostResource::class => 'blog_posts', BlogCategoryResource::class => 'blog_categories', SeoBlogIndexPage::class => 'blog_seo']),
                MenuEntry::tabbed('home_page', [HomePageEditor::class => 'home_layout', SeoHomePage::class => 'home_seo']),
                BannerResource::class,
                MenuResource::class,
                TextOverrideResource::class,
                AiContent::class,
            ]),
            MenuBranch::make('seo_search', [
                SeoReport::class,
                AddressReport::class,
                WebVitalsReport::class,
                NotFoundHitResource::class,
                RedirectResource::class,
                SearchAnalytics::class,
                SearchSynonymResource::class,
                SeoContactPage::class,
                SeoSiteMapPage::class,
                SeoAppointmentPage::class,
                SeoFavoritesPage::class,
                SeoComparePage::class,
                SeoCookiePreferencesPage::class,
                SeoPrivacyRequestPage::class,
            ]),
        ];
    }

    /**
     * @return list<MenuBranch>
     */
    public static function settings(): array
    {
        return [
            MenuBranch::make('settings_shop', [
                GeneralSettingsPage::class,
                ContactSettingsPage::class,
                HolidayResource::class,
                ServiceSettingsPage::class,
                AppearanceSettingsPage::class,
            ]),
            MenuBranch::make('settings_region', [
                LocaleResource::class,
                MenuEntry::tabbed('regions', [ZoneResource::class => 'region_zones', RegionSettingsPage::class => 'region_detection', FxRateResource::class => 'region_rates']),
            ]),
            MenuBranch::make('settings_sales', [
                PaymentSettingsPage::class,
                MenuEntry::tabbed('vat', [TaxSettingsPage::class => 'vat_rates', TaxClassResource::class => 'vat_classes']),
                MenuEntry::tabbed('shipping', [ShippingSettingsPage::class => 'shipping_general', ShippingCarrierResource::class => 'shipping_carriers']),
                CustomerGroupResource::class,
                WarrantyPolicyResource::class,
                EInvoiceSettingsPage::class,
            ]),
            MenuBranch::make('settings_notifications', [
                MessagingSettingsPage::class,
                NotificationTemplates::class,
            ]),
            MenuBranch::make('settings_legal', [
                LegalSettingsPage::class,
                LegalDocumentResource::class,
                ChildSafetyPageResource::class,
            ]),
            MenuBranch::make('settings_team', [
                RoleResource::class,
                UserResource::class,
                SecuritySettingsPage::class,
                AuditLogResource::class,
            ]),
            MenuBranch::make('settings_integrations', [
                IntegrationSettingsPage::class,
                SeoSettingsPage::class,
                AiBotSettingsPage::class,
            ]),
            MenuBranch::make('settings_system', [
                MaintenanceSettingsPage::class,
                MenuEntry::tabbed('backup', [BackupSettingsPage::class => 'backup_settings', BackupArchive::class => 'backup_files']),
                FailedJobResource::class,
                SettingsTransfer::class,
            ]),
        ];
    }
}
