<?php

declare(strict_types=1);

namespace App\Http\Controllers\Documents;

use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Documents\DocumentPreviews;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * `/{admin}/document-preview/{publicId}/?type=…&format=pdf|html`, behind the admin panel's authentication. An unknown record
 * or type is 404, a missing permission 403.
 */
final readonly class DocumentPreviewController
{
    public function __construct(private DocumentPreviews $previews) {}

    public function __invoke(Request $request, string $publicId): Response
    {
        $viewer = $request->user();
        abort_unless($viewer instanceof User, 403);
        $type = $request->string('type')->toString();
        $asHtml = $request->string('format')->toString() === 'html';

        if ($type === DocumentPreviews::DELIVERY_NOTE) {
            $shipment = Shipment::findByPublicId(Str::upper($publicId));
            abort_if(! $shipment instanceof Shipment, 404);
            abort_unless($viewer->can('ViewAny:Document'), 403);

            return $this->response($this->previews->ofShipment($viewer, $shipment, $asHtml), $asHtml, $type);
        }

        abort_unless(in_array($type, DocumentPreviews::ORDER_TYPES, true), 404);
        $order = Order::findByPublicId(Str::upper($publicId));
        abort_if(! $order instanceof Order, 404);
        abort_unless($this->previews->may($viewer, $type, $order), 403);

        return $this->response($this->previews->ofOrder($viewer, $type, $order, $asHtml), $asHtml, $type);
    }

    private function response(string $body, bool $asHtml, string $type): Response
    {
        return new Response($body, 200, [
            'Content-Type' => $asHtml ? 'text/html; charset=UTF-8' : 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$type.($asHtml ? '.html' : '.pdf').'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
