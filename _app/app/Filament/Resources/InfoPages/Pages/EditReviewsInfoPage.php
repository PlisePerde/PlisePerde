<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages\Pages;

use App\Filament\Resources\InfoPages\ReviewsInfoPageResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The reviews page keeps the address of the customer reviews route (`config/store_pages.php`, `store.reviews`): the words are edited here, the
 * address is not, because a changed address here would leave the route and the sitemap on another one. Whatever is typed in the address
 * fields is replaced by the route's own address before the page is saved.
 */
final class EditReviewsInfoPage extends EditInfoPage
{
    #[\Override]
    protected static string $resource = ReviewsInfoPageResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    #[\Override]
    protected function persistContent(?Model $record, array $data, User $actor): Model
    {
        /** @var array<string, array{slugs: array<string, string>}> $pages */
        $pages = config('store_pages.pages');

        foreach ((array) ($data['translations'] ?? []) as $locale => $row) {
            if (is_array($row) && isset($pages['store.reviews']['slugs'][$locale])) {
                $data['translations'][$locale]['slug'] = $pages['store.reviews']['slugs'][$locale];
            }
        }

        return parent::persistContent($record, $data, $actor);
    }
}
