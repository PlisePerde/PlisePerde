<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\PublicationStatus;
use App\Models\BlogCategory;
use App\Models\BlogIndexText;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Post;
use App\Models\SeoMetadata;
use App\Models\Slug;
use App\Services\Content\PageBlocks;
use App\Services\Localization\Locales;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds what the blog needs besides its posts (spec 093, docs/research/blog-index-page.md): the words of the blog index in every active
 * language and the blog categories (Genel, Ölçü ve Montaj, Bakım ve Onarım, Kumaş ve Malzeme) with their posts, and the guides of the "start here" block. A language that already has its
 * words, an address that is taken and a post that already has a category are left alone, so an editor's changes are never overwritten.
 */
final class BlogPagesSeeder extends Seeder
{
    public function run(): void
    {
        $active = app(Locales::class)->codes();

        DB::transaction(function () use ($active): void {
            $this->texts($active);
            $this->categories($active);
        });
    }

    /**
     * @param  list<string>  $active
     */
    private function texts(array $active): void
    {
        /** @var array<string, array<string, string>> $texts */
        $texts = json_decode((string) file_get_contents(database_path('seeders/data/blog/index-texts.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach (array_intersect_key($texts, array_flip($active)) as $locale => $row) {
            BlogIndexText::query()->firstOrCreate(['locale' => $locale], $row);
        }
    }

    /**
     * @param  list<string>  $active
     */
    private function categories(array $active): void
    {
        /** @var array{categories: list<array{sort: int, posts: list<string>, locales: array<string, array{title: string, slug: string, summary: string, meta_title: string, meta_description: string, intro: string}>}>, cornerstones: list<string>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/blog/categories.json')), true, flags: JSON_THROW_ON_ERROR);
        $default = config()->string('store_pages.default_locale');

        foreach ($definition['categories'] as $row) {
            $rows = array_intersect_key($row['locales'], array_flip($active));
            $page = $this->page($rows);

            foreach ($rows as $locale => $text) {
                $this->translate($page, (string) $locale, $text);
            }

            $category = BlogCategory::query()->firstOrCreate(['page_id' => $page->id], ['sort_order' => $row['sort']]);

            foreach ($row['posts'] as $slug) {
                $this->assign($category, $this->postId($slug, $default));
            }
        }

        $this->cornerstones(array_map(fn (string $slug): ?int => $this->postId($slug, $default), $definition['cornerstones']));
    }

    private function postId(string $slug, string $locale): ?int
    {
        $id = Slug::query()->where('locale', $locale)->where('slug', $slug)->value('post_id');

        return $id === null ? null : (int) $id;
    }

    /**
     * Puts the post in the category; the first category a post gets is its primary one.
     */
    private function assign(BlogCategory $category, ?int $postId): void
    {
        if ($postId === null || DB::table('blog_category_post')->where('post_id', $postId)->where('blog_category_id', $category->id)->exists()) {
            return;
        }

        DB::table('blog_category_post')->insert(['blog_category_id' => $category->id, 'post_id' => $postId, 'is_primary' => ! DB::table('blog_category_post')->where('post_id', $postId)->exists(), 'created_at' => now(), 'updated_at' => now()]);
    }

    /**
     * Marks the "start here" guides, only while the shop has marked none.
     *
     * @param  list<int|null>  $postIds
     */
    private function cornerstones(array $postIds): void
    {
        if (Post::query()->where('is_cornerstone', true)->exists()) {
            return;
        }

        Post::query()->whereIn('id', array_filter($postIds))->update(['is_cornerstone' => true]);
    }

    /**
     * @param  array<string, array{slug: string}>  $rows
     */
    private function page(array $rows): Page
    {
        foreach ($rows as $locale => $row) {
            $pageId = Slug::query()->where('locale', $locale)->where('slug', $row['slug'])->value('page_id');

            if ($pageId !== null) {
                return Page::query()->where('id', $pageId)->firstOrFail();
            }
        }

        return Page::query()->create(['kind' => Page::KIND_BLOG_CATEGORY, 'template_key' => Page::TEMPLATE_DEFAULT, 'status' => PublicationStatus::Published->value, 'published_at' => now()]);
    }

    /**
     * @param  array{title: string, slug: string, summary: string, meta_title: string, meta_description: string, intro: string}  $row  the introduction is trusted seed text and may carry <strong>, <em> and <u>
     */
    private function translate(Page $page, string $locale, array $row): void
    {
        $taken = Slug::query()->where('locale', $locale)->where('slug', $row['slug'])->exists();

        if ($taken || PageTranslation::query()->where('page_id', $page->id)->where('locale', $locale)->exists() || Slug::query()->where('page_id', $page->id)->where('locale', $locale)->exists()) {
            return;
        }

        PageTranslation::query()->create([
            'page_id' => $page->id, 'locale' => $locale, 'title' => $row['title'], 'summary' => $row['summary'],
            'content_blocks' => PageBlocks::document([['type' => 'paragraph', 'text' => '<p>'.$row['intro'].'</p>']]), 'content_version' => PageBlocks::VERSION, 'is_ready' => true,
        ]);
        Slug::query()->create(['locale' => $locale, 'slug' => $row['slug'], 'page_id' => $page->id, 'is_reserved' => false]);
        SeoMetadata::query()->firstOrCreate(['page_id' => $page->id, 'locale' => $locale], ['meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'], 'faq' => []]);
    }
}
