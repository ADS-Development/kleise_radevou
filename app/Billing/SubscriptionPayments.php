<?php

declare(strict_types=1);

namespace App\Billing;

use App\Infrastructure\Db\SqlText;
use App\OwnDomain\DomainSubscriptions;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\DatabaseManager;

/**
 * The one writer of subscription_payments: a row per paid invoice, for the console's payments list
 * our own ERP is fed from. Both of the provider's success events and every redelivery name one
 * invoice, whose id is unique, so a payment is recorded once however often it is heard of.
 *
 * The business is found by the provider's customer, its account's or its own domain's, and its name is copied onto the row with the
 * plan's, so the row still reads once the account is deleted or the catalogue changes. An invoice
 * of nothing, or of a credit, charged nobody and is not recorded, and neither is one of a customer
 * no tenant answers to, which the webhook has already logged.
 */
final readonly class SubscriptionPayments
{
    public function __construct(private DatabaseManager $db, private PlanCatalogue $catalogue, #[Config('own_domains.price_id')] private mixed $domainPrice) {}

    public function record(PaidInvoice $invoice, string $customerId): void
    {
        if ($invoice->totalMinor <= 0) {
            return;
        }

        $this->db->connection()->insert(
            'insert into subscription_payments (tenant_id, business, provider_invoice_id, number, customer_name, customer_email, tax_id, address, plan,
                 period_start, period_end, currency, net_minor, tax_minor, total_minor, paid_minor, paid_at, live)
             select t.id, t.name, ?, ?, ?, ?, ?, ?, ?, ?::timestamptz, ?::timestamptz, ?, ?, ?, ?, ?, ?::timestamptz, ?
             from (select tenant_id from subscriptions where provider_customer_id = ?
                   union select tenant_id from own_domain_subscriptions where provider_customer_id = ?) s join tenants t on t.id = s.tenant_id
             on conflict (provider_invoice_id) do nothing',
            [
                $invoice->id,
                $invoice->number,
                $invoice->customerName,
                $invoice->customerEmail,
                $invoice->taxId,
                $invoice->address === [] ? null : implode("\n", $invoice->address),
                $this->planName($invoice->priceId),
                $invoice->periodStart === null ? null : SqlText::instant($invoice->periodStart),
                $invoice->periodEnd === null ? null : SqlText::instant($invoice->periodEnd),
                $invoice->currency,
                $invoice->netMinor,
                $invoice->taxMinor,
                $invoice->totalMinor,
                $invoice->paidMinor,
                SqlText::instant($invoice->paidAt),
                $invoice->live,
                $customerId,
                $customerId,
            ],
        );
    }

    /** The catalogue's name for a price, or null where no plan carries it or nobody can read the catalogue. */
    private function planName(?string $priceId): ?string
    {
        if ($priceId !== null && $priceId === $this->domainPrice) {
            return DomainSubscriptions::NAME;
        }

        try {
            return PlanChange::currentOf($this->catalogue->plans(), $priceId)?->name;
        } catch (CatalogueUnreadable) {
            return null;
        }
    }
}
