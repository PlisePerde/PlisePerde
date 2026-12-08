<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;

/**
 * An audit entry for something a staff member did through a service that only knows the member's id (a production move, an
 * appointment step, a parcel status). No id means a system or carrier step, which the audit log does not carry (B-006). A bulk move
 * names the same member many times, so each member is read once per request (or queue job), not once per entry.
 */
#[Scoped]
final class StaffActivity
{
    /** @var array<int, User|null> */
    private array $actors = [];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(?int $actorId, string $log, string $event, string $description, array $properties = [], ?Model $subject = null): void
    {
        $actor = $actorId === null ? null : $this->actors[$actorId] ??= User::query()->find($actorId);

        if ($actor instanceof User) {
            $this->audit->record($log, $event, $description, $properties, $subject, $actor);
        }
    }
}
