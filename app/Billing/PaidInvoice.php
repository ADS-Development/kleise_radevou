<?php

declare(strict_types=1);

namespace App\Billing;

use DateTimeImmutable;

/**
 * A paid invoice of the billing provider's, in a value of ours: what our own ERP needs to issue
 * the tax document for one subscription charge. Who paid is as the provider's invoice froze it, the
 * name, the tax id and the address the payment page took, each null where the invoice holds none.
 * The amounts are minor units of the currency: the net and the tax add up to the total, and paid is
 * what the card was charged, less than the total where a credit from an earlier plan change covered
 * part of it.
 *
 * The price and the period are those of the plan's own line, and live is false for a payment made
 * with the provider's test keys, which is no money.
 */
final readonly class PaidInvoice
{
    /**
     * @param  list<string>  $address  the address a line an entry, the country's code last
     */
    public function __construct(
        public string $id,
        public ?string $number,
        public ?string $customerName,
        public ?string $customerEmail,
        public ?string $taxId,
        public array $address,
        public ?string $priceId,
        public ?DateTimeImmutable $periodStart,
        public ?DateTimeImmutable $periodEnd,
        public string $currency,
        public int $netMinor,
        public int $taxMinor,
        public int $totalMinor,
        public int $paidMinor,
        public DateTimeImmutable $paidAt,
        public bool $live,
    ) {}
}
