<?php

declare(strict_types=1);

namespace App\Services\Invoicing\Parasut;

use App\Data\Invoicing\InvoiceBuyer;
use App\Data\Invoicing\InvoiceLine;
use App\Data\Invoicing\InvoiceRequest;
use App\Exceptions\Invoicing\InvoiceException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Finds or creates the Paraşüt records a sales invoice points to: the contact (`/contacts`, filters `tax_number`, `email`)
 * and one product per line (`/products`, filter `code`). Product ids are remembered for a day; contacts are looked up each time.
 */
final readonly class ParasutDirectory
{
    /**
     * A product deleted at Paraşüt must not poison every later document, so a remembered id expires and is looked up again.
     */
    private const int PRODUCT_ID_TTL_HOURS = 24;

    public function __construct(private ParasutClient $client, private ParasutPayloads $payloads, private ParasutAccount $account) {}

    public function contactId(InvoiceBuyer $buyer): string
    {
        $filter = match (true) {
            $buyer->isIdentified() && $buyer->taxNumber !== null => ['filter[tax_number]' => $buyer->taxNumber],
            $buyer->email !== null => ['filter[email]' => $buyer->email],
            default => null,
        };

        if ($filter !== null) {
            $found = $this->client->get('contacts', [...$filter, 'filter[account_type]' => 'customer']);

            foreach ($this->rows($found) as $row) {
                if (($row['attributes']['name'] ?? null) === $buyer->name) {
                    return (string) $row['id'];
                }

                // A tax number is the legal identity (ADR-0120): a different trade name at the same number is the same contact, so it is reused and noted.
                if ($buyer->isIdentified()) {
                    Log::notice('Paraşüt contact reused for a tax number with a different name.', ['contact_id' => (string) $row['id']]);

                    return (string) $row['id'];
                }
            }
        }

        return $this->created($this->client->post('contacts', $this->payloads->contact($buyer)));
    }

    public function productId(InvoiceLine $line, InvoiceRequest $request): string
    {
        $key = 'parasut:product:'.$this->account->fingerprint().':'.hash('sha256', $line->code);
        $known = Cache::get($key);

        if (is_string($known)) {
            return $known;
        }

        $rows = $this->rows($this->client->get('products', ['filter[code]' => $line->code]));
        $id = $rows === [] ? $this->created($this->client->post('products', $this->payloads->product($line, $request))) : (string) $rows[0]['id'];
        Cache::put($key, $id, now()->addHours(self::PRODUCT_ID_TTL_HOURS));

        return $id;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Response $response): array
    {
        if (! $response->successful()) {
            throw InvoiceException::integrator($this->client->describe($response));
        }

        $data = $response->json('data');

        return is_array($data) ? array_values(array_filter($data, static fn (mixed $row): bool => is_array($row) && isset($row['id']))) : [];
    }

    private function created(Response $response): string
    {
        $id = $response->json('data.id');

        if ($response->status() !== 201 || ! is_scalar($id)) {
            throw InvoiceException::integrator($this->client->describe($response));
        }

        return (string) $id;
    }
}
