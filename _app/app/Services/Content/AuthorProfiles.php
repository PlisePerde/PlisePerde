<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\AuthorProfile;
use App\Models\Post;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * Biographies of blog authors per language, and who may be chosen as an author (ICR-17).
 */
final readonly class AuthorProfiles
{
    public function __construct(private Locales $locales, private AuditLogger $audit) {}

    public function bio(int $userId, string $locale): ?string
    {
        return AuthorProfile::query()->where('user_id', $userId)->where('locale', $locale)->value('bio');
    }

    /**
     * @return array<string, string> locale => biography
     */
    public function all(int $userId): array
    {
        return AuthorProfile::query()->where('user_id', $userId)->whereNotNull('bio')->pluck('bio', 'locale')->all();
    }

    /**
     * @return array<string, string> locale => address word of the author page (ADR-0830)
     */
    public function slugs(int $userId): array
    {
        return AuthorProfile::query()->where('user_id', $userId)->whereNotNull('slug')->pluck('slug', 'locale')->all();
    }

    /**
     * True when another author already reads this address word in the language: two authors never share an address.
     */
    public function slugTaken(string $slug, string $locale, ?int $exceptUserId): bool
    {
        return AuthorProfile::query()->where('locale', $locale)->where('slug', $slug)->when($exceptUserId !== null, static fn ($query) => $query->where('user_id', '!=', $exceptUserId))->exists();
    }

    /**
     * Staff accounts and whoever already wrote a post: customers are never offered as authors.
     *
     * @return array<int, string> user id => name
     */
    public function candidates(): array
    {
        return User::query()->where(static fn ($query) => $query->whereHas('roles')->orWhereIn('id', Post::query()->whereNotNull('author_user_id')->select('author_user_id')))
            ->listable()->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * A language whose biography and address word are both empty loses its row. Without $slugs the address words stay as they are.
     *
     * @param  array<array-key, mixed>  $byLocale
     * @param  array<array-key, mixed>|null  $slugs
     */
    public function save(User $author, array $byLocale, User $actor, ?array $slugs = null): void
    {
        DB::transaction(function () use ($author, $byLocale, $slugs): void {
            foreach ($this->locales->codes() as $locale) {
                $bio = $this->bounded(RichText::store(is_string($byLocale[$locale] ?? null) ? $byLocale[$locale] : null));
                $row = AuthorProfile::query()->where('user_id', $author->id)->where('locale', $locale)->first();
                $slug = $slugs === null ? $row?->slug : (is_string($slugs[$locale] ?? null) && trim($slugs[$locale]) !== '' ? trim($slugs[$locale]) : null);

                if ($bio === '' && $slug === null) {
                    $row?->delete();

                    continue;
                }

                $row ??= new AuthorProfile(['user_id' => $author->id, 'locale' => $locale]);
                $row->bio = $bio === '' ? null : $bio;
                $row->slug = $slug;
                $row->save();
            }
        });

        $this->audit->record('content', 'author_profile_saved', 'Author profile saved', ['author' => $author->public_id], $author, $actor);
    }

    /**
     * The cleaned biography; a text longer than the limit (counted on its plain text) is cut to the limit and kept as paragraphs.
     */
    private function bounded(?string $html): string
    {
        $limit = config()->integer('content.author_bio_max_length');
        $plain = RichText::plain($html);

        return mb_strlen($plain) <= $limit ? (string) $html : RichText::clean(mb_substr($plain, 0, $limit));
    }
}
