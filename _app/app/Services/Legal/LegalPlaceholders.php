<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Exceptions\Legal\LegalVersionException;
use App\Services\Content\RichText;

/**
 * The only placeholders a legal text may contain (docs/08-legal/legal-pages.md §3, YSL-21, YSL-22). A text with any other
 * `{name}` token cannot be saved; adding a placeholder is a code change.
 */
final class LegalPlaceholders
{
    public const array ALLOWED = [
        'seller.title', 'seller.address', 'seller.phone', 'seller.email', 'seller.kep', 'seller.mersis', 'seller.tax_office', 'seller.tax_number', 'seller.trade_registry', 'seller.eu_representative', 'seller.verbis',
        'site.name', 'site.url',
        'buyer.name', 'buyer.address', 'buyer.phone', 'buyer.email', 'buyer.invoice_details',
        'order.number', 'order.date', 'order.lines', 'order.subtotal', 'order.vat_breakdown', 'order.shipping', 'order.services', 'order.cod_fee', 'order.discount', 'order.total',
        'order.payment_method', 'order.delivery_estimate', 'withdrawal.notice', 'withdrawal.days', 'withdrawal.refund_days', 'withdrawal.return_days',
        'retention.records_years', 'retention.consent_proof_years', 'retention.request_years', 'retention.security_log_years',
        'privacy.response_days', 'privacy.complaint_days', 'privacy.complaint_limit_days', 'privacy.minimum_age',
        'period.max_delivery_days', 'period.stockout_notice_days', 'period.stockout_refund_days', 'period.force_majeure_days',
    ];

    /** @var list<string> a line that ends with one of these and has no value is left out, so no label is left hanging */
    private const array OPTIONAL = ['{seller.eu_representative}', '{seller.verbis}', '{order.services}', '{order.cod_fee}'];

    /**
     * Plain token replacement. A line that is only a label and one optional detail (the EU representative, a fee that is not charged) is
     * dropped when the detail is empty, so a text never shows "Representative: ".
     *
     * @param  array<string, string>  $values  placeholder token (with braces) => plain-text value
     */
    public static function substitute(string $body, array $values, bool $customerFacing = true): string
    {
        if ($customerFacing) {
            $body = self::withoutDraftNotice($body);
        }

        foreach (self::OPTIONAL as $token) {
            if (($values[$token] ?? null) === '') {
                $body = (string) preg_replace('/^[^\n{}]*'.preg_quote($token, '/').'[ \t]*(\R|$)/mu', '', $body);
                $body = (string) preg_replace('~<p>[^<{}]*'.preg_quote($token, '~').'\s*</p>\s*~u', '', $body);
            }
        }

        // A rich-text body is HTML. A plain-text body turns into HTML as well when a value carries markup of its own, so the
        // filled text is never mistaken for an authored template: a value is plain text and is escaped (line breaks kept).
        $valueHasMarkup = array_filter($values, RichText::isMarkup(...)) !== [];

        if ($valueHasMarkup || RichText::isMarkup($body)) {
            $body = RichText::clean($body);
            $values = array_map(static fn (string $value): string => nl2br(e($value), false), $values);
        }

        // A value that ends a sentence itself ("…teslim edilir.") must not get the template's own full stop on top ("..").
        foreach ($values as $token => $value) {
            if ($value !== '' && str_ends_with($value, '.') && ! str_ends_with($value, '..')) {
                $body = str_replace($token.'.', $token, $body);
            }
        }

        return strtr($body, $values);
    }

    /**
     * Drops every line that is only a label and a detail the shop has not filled in. Used for the imprint, whose lines are all of
     * that form; a contract sentence is never run through it.
     *
     * @param  array<string, string>  $values  placeholder token (with braces) => plain-text value
     */
    public static function withoutEmptyDetailLines(string $body, array $values): string
    {
        foreach (array_keys($values, '', true) as $token) {
            $body = (string) preg_replace('/^[^\n{}<>]*'.preg_quote($token, '/').'[ \t]*(\R|$)/mu', '', $body);
            $body = (string) preg_replace('~<p>[^<{}]*'.preg_quote($token, '~').'\s*</p>\s*~u', '', $body);
        }

        return $body;
    }

    /**
     * Drops the staff-only drafting note lines (config legal.draft_notice_markers) so a customer never reads "draft text".
     */
    public static function withoutDraftNotice(string $body): string
    {
        $markers = array_map(static fn (mixed $marker): string => preg_quote((string) $marker, '/'), (array) config('legal.draft_notice_markers', []));

        if ($markers === []) {
            return $body;
        }

        $body = (string) preg_replace('~<p>[^<]*(?:'.implode('|', $markers).')[^<]*</p>\s*~u', '', $body);

        return (string) preg_replace('/^[^\n]*(?:'.implode('|', $markers).')[^\n]*(?:\R|$)/mu', '', $body);
    }

    /**
     * What a page that is not tied to an order shows for the buyer and order tokens: the contract is filled in at checkout, so the
     * public page says so instead of printing raw `{buyer.name}` tokens (also in llms-full.txt).
     *
     * @return array<string, string> placeholder token (with braces) => plain-text note
     */
    public static function orderNotes(string $locale): array
    {
        $note = (string) __('legal_copy.public_note', [], $locale);
        $tokens = array_filter(self::ALLOWED, static fn (string $name): bool => str_starts_with($name, 'buyer.') || str_starts_with($name, 'order.') || $name === 'withdrawal.notice');

        return array_combine(array_map(static fn (string $name): string => '{'.$name.'}', $tokens), array_fill(0, count($tokens), $note));
    }

    /**
     * @throws LegalVersionException
     */
    public static function assertKnown(string $body): void
    {
        preg_match_all('/\{([a-z_]+\.[a-z_]+)\}/', $body, $matches);
        $unknown = array_values(array_unique(array_diff($matches[1], self::ALLOWED)));

        if ($unknown !== []) {
            throw LegalVersionException::unknownPlaceholders(array_map(static fn (string $name): string => '{'.$name.'}', $unknown));
        }
    }
}
