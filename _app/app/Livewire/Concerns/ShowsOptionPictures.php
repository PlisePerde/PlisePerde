<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Media\ResponsiveImage;
use App\Models\Option;
use App\Services\Media\MediaForLocale;
use App\Services\Media\ResponsiveImages;

/**
 * Tells the product page to show the pictures of the chosen values (U-02). The component declares `groups` and `choices`.
 */
trait ShowsOptionPictures
{
    /**
     * The scene pictures of the chosen values in page order; empty while no chosen value has any.
     *
     * @return list<array{url: string, srcset: string, alt: string}>
     */
    public function optionPictures(): array
    {
        $locale = app()->getLocale();
        $pictures = [];

        foreach ($this->groups as $step) {
            foreach ($step['options'] as $option) {
                if (($this->choices[$step['group']->code_key] ?? null) !== $option->value_key) {
                    continue;
                }

                foreach (app(MediaForLocale::class)->ordered($option->getMedia(Option::SCENE_COLLECTION), $locale) as $media) {
                    $shown = app(ResponsiveImages::class)->for($media);

                    if ($shown instanceof ResponsiveImage) {
                        $pictures[] = ['url' => $shown->url, 'srcset' => $shown->srcset, 'alt' => (string) ($option->translatedOrDefault('name', $locale) ?? $option->value_key)];
                    }
                }
            }
        }

        return $pictures;
    }

    private function announceOptionPictures(): void
    {
        $this->dispatch('product-option-pictures', pictures: $this->optionPictures());
    }
}
