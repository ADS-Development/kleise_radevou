<?php

declare(strict_types=1);

namespace App\Platform;

use App\Domain\Money\Money;
use DateTimeImmutable;

/**
 * One row of the payments list: a subscription charge as subscription_payments holds it, with the
 * business's slug as it stands now, null once the business is closed or its row is gone. The
 * amounts carry one currency, and live is false for a payment made with the provider's test keys.
 */
final readonly class ListedPayment
{
    /**
     * @param  list<string>  $address
     */
    public function __construct(
        public int $id,
        public string $business,
        public ?string $slug,
        public string $invoiceId,
        public ?string $number,
        public ?string $customerName,
        public ?string $customerEmail,
        public ?string $taxId,
        public array $address,
        public ?string $plan,
        public ?DateTimeImmutable $periodStart,
        public ?DateTimeImmutable $periodEnd,
        public Money $net,
        public Money $tax,
        public Money $total,
        public Money $paid,
        public DateTimeImmutable $paidAt,
        public bool $live,
    ) {}
}
