<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The guide below the tool of a fixed storefront page in one language (spec 101, ADR-0838): its heading and rich text. Edited on the
 * page's SEO screen through `StorePageTexts`.
 *
 * @property int $id
 * @property string $page_key
 * @property string $locale
 * @property string|null $title
 * @property string|null $body
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['page_key', 'locale', 'title', 'body'])]
final class StorePageText extends Model {}
