<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Closure;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Database\Eloquent\Model;
use WeakMap;

/**
 * A value that several entries of one record view read (the order's contact row, a quote's estimate) is calculated once. It
 * is tied to the record object itself, so it goes away with it and a freshly loaded record is calculated again. Unlike a
 * made-up relation it is never part of the model, which Livewire would try to load again by name.
 */
#[Singleton]
final class RecordMemo
{
    /** @var WeakMap<Model, array<string, mixed>> */
    private WeakMap $values;

    public function __construct()
    {
        $this->values = new WeakMap;
    }

    /**
     * After a save the record object stays, so what was read from the old rows is dropped.
     */
    public function forget(Model $record): void
    {
        unset($this->values[$record]);
    }

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $calculate
     * @return TValue
     */
    public function remember(Model $record, string $key, Closure $calculate): mixed
    {
        $known = $this->values[$record] ?? [];

        if (! array_key_exists($key, $known)) {
            $known[$key] = $calculate();
            $this->values[$record] = $known;
        }

        return $known[$key];
    }
}
