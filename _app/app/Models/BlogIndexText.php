<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The words of the blog index in one language that are not a post (spec 093): the introduction under the title, the block that says who
 * writes the guides and how, the one next step at the end of the page and the guide below the list (`lower_text`, rich text, ADR-0824).
 * They are edited on the Blog SEO screen.
 *
 * @property int $id
 * @property string $locale
 * @property string|null $intro
 * @property string|null $trust_title
 * @property string|null $trust_text
 * @property string|null $cta_title
 * @property string|null $cta_text
 * @property string|null $cta_label
 * @property string|null $cta_url
 * @property string|null $lower_text
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['locale', 'intro', 'trust_title', 'trust_text', 'cta_title', 'cta_text', 'cta_label', 'cta_url', 'lower_text'])]
final class BlogIndexText extends Model {}
