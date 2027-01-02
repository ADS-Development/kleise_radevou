<?php

declare(strict_types=1);

namespace App\OwnDomain;

use App\Application\Clock;
use App\Billing\BillingNotConfigured;
use App\Billing\BillingNotice;
use App\Billing\BillingProvider;
use App\Billing\BillingProviderFailed;
use App\Billing\Checkout;
use App\Billing\Entitlements;
use App\Billing\NoticeKind;
use App\Billing\Payer;
use App\Billing\Plan;
use App\Billing\PlanCatalogue;
use App\Billing\ProviderStatus;
use App\Billing\Resubscribe;
use App\Billing\SubscriptionSnapshot;
use App\Domain\Money\Currency;
use App\Domain\Money\Money;
use App\Infrastructure\Db\Busy;
use App\Infrastructure\Db\SqlState;
use App\Infrastructure\Db\SqlText;
use App\Tenancy\BusinessDetails;
use App\Tenancy\Tenant;
use App\Tenancy\TenantStatus;
use DateInterval;
use DateTimeImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;
use Psr\Log\LoggerInterface;

/**
 * The one thing charged for while the product is free: a business's own domain, a monthly
 * subscription it starts from the Own domain screen on the provider's own page.
 *
 * It is a subscription of its own, under a provider customer of its own, and the one writer of
 * own_domain_subscriptions. The account's subscription state is never read or written here, so
 * whatever happens to this payment the business keeps its account, its settings and its bookings,
 * and only its domain leads back to the subdomain.
 *
 * The provider's word is always asked again, never taken from a notification, with the row locked
 * across the question, so notifications out of order or at once land on the truth as it stands.
 * A failed charge opens the grace of billing.grace_days once; the domain stays up through it, and
 * domains:check ends it. A cancellation at the period's end keeps the domain until the provider says
 * the subscription ended.
 */
final readonly class DomainSubscriptions
{
    /** The name the payments list gives what was paid for; it is for the console and the ERP, in English. */
    public const string NAME = 'Own domain';

    public const string SECOND = 'A business has two running own-domain subscriptions; the later one is to be cancelled and refunded at the provider by hand';

    public const string UNKNOWN_STATUS = 'The billing provider reported an own-domain subscription in a status this build does not know; what the row holds stands';

    public const string AFTER_CLOSE = 'An own-domain subscription was paid for after its account closed; it is cancelled, and the payment is to be refunded at the provider by hand';

    public const string CANCEL_LOGGED = 'The billing provider could not cancel the own-domain subscription of a closed account; it is to be cancelled at the provider by hand';

    public const string NUMBER_REFUSED = 'The billing provider would not take the tax number a business gave; its checkout asks for it again';

    /**
     * @param  array{amount: int, currency: string}  $price
     */
    public function __construct(
        private DatabaseManager $db,
        private Clock $clock,
        private BillingProvider $provider,
        private PlanCatalogue $catalogue,
        private OwnDomains $domains,
        private LoggerInterface $log,
        #[Config('own_domains.price')] private array $price,
        #[Config('own_domains.price_id')] private mixed $priceId,
        #[Config('own_domains.tax_rate')] private mixed $taxRate,
        #[Config('billing.provider.automatic_tax')] private mixed $automaticTax,
        #[Config('site.demo_slug')] private string $demoSlug,
    ) {}

    public function of(Tenant $tenant): ?DomainSubscription
    {
        $row = $this->connection()->selectOne('select '.DomainSubscription::columns().' from own_domain_subscriptions where tenant_id = ?', [$tenant->id]);

        return $row === null ? null : DomainSubscription::of($row);
    }

    /** Whether the business can buy the add-on itself here: a domain can be connected, the provider's price is named and VAT can be added to it. */
    public function sold(Tenant $tenant): bool
    {
        return $this->plan() !== null && $this->domains->open() && $tenant->status === TenantStatus::Active && $tenant->slug !== $this->demoSlug;
    }

    /** Whether the row's checkout can still be finished. */
    public function awaits(DomainSubscription $subscription): bool
    {
        return $subscription->checkoutOpenedAt !== null
            && $subscription->checkoutOpenedAt > $this->clock->now()->sub(new DateInterval(Resubscribe::CHECKOUT_LIFETIME));
    }

    /**
     * Answers where to send the owner to pay. A checkout opened less than a day ago is answered
     * again rather than a second one opened, and two presses at once wait for each other.
     *
     * @throws DomainNotSold
     * @throws BillingProviderFailed
     * @throws BillingNotConfigured
     * @throws Busy
     */
    public function start(Tenant $tenant, string $email, string $returnUrl): string
    {
        $plan = $this->plan();

        if ($plan === null || ! $this->sold($tenant)) {
            throw new DomainNotSold(DomainNotSold::CLOSED);
        }

        try {
            return $this->connection()->transaction(function (Connection $db) use ($tenant, $plan, $email, $returnUrl): string {
                $db->statement(sprintf("set local lock_timeout = '%s'", Resubscribe::LOCK_TIMEOUT));
                $db->insert('insert into own_domain_subscriptions (tenant_id) values (?) on conflict (tenant_id) do nothing', [$tenant->id]);
                $row = $this->locked($db, 'tenant_id', (string) $tenant->id);

                if ($row?->running() === true) {
                    throw new DomainNotSold(DomainNotSold::RUNNING);
                }

                $details = BusinessDetails::of($tenant);
                $payer = Payer::of($details);

                if ($row?->checkoutUrl !== null && $this->awaits($row) && ! $this->outdated($row, $payer)) {
                    return $row->checkoutUrl;
                }

                $checkout = $this->open($tenant, $plan, $row?->customerId, $details->invoiceEmail ?? $email, $payer, $returnUrl);
                $db->update(
                    'update own_domain_subscriptions set provider_customer_id = ?, checkout_session_id = ?, checkout_url = ?, checkout_payer = ?, checkout_opened_at = ?::timestamptz, updated_at = now() where tenant_id = ?',
                    [$checkout->customerId, $checkout->sessionId, $checkout->url, $payer?->fingerprint(), SqlText::instant($this->clock->now()), $tenant->id],
                );

                return $checkout->url;
            });
        } catch (QueryException $cause) {
            throw SqlState::of($cause) === SqlState::LockNotAvailable ? Busy::on($tenant->slug, $cause) : $cause;
        }
    }

    /**
     * Whether the open checkout is for tax details the business has since changed, and is now
     * closed. One the provider will not close, paid a moment ago perhaps, stays the one handed out,
     * so two are never open to be paid.
     */
    private function outdated(DomainSubscription $row, ?Payer $payer): bool
    {
        if ($row->checkoutSessionId === null || $row->checkoutPayer === $payer?->fingerprint()) {
            return false;
        }

        try {
            $this->provider->expireCheckout($row->checkoutSessionId);
        } catch (BillingProviderFailed) {
            return false;
        }

        return true;
    }

    /** Opens the checkout, its customer carrying the business's tax details first where it gave them. */
    private function open(Tenant $tenant, Plan $plan, ?string $customerId, string $email, ?Payer $payer, string $returnUrl): Checkout
    {
        $customer = $payer === null ? null : $this->provider->identify($customerId, $email, $payer);

        if ($customer?->identified === false) {
            $this->log->warning(self::NUMBER_REFUSED, ['tenant' => $tenant->slug]);
        }

        return $this->provider->startCheckout($plan, $customer->customerId ?? $customerId, $email, $returnUrl, $returnUrl, identified: $customer->identified ?? false);
    }

    /**
     * Handles a notification about an own-domain subscription, and answers whether it was one: the
     * customer, or the subscription where no customer is named, is a row's here.
     */
    public function heard(BillingNotice $notice): bool
    {
        [$column, $value] = $notice->customerId !== null ? ['provider_customer_id', $notice->customerId] : ['provider_subscription_id', $notice->subscriptionId];

        if ($notice->kind === NoticeKind::Other || $value === null) {
            return false;
        }

        return $this->connection()->transaction(function (Connection $db) use ($notice, $column, $value): bool {
            $row = $this->locked($db, $column, $value);

            if ($row === null) {
                return false;
            }

            if ($notice->subscriptionId === null) {
                return true;
            }

            // Another subscription than the one running is never the row's. One that completes a
            // checkout means the business pays twice, which a person must undo.
            if ($row->running() && $row->subscriptionId !== $notice->subscriptionId) {
                if ($notice->kind === NoticeKind::CheckoutCompleted) {
                    $this->log->error(self::SECOND, ['tenant' => $row->tenantId, 'subscription' => $notice->subscriptionId, 'current' => $row->subscriptionId]);
                }

                return true;
            }

            $snapshot = $this->provider->subscription($notice->subscriptionId);

            // A late word of an old subscription that ended says nothing of the row's own.
            if ($row->subscriptionId !== null && $row->subscriptionId !== $snapshot->subscriptionId && DomainSubscription::ended($snapshot->status)) {
                return true;
            }

            $this->land($db, $row, $snapshot);

            if (! DomainSubscription::ended($snapshot->status) && $db->scalar('select closing_at is not null from tenants where id = ?', [$row->tenantId]) === true) {
                $this->log->error(self::AFTER_CLOSE, ['tenant' => $row->tenantId, 'subscription' => $snapshot->subscriptionId]);
                $this->land($db, $row, $this->provider->cancel($snapshot->subscriptionId));
            }

            return true;
        });
    }

    /** Ends every grace that has run out. Answers how many domains stopped being paid for. */
    public function lapse(): int
    {
        return $this->connection()->update(
            'update own_domain_subscriptions set entitled = false, updated_at = now() where entitled and grace_ends_at <= ?::timestamptz',
            [SqlText::instant($this->clock->now())],
        );
    }

    /**
     * Cancels at once the subscription of an account that closed. A provider that refuses is logged
     * and the close stands.
     */
    public function end(Tenant $tenant): void
    {
        $row = $this->of($tenant);

        if ($row === null || $row->subscriptionId === null || ! $row->running()) {
            return;
        }

        try {
            $ended = $this->provider->cancel($row->subscriptionId);
        } catch (BillingProviderFailed|BillingNotConfigured $refused) {
            $this->log->error(self::CANCEL_LOGGED, ['tenant' => $tenant->slug, 'subscription' => $row->subscriptionId, 'message' => $refused->getMessage()]);

            return;
        }

        $this->land($this->connection(), $row, $ended);
    }

    private function land(Connection $db, DomainSubscription $row, SubscriptionSnapshot $snapshot): void
    {
        $status = ProviderStatus::tryFrom($snapshot->status);

        if ($status === null) {
            $this->log->error(self::UNKNOWN_STATUS, ['tenant' => $row->tenantId, 'subscription' => $snapshot->subscriptionId, 'status' => $snapshot->status]);

            return;
        }

        $now = $this->clock->now();
        $grace = $status === ProviderStatus::PastDue ? $this->graceOf($row, $now) : null;
        $entitled = $status === ProviderStatus::Active || ($grace !== null && $grace > $now);

        // Hearing again of the subscription that ended leaves the checkout opened since to be finished.
        $reopening = $row->subscriptionId === $snapshot->subscriptionId && DomainSubscription::ended($snapshot->status);

        $db->update(
            'update own_domain_subscriptions set provider_subscription_id = ?, status = ?, entitled = ?::boolean, current_period_end = ?::timestamptz, grace_ends_at = ?::timestamptz,
                 checkout_session_id = case when ?::boolean then checkout_session_id end, checkout_url = case when ?::boolean then checkout_url end,
                 checkout_payer = case when ?::boolean then checkout_payer end, checkout_opened_at = case when ?::boolean then checkout_opened_at end, updated_at = now() where tenant_id = ?',
            [$snapshot->subscriptionId, $snapshot->status, $entitled ? 'true' : 'false', SqlText::instant($snapshot->periodEnd), $grace === null ? null : SqlText::instant($grace), ...array_fill(0, 4, $reopening ? 'true' : 'false'), $row->tenantId],
        );
    }

    /** The grace a failed charge has: the one it opened already, or one from now. */
    private function graceOf(DomainSubscription $row, DateTimeImmutable $now): DateTimeImmutable
    {
        return $row->graceEndsAt ?? $now->add(new DateInterval(sprintf('P%dD', $this->catalogue->graceDays())));
    }

    private function plan(): ?Plan
    {
        $priceId = is_string($this->priceId) ? trim($this->priceId) : '';
        $taxRate = is_string($this->taxRate) ? trim($this->taxRate) : '';

        // The price is net: without a way to add VAT every charge would fall short of it.
        return $priceId === '' || ($taxRate === '' && $this->automaticTax !== true)
            ? null
            : new Plan('own_domain', self::NAME, $priceId, Entitlements::none(), new Money($this->price['amount'], Currency::of($this->price['currency'])), $taxRate === '' ? null : $taxRate);
    }

    private function locked(Connection $db, string $column, string $value): ?DomainSubscription
    {
        $row = $db->selectOne('select '.DomainSubscription::columns()." from own_domain_subscriptions where {$column} = ? for update", [$value]);

        return $row === null ? null : DomainSubscription::of($row);
    }

    private function connection(): Connection
    {
        return $this->db->connection();
    }
}
