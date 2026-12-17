<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Models\CustomerAddress;
use App\Models\User;
use App\Services\Identity\EmailKey;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Everything the shop holds about a signed-in member, as one array (KVKK m. 11, GDPR m. 15 and 20; MUS-82). Internal ids are
 * never exported: records are named by their public id. Passwords, tokens and recovery codes are never part of it. The scope is every
 * table that names the member: account, addresses, orders, returns, service requests, appointments, reviews, questions, favourites,
 * stock alerts, invoices, refunds, notifications, newsletter and other permissions (ADR-0120). Staff notes are internal and not part of it.
 */
final readonly class PersonalDataExport
{
    /**
     * @return array<string, mixed>
     */
    public function data(User $user): array
    {
        $orders = DB::table('orders')->where('user_id', $user->id)->orderBy('id')->get();
        $orderIds = $orders->pluck('id')->all();
        $contacts = DB::table('order_contacts')->whereIn('order_id', $orderIds)->get(['order_id', 'email', 'phone', 'first_name', 'last_name'])->keyBy('order_id');
        $addresses = DB::table('order_addresses')->whereIn('order_id', $orderIds)->get(['order_id', 'kind', 'first_name', 'last_name', 'company_name', 'tax_office', 'tax_number', 'national_id', 'province_name', 'district_name', 'address_line1', 'postal_code'])->groupBy('order_id');
        $corrections = DB::table('order_delivery_address_revisions')->whereIn('order_id', $orderIds)->orderBy('sequence')->get(['order_id', 'first_name', 'last_name', 'company_name', 'province_name', 'district_name', 'neighbourhood_name', 'address_line1', 'address_line2', 'postal_code', 'directions', 'phone', 'created_at'])->groupBy('order_id');
        $items = DB::table('order_items')->whereIn('order_id', $orderIds)->orderBy('line_no')->get(['order_id', 'product_title_snapshot', 'quantity', 'width_mm', 'height_mm', 'total_minor'])->groupBy('order_id');
        $withoutOrder = static fn (object $row): array => array_diff_key((array) $row, ['order_id' => true]);

        return [
            'generated_at' => now()->toIso8601String(),
            'profile' => [
                'public_id' => $user->public_id, 'first_name' => $user->first_name, 'last_name' => $user->last_name, 'email' => $user->email, 'phone' => $user->phone,
                'preferred_locale' => $user->preferred_locale, 'country_code' => $user->country_code, 'pending_email' => $user->pending_email, 'pending_phone' => $user->pending_phone, 'dealer_number' => $user->dealer_number, 'created_at' => (string) $user->created_at, 'last_login_at' => (string) $user->last_login_at,
            ],
            // The model decrypts the T.C. identity number: it is the member's own data (CK-006).
            'addresses' => CustomerAddress::query()->with(['province', 'district'])->where('user_id', $user->id)->orderBy('id')->get()->map(static fn (CustomerAddress $address): array => [
                ...$address->only(['public_id', 'label', 'customer_type', 'first_name', 'last_name', 'company_name', 'tax_office', 'tax_number', 'national_id', 'phone', 'country_code', 'region_text', 'city_text']),
                // A Turkish address names its province and district through the reference tables (the text columns are for other countries).
                'province_name' => $address->province?->name, 'district_name' => $address->district?->name,
                ...$address->only(['neighbourhood_name', 'address_line1', 'address_line2', 'postal_code', 'directions']),
            ])->all(),
            'orders' => $orders->map(fn (object $order): array => [
                'order_number' => $order->order_number, 'public_id' => $order->public_id, 'status' => $order->status, 'currency' => $order->currency_code, 'total_minor' => (int) $order->total_minor, 'placed_at' => $order->placed_at, 'created_at' => $order->created_at,
                'contact' => ($contact = $contacts->get($order->id)) === null ? null : $withoutOrder($contact),
                'addresses' => $addresses->get($order->id, collect())->map(static fn (object $row): array => [...$withoutOrder($row), 'national_id' => is_string($cipher = ((array) $row)['national_id'] ?? null) ? rescue(static fn (): string => Crypt::decryptString($cipher), null, false) : null])->values()->all(),
                'delivery_address_corrections' => $corrections->get($order->id, collect())->map($withoutOrder)->values()->all(),
                'items' => $items->get($order->id, collect())->map($withoutOrder)->values()->all(),
            ])->all(),
            'invoices' => DB::table('invoices as i')->join('orders as o', 'o.id', '=', 'i.order_id')->where('o.user_id', $user->id)->orderBy('i.id')->get(['i.public_id', 'o.order_number', 'i.kind as invoice_kind', 'i.document_type', 'i.document_number', 'i.status', 'i.currency_code as currency', 'i.total_minor', 'i.tax_minor', 'i.issued_at'])->map(static fn (object $row): array => (array) $row)->all(),
            // Money paid back to the member; the payee IBAN stays encrypted at rest, so only its last four digits leave.
            'refunds' => DB::table('refunds as r')->join('orders as o', 'o.id', '=', 'r.order_id')->where('o.user_id', $user->id)->orderBy('r.id')->get(['r.public_id', 'o.order_number', 'r.currency_code as currency', 'r.amount_minor', 'r.shipping_refund_minor', 'r.reason_code', 'r.method', 'r.payee_name', 'r.payee_iban_last4', 'r.manual_completed_at', 'r.created_at'])->map(static fn (object $row): array => (array) $row)->all(),
            'returns' => DB::table('returns')->where('user_id', $user->id)->orderBy('id')->get(['public_id', 'status', 'reason_code', 'customer_note', 'requested_at'])->map(static fn (object $row): array => (array) $row)->all(),
            'service_requests' => DB::table('service_requests')->where('user_id', $user->id)->orderBy('id')->get(['public_id', 'status', 'fault_type_key', 'description', 'contact_name', 'contact_phone', 'contact_email', 'created_at'])->map(static fn (object $row): array => (array) $row)->all(),
            'reviews' => DB::table('reviews')->where('user_id', $user->id)->orderBy('id')->get(['public_id', 'rating', 'title', 'body', 'status', 'created_at'])->map(static fn (object $row): array => (array) $row)->all(),
            'store_reviews' => DB::table('store_reviews')->where('user_id', $user->id)->orderBy('id')->get(['public_id', 'rating', 'delivery_rating', 'communication_rating', 'installation_rating', 'body', 'status', 'created_at'])->map(static fn (object $row): array => (array) $row)->all(),
            'questions' => DB::table('product_questions')->where('user_id', $user->id)->orderBy('id')->get(['public_id', 'question', 'answer', 'status', 'created_at'])->map(static fn (object $row): array => (array) $row)->all(),
            // Questions sent from the FAQ search have no account; only a verified address ties them to the member (spec 097).
            'faq_questions' => $user->email_verified_at === null ? [] : DB::table('faq_questions')->where('asker_email', EmailKey::of((string) $user->email))->orderBy('id')->get(['public_id', 'question', 'answer', 'status', 'asked_on', 'created_at'])->map(static fn (object $row): array => (array) $row)->all(),
            'favorites' => DB::table('favorites as f')->join('products as p', 'p.id', '=', 'f.product_id')->where('f.user_id', $user->id)->orderBy('f.id')->get(['p.public_id as product', 'f.created_at'])->map(static fn (object $row): array => (array) $row)->all(),
            'stock_alerts' => DB::table('back_in_stock_subscriptions')->where('user_id', $user->id)->orderBy('id')->get(['public_id', 'channel', 'status', 'created_at'])->map(static fn (object $row): array => (array) $row)->all(),
            'appointments' => DB::table('appointments')->where('user_id', $user->id)->orderBy('id')->get(['public_id', 'kind', 'status', 'contact_name', 'contact_phone', 'contact_email', 'address_snapshot', 'preferred_date', 'scheduled_start_at', 'note', 'created_at'])->map(static fn (object $row): array => (array) $row)->all(),
            'notifications' => DB::table('notifications')->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', $user->id)->orderBy('created_at')->get(['type', 'data', 'read_at', 'created_at'])->map(static fn (object $row): array => (array) $row)->all(),
            'newsletter' => DB::table('consents')->where('recipient_key', $user->email_key)->where('channel', 'email')->where('purpose', 'marketing')->orderBy('id')->get(['action', 'source', 'occurred_at'])->map(static fn (object $row): array => (array) $row)->all(),
            'consents' => DB::table('consents')->where('user_id', $user->id)->orderBy('id')->get(['channel', 'purpose', 'action', 'source', 'occurred_at'])->map(static fn (object $row): array => (array) $row)->all(),
        ];
    }
}
