<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A measurement, survey, installation, showroom or service visit (docs/03-domain/services-appointments.md). Personal data.
 *
 * @property int $id
 * @property string $public_id
 * @property string $kind
 * @property int|null $user_id
 * @property int|null $order_id
 * @property int|null $installation_team_id
 * @property string $contact_name
 * @property string $contact_phone
 * @property string|null $contact_email
 * @property array<string, mixed>|null $address_snapshot
 * @property int|null $province_id
 * @property int|null $district_id
 * @property Carbon|null $preferred_date
 * @property string|null $preferred_slot
 * @property Carbon|null $scheduled_start_at
 * @property Carbon|null $scheduled_end_at
 * @property int|null $party_size
 * @property string $status
 * @property string|null $outcome
 * @property int|null $outcome_order_id
 * @property list<int>|null $interests
 * @property string|null $note
 * @property array<string, mixed>|null $completion_report
 * @property string $locale
 * @property int $version
 */
final class Appointment extends Model
{
    use HasPublicId;

    /**
     * What a request carries. The state columns `status` and `version` are never mass assigned: the lifecycle writes them (ADR 0028).
     *
     * @var list<string>
     */
    #[\Override]
    protected $fillable = [
        'kind', 'user_id', 'order_id', 'contact_name', 'contact_phone', 'contact_email', 'province_id', 'district_id', 'address_snapshot',
        'preferred_date', 'preferred_slot', 'party_size', 'note', 'locale', 'interests',
    ];

    protected function casts(): array
    {
        return ['address_snapshot' => 'array', 'completion_report' => 'array', 'interests' => 'array', 'preferred_date' => 'date:Y-m-d', 'scheduled_start_at' => 'datetime', 'scheduled_end_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<InstallationTeam, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(InstallationTeam::class, 'installation_team_id');
    }

    /**
     * @return HasMany<AppointmentStatusChange, $this>
     */
    public function history(): HasMany
    {
        return $this->hasMany(AppointmentStatusChange::class)->with('actor')->orderBy('id');
    }

    /**
     * @return HasMany<AppointmentPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(AppointmentPhoto::class)->orderBy('id');
    }
}
