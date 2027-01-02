<?php

declare(strict_types=1);

namespace App\OwnDomain;

use App\Billing\SubscriptionState;
use DateTimeImmutable;
use DateTimeZone;
use stdClass;
use UnexpectedValueException;

/**
 * One connected host with what decides whether it answers: its own state, and its business's, read
 * with it in one statement. The add-on counts while the business pays for it itself
 * (DomainSubscriptions), or while the console gives it and the account's subscription is active, in
 * grace or on trial, the states every paid feature counts in.
 */
final readonly class OwnDomain
{
    /** Whether the business pays for its domain itself, over tenants t. */
    public const string PURCHASED = 'exists (select 1 from own_domain_subscriptions s where s.tenant_id = t.id and s.entitled)';

    /** The columns of() reads, for a statement over own_domains d joined to tenants t. */
    public const string COLUMNS = 'd.id, d.tenant_id, d.host, d.status, d.provider_ref, d.problem, d.failed_checks, d.checked_at, d.live_since, d.removed_at, t.slug, t.own_domain_since is not null as granted, '.self::PURCHASED.' as purchased, t.own_domain_key, t.subscription_state';

    public function __construct(
        public int $id,
        public int $tenantId,
        public ?string $slug,
        public HostName $host,
        public OwnDomainStatus $status,
        public ?DomainProblem $problem,
        public ?string $providerRef,
        public int $failedChecks,
        public ?DateTimeImmutable $checkedAt,
        public ?DateTimeImmutable $liveSince,
        public bool $removed,
        public bool $paid,
        /** What tells the business's DNS record from every other's; it is the business's for good. */
        public string $key,
    ) {}

    public static function of(mixed $row): self
    {
        if (! $row instanceof stdClass || ! is_int($row->id) || ! is_int($row->tenant_id) || ! is_string($row->host) || ! is_string($row->status) || ! is_int($row->failed_checks) || ! is_bool($row->granted) || ! is_bool($row->purchased) || ! is_string($row->own_domain_key) || ! is_string($row->subscription_state)) {
            throw new UnexpectedValueException('An own domain row is not of the shape its columns have.');
        }

        return new self(
            id: $row->id,
            tenantId: $row->tenant_id,
            slug: is_string($row->slug) ? $row->slug : null,
            host: HostName::stored($row->host),
            status: OwnDomainStatus::from($row->status),
            problem: is_string($row->problem) ? DomainProblem::tryFrom($row->problem) : null,
            providerRef: is_string($row->provider_ref) ? $row->provider_ref : null,
            failedChecks: $row->failed_checks,
            checkedAt: is_string($row->checked_at) ? new DateTimeImmutable($row->checked_at, new DateTimeZone('UTC')) : null,
            liveSince: is_string($row->live_since) ? new DateTimeImmutable($row->live_since, new DateTimeZone('UTC')) : null,
            removed: $row->removed_at !== null,
            paid: $row->purchased || $row->granted && SubscriptionState::tryFrom($row->subscription_state)?->isActive() === true,
            key: $row->own_domain_key,
        );
    }

    /**
     * Whether the domain's DNS record was seen to name this business: the provider is asked for a
     * host only after that.
     */
    public function proven(): bool
    {
        return $this->status !== OwnDomainStatus::Pending || $this->providerRef !== null;
    }

    /** Whether the domain shows the booking page: it has answered a check, a failing one included, and is paid for. */
    public function serves(): bool
    {
        return ! $this->removed && $this->paid && $this->slug !== null && $this->status !== OwnDomainStatus::Pending;
    }

    /** Whether the platform's own address sends its visitors here: it answered at the last check. */
    public function official(): bool
    {
        return $this->serves() && $this->status === OwnDomainStatus::Live;
    }
}
