<?php

declare(strict_types=1);

namespace App\Services\Service;

use App\Contracts\AdminLinks;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Exceptions\Service\ServiceRequestException;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\CustomerNotices;
use App\Services\Notifications\StaffAlerts;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * Status path, internal notes and customer messages of a service request (returns-warranty.md §6.2, IAD-76).
 * Moves use a conditional update on status and version; declining or asking for information needs a note. History,
 * notes and messages are activity_log rows; only "message" rows are shown to the customer.
 */
final readonly class ServiceRequestWorkflow
{
    private const array MOVES = [
        'submitted' => ['triaged'],
        'triaged' => ['info_requested', 'remote_resolved', 'appointment_scheduled', 'part_shipped', 'declined'],
        'info_requested' => ['triaged'],
        'remote_resolved' => ['closed'],
        'appointment_scheduled' => ['resolved'],
        'part_shipped' => ['resolved'],
        'resolved' => ['closed'],
        'declined' => ['closed'],
        'closed' => [],
    ];

    private const array NEEDS_NOTE = ['declined', 'info_requested'];

    /** The warranty result may be decided while the request is still being worked on; declined, resolved and closed requests keep the result they ended with. */
    public const array WARRANTY_DECIDABLE = ['submitted', 'triaged', 'info_requested', 'appointment_scheduled', 'part_shipped'];

    public const array WARRANTY_RESULTS = ['in_warranty', 'out_of_warranty', 'needs_inspection'];

    public function __construct(private AuditLogger $audit, private StaffAlerts $alerts, private AdminLinks $links) {}

    public function move(string $publicId, string $to, ?int $actorId = null, ?string $note = null): void
    {
        DB::transaction(function () use ($publicId, $to, $actorId, $note): void {
            $request = DB::table('service_requests')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if (! in_array($to, self::MOVES[$request->status] ?? [], true)) {
                throw ServiceRequestException::notAllowed((string) $request->status, $to);
            }

            if (in_array($to, self::NEEDS_NOTE, true) && ($note === null || trim($note) === '')) {
                throw ServiceRequestException::noteRequired();
            }

            if ($this->needsPaidApproval($request, $to)) {
                throw ServiceRequestException::paidApprovalRequired();
            }

            $changed = DB::table('service_requests')->where('id', $request->id)->where('version', $request->version)->update([
                'status' => $to, 'closed_at' => $to === 'closed' ? now() : null, 'version' => (int) $request->version + 1, 'updated_at' => now(),
            ]);

            if ($changed !== 1) {
                throw ServiceRequestException::notAllowed((string) $request->status, $to);
            }

            $this->log((int) $request->id, 'status_changed', $actorId, ['from' => $request->status, 'to' => $to]);

            if ($note !== null && trim($note) !== '' && in_array($to, self::NEEDS_NOTE, true)) {
                $this->log((int) $request->id, 'message', $actorId, ['body' => $note]);
            }
        });

        app(CustomerNotices::class)->serviceRequestStatus($publicId, $to, in_array($to, self::NEEDS_NOTE, true) ? $note : null);
    }

    /**
     * Work outside the warranty starts only after the customer approved its price (IAD-74): a visit or a part cannot be planned
     * without that approval, and nothing is marked resolved while an offer waits for an answer.
     */
    private function needsPaidApproval(stdClass $request, string $to): bool
    {
        if (in_array($to, ['appointment_scheduled', 'part_shipped'], true)) {
            return $request->warranty_result === 'out_of_warranty' && $request->paid_work_decision !== 'approved';
        }

        return $to === 'resolved' && $request->paid_work_offered_at !== null && $request->paid_work_decision === null;
    }

    /**
     * A step with the appointment or part order it creates, saved together: either all of it happens or none of it.
     */
    public function moveWithLinks(string $publicId, string $to, ?int $actorId, ?string $note, ?int $appointmentId, ?int $partOrderId): void
    {
        DB::transaction(function () use ($publicId, $to, $actorId, $note, $appointmentId, $partOrderId): void {
            $this->move($publicId, $to, $actorId, $note);

            if ($appointmentId !== null) {
                $this->linkAppointment($publicId, $appointmentId, $actorId);
            }

            if ($partOrderId !== null) {
                $this->linkPartOrder($publicId, $partOrderId, $actorId);
            }
        });
    }

    public function decideWarranty(string $publicId, string $result, User $actor): void
    {
        if (! in_array($result, self::WARRANTY_RESULTS, true)) {
            throw ServiceRequestException::notAllowed('warranty_result', $result);
        }

        DB::transaction(function () use ($publicId, $result, $actor): void {
            $request = ServiceRequest::query()->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if (! in_array($request->status, self::WARRANTY_DECIDABLE, true)) {
                throw ServiceRequestException::notAllowed($request->status, 'warranty_decision');
            }

            $before = $request->warranty_result;
            DB::table('service_requests')->where('id', $request->id)->update(['warranty_result' => $result, 'updated_at' => now()]);
            $this->audit->record('service_request', 'warranty_decided', 'Warranty result decided', ['from' => $before, 'to' => $result], $request, $actor);
        });
    }

    /**
     * Names the staff member responsible for the request, or none (AC-05). The person is told unless they took it themselves.
     */
    public function assign(string $publicId, ?User $assignee, User $actor): void
    {
        $request = DB::transaction(function () use ($publicId, $assignee, $actor): ?ServiceRequest {
            $request = ServiceRequest::query()->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            $before = $request->assigned_user_id;

            if ($before === $assignee?->id) {
                return null;
            }

            DB::table('service_requests')->where('id', $request->id)->update(['assigned_user_id' => $assignee?->id, 'updated_at' => now()]);
            $this->audit->record('service_request', 'assigned', 'Service request assigned', ['from' => $before, 'to' => $assignee?->id], $request, $actor);

            return $request;
        });

        if ($request instanceof ServiceRequest && $assignee instanceof User && $assignee->id !== $actor->id) {
            $this->alerts->toUser($assignee, new StaffNotice((string) __('staff_alerts.service_assigned', [], config()->string('app.locale')), StaffNoticeLevel::Info,
                actionLabel: (string) __('staff_alerts.open', [], config()->string('app.locale')), actionUrl: $this->links->serviceRequest($publicId)));
        }
    }

    public function recordOpened(string $publicId, ?int $actorId): void
    {
        $this->log($this->idOf($publicId), 'status_changed', $actorId, ['from' => null, 'to' => 'submitted']);
    }

    public function addInternalNote(string $publicId, string $body, int $actorId): void
    {
        $this->log($this->idOf($publicId), 'note', $actorId, ['body' => $body]);
    }

    /**
     * A message the customer can read. A reply to an information request puts the request back in triage.
     */
    public function addMessage(string $publicId, string $body, ?int $actorId, bool $fromCustomer): void
    {
        $request = DB::table('service_requests')->where('public_id', $publicId)->firstOrFail();

        if ($request->status === 'closed') {
            throw ServiceRequestException::notAllowed('closed', 'message');
        }

        $this->log((int) $request->id, 'message', $actorId, ['body' => $body, 'from' => $fromCustomer ? 'customer' : 'staff']);

        if ($fromCustomer && $request->status === 'info_requested') {
            $this->move($publicId, 'triaged', $actorId);
        }
    }

    /**
     * Records the stored photos and videos of a request (IAD-71); the type of each file follows its extension, as `ReturnPhotos` re-encodes photos and `ServiceVideos` keeps videos as they are.
     *
     * @param  list<string>  $paths
     */
    public function attachPhotos(string $publicId, array $paths): void
    {
        $requestId = $this->idOf($publicId);

        foreach ($paths as $path) {
            DB::table('service_request_files')->insert(['service_request_id' => $requestId, 'path' => $path, 'mime_type' => match (pathinfo($path, PATHINFO_EXTENSION)) {
                'png' => 'image/png',
                'webp' => 'image/webp',
                'mp4' => 'video/mp4',
                'mov' => 'video/quicktime',
                'webm' => 'video/webm',
                default => 'image/jpeg',
            }, 'created_at' => now()]);
        }
    }

    /**
     * Ties the on-site service visit of the same order to the request (IAD-73).
     */
    public function linkAppointment(string $publicId, int $appointmentId, ?int $actorId): void
    {
        $request = DB::table('service_requests')->where('public_id', $publicId)->firstOrFail();

        if (! DB::table('appointments')->where('id', $appointmentId)->where('kind', 'service_visit')->where('order_id', $request->order_id)->exists()) {
            throw ServiceRequestException::invalidLink();
        }

        DB::table('service_requests')->where('id', $request->id)->update(['appointment_id' => $appointmentId, 'updated_at' => now()]);
        $this->log((int) $request->id, 'appointment_linked', $actorId, ['appointment_id' => $appointmentId]);
    }

    /**
     * Ties the spare-part order (a normal order of standard products, IAD-77) to the request; it must belong to the same member and be another order.
     */
    public function linkPartOrder(string $publicId, int $orderId, ?int $actorId): void
    {
        $request = DB::table('service_requests')->where('public_id', $publicId)->firstOrFail();
        $order = DB::table('orders')->where('id', $orderId)->first(['id', 'user_id']);

        if ($order === null || (int) $order->id === (int) $request->order_id || ($request->user_id !== null && (int) $order->user_id !== (int) $request->user_id)) {
            throw ServiceRequestException::invalidLink();
        }

        DB::table('service_requests')->where('id', $request->id)->update(['part_order_id' => $orderId, 'updated_at' => now()]);
        $this->log((int) $request->id, 'part_order_linked', $actorId, ['order_id' => $orderId]);
    }

    /**
     * @throws ModelNotFoundException when no request has this public id: a log row or a file for request 0 must never be written
     */
    private function idOf(string $publicId): int
    {
        return (int) DB::table('service_requests')->where('public_id', $publicId)->firstOrFail(['id'])->id;
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function log(int $requestId, string $kind, ?int $actorId, array $properties): void
    {
        DB::table('activity_log')->insert([
            'public_id' => Str::upper((string) Str::ulid()), 'log_name' => 'service_request', 'description' => 'service_request.'.$kind,
            'subject_type' => 'service_request', 'subject_id' => $requestId, 'causer_type' => $actorId === null ? null : User::class, 'causer_id' => $actorId,
            'properties' => json_encode($properties, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
