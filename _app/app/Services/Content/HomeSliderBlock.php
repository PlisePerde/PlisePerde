<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * The slider block of the home page (spec 065 D, admin-home-slider.md): its limits and the one normalised form in which it is
 * stored. A slide needs a title; a button needs words and a safe address; a switched-off slide is kept but not shown.
 */
final class HomeSliderBlock
{
    /** In a slide title: shown as the shop slogan of the language, or the brand name while there is none (ICR-10). */
    public const string BRAND_PLACEHOLDER = '{marka}';

    public const string TYPE = 'slider';

    public const int MAX_SLIDES = 6;

    /** Seconds one slide stays while the slider rotates. */
    public const int MIN_INTERVAL = 4;

    public const int MAX_INTERVAL = 15;

    public const int DEFAULT_INTERVAL = 6;

    public const int MAX_EYEBROW = 60;

    public const int MAX_TITLE = 120;

    public const int MAX_TEXT = 300;

    public const int MAX_ALT = 200;

    public const int MAX_BUTTON_LABEL = 60;

    public const array BUTTONS = ['primary', 'secondary'];

    public const array PICTURES = ['media_id', 'mobile_media_id'];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null null when no slide has a title
     */
    public static function normalise(array $data): ?array
    {
        $slides = [];

        foreach (array_values((array) ($data['slides'] ?? [])) as $slide) {
            $clean = is_array($slide) ? self::slide($slide) : null;

            if ($clean !== null && count($slides) < self::MAX_SLIDES) {
                $slides[] = $clean;
            }
        }

        if ($slides === []) {
            return null;
        }

        return ['type' => self::TYPE, 'autoplay' => (bool) ($data['autoplay'] ?? true), 'interval' => self::interval($data['interval'] ?? null), 'slides' => $slides];
    }

    public static function interval(mixed $value): int
    {
        return is_numeric($value) ? max(self::MIN_INTERVAL, min(self::MAX_INTERVAL, (int) $value)) : self::DEFAULT_INTERVAL;
    }

    /**
     * The library files the slides of a stored block show.
     *
     * @param  array<string, mixed>  $block
     * @return list<int>
     */
    public static function mediaIds(array $block): array
    {
        $ids = [];

        foreach ((array) ($block['slides'] ?? []) as $slide) {
            foreach (self::PICTURES as $key) {
                if (is_array($slide) && is_int($slide[$key] ?? null)) {
                    $ids[] = $slide[$key];
                }
            }
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function slide(array $data): ?array
    {
        $title = self::plain($data['title'] ?? null, self::MAX_TITLE);

        if ($title === '') {
            return null;
        }

        $slide = ['is_enabled' => (bool) ($data['is_enabled'] ?? true), 'title' => $title];

        foreach (['eyebrow' => self::MAX_EYEBROW, 'text' => self::MAX_TEXT, 'image_alt' => self::MAX_ALT] as $key => $max) {
            $value = self::plain($data[$key] ?? null, $max);

            if ($value !== '') {
                $slide[$key] = $value;
            }
        }

        foreach (self::PICTURES as $key) {
            if (is_numeric($data[$key] ?? null) && (int) $data[$key] > 0) {
                $slide[$key] = (int) $data[$key];
            }
        }

        foreach (self::BUTTONS as $button) {
            $label = self::plain($data[$button.'_label'] ?? null, self::MAX_BUTTON_LABEL);
            $url = is_string($data[$button.'_url'] ?? null) ? LinkTarget::normalise(trim($data[$button.'_url'])) : '';

            if ($label !== '' && LinkTarget::isValid($url)) {
                $slide += [$button.'_label' => $label, $button.'_url' => $url];
            }
        }

        return $slide;
    }

    private static function plain(mixed $value, int $max): string
    {
        return is_string($value) ? mb_substr(trim(strip_tags($value)), 0, $max) : '';
    }
}
