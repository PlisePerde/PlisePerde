<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * Plain text of what an editor typed into a one-line box: markup is removed and so is the content of `<script>` and `<style>`
 * elements, which `strip_tags` alone would leave behind as visible words.
 */
final class TextOnly
{
    public static function of(mixed $value): string
    {
        $text = (string) preg_replace('#<(script|style)\b[^>]*>.*?(?:</\1\s*>|$)#isu', '', (string) $value);

        return trim(strip_tags($text));
    }
}
