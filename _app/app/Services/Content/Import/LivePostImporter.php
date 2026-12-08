<?php

declare(strict_types=1);

namespace App\Services\Content\Import;

use App\Enums\PublicationStatus;
use App\Models\Media;
use App\Models\Post;
use App\Models\SeoMetadata;
use App\Models\Slug;
use App\Models\User;
use App\Services\Content\PostEditor;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Copies the blog of a live site into this one: every language of every post with its search tags and FAQ, and the cover file
 * with its original name (the upload files it in the media library folder "Blog"). Posts whose main-language address exists are left alone,
 * so the import can run again.
 */
final readonly class LivePostImporter
{
    private const int PAGE_TIMEOUT = 30;

    private const int FILE_TIMEOUT = 60;

    private const array HREFLANG = ['tr-tr' => 'tr', 'tr' => 'tr', 'en' => 'en', 'de-de' => 'de', 'de' => 'de', 'nl-nl' => 'nl', 'nl' => 'nl', 'fr-fr' => 'fr', 'fr' => 'fr'];

    public function __construct(private PostEditor $editor) {}

    /**
     * @return list<array<string, string>> one entry per post: locale => address, from the live blog sitemap
     */
    public function discover(string $base): array
    {
        $xml = simplexml_load_string(Http::timeout(self::PAGE_TIMEOUT)->get($base.'/sitemap-blog.xml')->throw()->body());
        $posts = [];

        if ($xml === false) {
            throw new RuntimeException('The live blog sitemap is not valid XML.');
        }

        $namespaces = $xml->getDocNamespaces();

        foreach ($xml->children($namespaces[''] ?? '')->url ?? [] as $url) {
            $addresses = [];

            foreach ($url->children($namespaces['xhtml'] ?? '') as $link) {
                $locale = self::HREFLANG[(string) $link->attributes()['hreflang']] ?? null;

                if ($locale !== null) {
                    $addresses[$locale] = (string) $link->attributes()['href'];
                }
            }

            $posts[] = $addresses;
        }

        return $posts;
    }

    /**
     * @param  array<string, string>  $addresses  locale => live address
     */
    public function import(array $addresses, string $base, User $actor): ?Post
    {
        $slugs = array_map($this->slugOf(...), $addresses);

        if (Slug::query()->where('locale', 'tr')->where('slug', $slugs['tr'])->whereNotNull('post_id')->exists()) {
            return null;
        }

        $pages = array_map(static fn (string $address): LivePostPage => LivePostPage::parse(Http::timeout(self::PAGE_TIMEOUT)->get($address)->throw()->body()), $addresses);
        $source = $pages['tr'];

        $post = $this->editor->save(null, [
            'status' => PublicationStatus::Published->value,
            'published_at' => $source->publishedAt,
            'translations' => $this->translations($pages, $slugs),
        ], $actor);

        $cover = $this->attachCover($post, $source->coverUrl, $pages);
        $this->saveSeo($post, $pages, $cover);

        return $post;
    }

    /**
     * @param  array<string, LivePostPage>  $pages
     * @param  array<string, string>  $slugs
     * @return array<string, array<string, mixed>>
     */
    private function translations(array $pages, array $slugs): array
    {
        $rows = [];

        foreach ($pages as $locale => $page) {
            $rows[$locale] = ['title' => $page->title, 'excerpt' => $page->metaDescription, 'slug' => $slugs[$locale], 'is_ready' => true, 'reviewed' => true, 'blocks' => $page->blocks];
        }

        return $rows;
    }

    /**
     * The file keeps its live name; only the library folder and the per-language alt texts are added.
     *
     * @param  array<string, LivePostPage>  $pages
     */
    private function attachCover(Post $post, ?string $url, array $pages): ?Media
    {
        if ($url === null) {
            return null;
        }

        $fileName = basename((string) parse_url($url, PHP_URL_PATH));
        $path = Storage::disk('local')->path('import-'.Str::uuid().'-'.$fileName);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, Http::timeout(self::FILE_TIMEOUT)->get($url)->throw()->body());

        try {
            $media = $post->addMedia($path)->usingFileName($fileName)->usingName(pathinfo($fileName, PATHINFO_FILENAME))->toMediaCollection(Post::COVER_COLLECTION);
        } finally {
            File::delete($path);
        }

        if (! $media instanceof Media) {
            throw new RuntimeException('The cover must be a library media file.');
        }

        foreach ($pages as $locale => $page) {
            $media->setCustomProperty('alt.'.$locale, $page->coverAlt);
        }

        return $media;
    }

    /**
     * @param  array<string, LivePostPage>  $pages
     */
    private function saveSeo(Post $post, array $pages, ?Media $cover): void
    {
        foreach ($pages as $locale => $page) {
            SeoMetadata::query()->updateOrCreate(['post_id' => $post->id, 'locale' => $locale], [
                'meta_title' => $page->metaTitle,
                'meta_description' => $page->metaDescription,
                'og_media_id' => $cover?->id,
                'faq' => $page->faq === [] ? null : $page->faq,
            ]);
        }
    }

    private function slugOf(string $address): string
    {
        return basename(rtrim((string) parse_url($address, PHP_URL_PATH), '/'));
    }
}
