<?php

declare(strict_types=1);

namespace App\Services\Store;

/**
 * The public face of one Blade component: its props with their defaults and the slots it prints.
 */
final readonly class ComponentSignature
{
    public const string DEFAULT_SLOT = 'default';

    /**
     * @param  list<array{name: string, required: bool, default: string|null}>  $props
     * @param  list<string>  $slots
     */
    public function __construct(
        public array $props,
        public array $slots,
    ) {}
}
