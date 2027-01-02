<?php

declare(strict_types=1);

namespace App\OwnDomain;

use App\Billing\ProviderStatus;
use App\Infrastructure\Db\SqlText;
use DateTimeImmutable;
use stdClass;
use UnexpectedValueException;

/**
 * A business's subscription to the own-domain add-on as its row holds it. The status is the
 * provider's own word.
 */
final readonly class DomainSubscription
{
    private function __construct(
        public int $tenantId,
        public ?string $customerId,
        public ?string $subscriptionId,
        public ?string $status,
        /** Whether the domain is paid for now, the grace after a failed charge included. */
        public bool $entitled,
        public ?DateTimeImmutable $periodEnd,
        public ?DateTimeImmutable $graceEndsAt,
        public ?string $checkoutSessionId,
        public ?string $checkoutUrl,
        /** The fingerprint of the payer it was started for, null where the business had not given all of it. */
        public ?string $checkoutPayer,
        public ?DateTimeImmutable $checkoutOpenedAt,
    ) {}

    /** The columns of() reads, for a statement over own_domain_subscriptions. */
    public static function columns(): string
    {
        return 'tenant_id, provider_customer_id, provider_subscription_id, status, entitled, checkout_session_id, checkout_url, checkout_payer, '
            .implode(', ', array_map(fn (string $column): string => SqlText::instantColumn($column).' as '.$column, ['current_period_end', 'grace_ends_at', 'checkout_opened_at']));
    }

    public static function of(mixed $row): self
    {
        if (! $row instanceof stdClass || ! is_int($row->tenant_id) || ! is_bool($row->entitled)) {
            throw new UnexpectedValueException('An own domain subscription row is not of the shape its columns have.');
        }

        $text = fn (mixed $value): ?string => is_string($value) ? $value : null;
        $instant = fn (mixed $value): ?DateTimeImmutable => is_string($value) ? SqlText::readInstant($value) : null;

        return new self(
            tenantId: $row->tenant_id,
            customerId: $text($row->provider_customer_id),
            subscriptionId: $text($row->provider_subscription_id),
            status: $text($row->status),
            entitled: $row->entitled,
            periodEnd: $instant($row->current_period_end),
            graceEndsAt: $instant($row->grace_ends_at),
            checkoutSessionId: $text($row->checkout_session_id),
            checkoutUrl: $text($row->checkout_url),
            checkoutPayer: $text($row->checkout_payer),
            checkoutOpenedAt: $instant($row->checkout_opened_at),
        );
    }

    /** Whether the provider may still charge for it: one is named and it has not ended. */
    public function running(): bool
    {
        return $this->subscriptionId !== null && ! self::ended($this->status);
    }

    public static function ended(?string $status): bool
    {
        return in_array($status === null ? null : ProviderStatus::tryFrom($status), [ProviderStatus::Canceled, ProviderStatus::IncompleteExpired], true);
    }
}
