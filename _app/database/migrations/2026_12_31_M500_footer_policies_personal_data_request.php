<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The footer group "Politikalarımız" links the personal data request page under the KVKK notice, and no longer links the two consent texts
 * (14.12.2026, owner's decision): the consent texts are shown beside their check boxes and stay reachable from the policies page. Same in every
 * language. Nothing to undo: the links are edited again in the menu screen of the panel.
 */
return new class extends Migration
{
    private const array LOCALES = ['tr', 'en', 'de', 'fr', 'nl'];

    private const array DROPPED_DOCUMENTS = ['explicit_consent_text', 'marketing_consent_text'];

    public function up(): void
    {
        foreach (self::LOCALES as $locale) {
            $this->updateGroup($locale);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    private function updateGroup(string $locale): void
    {
        $menuId = DB::table('menus')->where('location_key', 'footer_primary')->where('locale', $locale)->value('id');
        $parentId = $menuId === null ? null : DB::table('menu_items')->where('menu_id', $menuId)->where('url', $this->path($locale, config('legal.pages.policies_index.'.$locale)))->value('id');

        if ($parentId === null) {
            return;
        }

        foreach (self::DROPPED_DOCUMENTS as $document) {
            DB::table('menu_items')->where('parent_id', $parentId)->where('url', $this->path($locale, config('legal.pages.'.$document.'.'.$locale)))->delete();
        }

        $requestUrl = $this->path($locale, config('store_pages.pages')['privacy.request']['slugs'][$locale]);

        if (DB::table('menu_items')->where('parent_id', $parentId)->where('url', $requestUrl)->exists()) {
            return;
        }

        $noticeOrder = DB::table('menu_items')->where('parent_id', $parentId)->where('url', $this->path($locale, config('legal.pages.kvkk_notice.'.$locale)))->value('sort_order');

        if ($noticeOrder === null) {
            return;
        }

        DB::table('menu_items')->where('parent_id', $parentId)->where('sort_order', '>', $noticeOrder)->increment('sort_order');

        DB::table('menu_items')->insert([
            'menu_id' => $menuId,
            'parent_id' => $parentId,
            'label' => __('privacy_request.form.title', [], $locale),
            'link_kind' => 'url',
            'url' => $requestUrl,
            'opens_new_tab' => false,
            'sort_order' => $noticeOrder + 1,
            'is_wide' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function path(string $locale, string $slug): string
    {
        return ($locale === 'tr' ? '/' : '/'.$locale.'/').$slug.'/';
    }

    /** Forward only: the footer menus are edited again in the panel. */
    public function down(): void {}
};
