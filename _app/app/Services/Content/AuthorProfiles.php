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
        return AuthorProfile::query()->where('user_id', $userId)->pluck('bio', 'locale')->all();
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
     * An emptied biography removes the row of that language.
     *
     * @param  array<array-key, mixed>  $byLocale
     */
    public function save(User $author, array $byLocale, User $actor): void
    {
        DB::transaction(function () use ($author, $byLocale): void {
            foreach ($this->locales->codes() as $locale) {
                $bio = $this->bounded(RichText::store(is_string($byLocale[$locale] ?? null) ? $byLocale[$locale] : null));
                $row = AuthorProfile::query()->where('user_id', $author->id)->where('locale', $locale)->first();

                if ($bio === '') {
                    $row?->delete();

                    continue;
                }

                $row ??= new AuthorProfile(['user_id' => $author->id, 'locale' => $locale]);
                $row->bio = $bio;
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
