<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Storefront page types that use the page header (page-header.md §2).
 */
enum PageHeaderType: string
{
    case Category = 'category';
    case Search = 'search';
    case Product = 'product';
    case Cart = 'cart';
    case Checkout = 'checkout';
    case Order = 'order';
    case Content = 'content';
    case Blog = 'blog';
    case BlogPost = 'blog-post';
    case Legal = 'legal';
    case Form = 'form';
    case Error = 'error';

    /**
     * Breadcrumbs are on every page type except checkout and error (page-header.md §3).
     */
    public function showsBreadcrumbs(): bool
    {
        return $this !== self::Checkout && $this !== self::Error;
    }

    /**
     * The A concept (Q-12): blueprint ground, measure line and corner marks.
     */
    public function isMeasured(): bool
    {
        return in_array($this, [self::Category, self::Search, self::Product], true);
    }

    /**
     * The B concept (Q-12): the pleat line pattern on content pages.
     */
    public function isPleated(): bool
    {
        return in_array($this, [self::Content, self::Blog, self::BlogPost, self::Legal], true);
    }

    /**
     * The position in the Sepet → Ödeme → Onay indicator; null hides it.
     */
    public function defaultStep(): ?int
    {
        return match ($this) {
            self::Cart => 1,
            self::Checkout => 2,
            default => null,
        };
    }

    /**
     * Only checkout hides the bottom tab bar (PWA-07); the cart keeps it as the Sepet tab (PWA-02).
     */
    public function hidesTabBar(): bool
    {
        return $this === self::Checkout;
    }
}
