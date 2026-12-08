<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\User;

/**
 * The single `pages` row of kind `home` (DBC-35): found, or created without any language, which shows nothing new.
 */
final class HomePageRecord
{
    public function find(): ?Page
    {
        return Page::query()->with('translations')->where('kind', Page::KIND_HOME)->first();
    }

    public function ensure(User $actor): Page
    {
        $found = $this->find();

        if ($found instanceof Page) {
            return $found;
        }

        $page = new Page(['kind' => Page::KIND_HOME, 'home_key' => HomePageSaver::HOME_KEY, 'status' => PublicationStatus::Published, 'published_at' => now(), 'author_user_id' => $actor->id]);
        $page->save();

        return $page;
    }
}
