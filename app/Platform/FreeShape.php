<?php

declare(strict_types=1);

namespace App\Platform;

use App\Application\Clock;
use App\Billing\Entitlements;
use App\Billing\ProviderStatus;
use App\Billing\Resubscribe;
use App\Billing\SubscriptionState;
use App\Infrastructure\Db\SqlText;
use App\Infrastructure\Db\TextArray;
use App\Tenancy\TenantStatus;
use DateInterval;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use stdClass;

/**
 * Moves the accounts of the time the plans were sold to the free shape of TenantPlan::free with the
 * full feature set: a trial, one that ended unpaid, a former subscriber, and a free one whose set
 * was narrower. tenant:free asks it, first to say what would change and then to change it.
 *
 * Left as they are, each with why: an account whose subscription may still charge its card, since
 * forgetting it here would leave the card charged with no account naming it; one whose checkout may
 * still be paid; and a closing one, whose closing is not this command's to undo. The row an account
 * keeps of an ended subscription is deleted, its customer handed back for the record. The payments
 * list keeps every payment.
 */
final readonly class FreeShape
{
    public function __construct(private DatabaseManager $db, private Clock $clock) {}

    /**
     * Every account that is not already free with everything, in id order, and what becomes of it.
     *
     * @return list<FreedAccount>
     */
    public function apply(bool $write): array
    {
        return $this->db->connection()->transaction(function (Connection $db) use ($write): array {
            $accounts = [];

            foreach ($db->select(
                'select t.id, t.slug, t.status, t.subscription_state, t.trial_ends_at is not null as trial_end, t.entitlements @> ?::text[] as everything,
                        s.tenant_id is not null as subscribed, s.provider_customer_id as customer, s.provider_subscription_id as subscription, s.status as provider_status,
                        coalesce(s.checkout_session_id is not null and s.checkout_opened_at > ?::timestamptz, false) as paying
                 from tenants t left join subscriptions s on s.tenant_id = t.id
                 where t.status not in (?, ?) order by t.id for update of t',
                [
                    TextArray::encode(Entitlements::all()->toSlugs()),
                    SqlText::instant($this->clock->now()->sub(new DateInterval(Resubscribe::CHECKOUT_LIFETIME))),
                    TenantStatus::Provisioning->value,
                    TenantStatus::Closed->value,
                ],
            ) as $row) {
                if (! $row instanceof stdClass || ! is_int($row->id) || ! is_string($row->slug) || ! is_string($row->subscription_state)) {
                    throw CentralRow::misshapen('id', 'The free shape');
                }

                if ($row->everything === true && TenantPlan::free(SubscriptionState::from($row->subscription_state), $row->trial_end === true, $row->subscribed === true)) {
                    continue;
                }

                $left = self::left($row);
                $accounts[] = new FreedAccount($row->slug, $row->subscription_state, $left, is_string($row->customer) ? $row->customer : null);

                if ($write && $left === null) {
                    $db->delete('delete from subscriptions where tenant_id = ?', [$row->id]);
                    $db->update(
                        'update tenants set subscription_state = ?, entitlements = ?::text[], narrowed = ?::text[], plan_ref = null, grace_ends_at = null,
                             trial_ends_at = null, trial_three_days_sent_at = null, trial_ends_today_sent_at = null, updated_at = now() where id = ?',
                        [SubscriptionState::Active->value, TextArray::encode(Entitlements::all()->toSlugs()), TextArray::encode([]), $row->id],
                    );
                }
            }

            return $accounts;
        });
    }

    /** Why an account is left as it is, or null where it is moved. */
    private static function left(stdClass $row): ?string
    {
        $status = is_string($row->provider_status) ? ProviderStatus::tryFrom($row->provider_status) : null;

        return match (true) {
            $row->status === TenantStatus::Closing->value => 'it is closing',
            $row->subscription !== null && ! in_array($status, [ProviderStatus::Canceled, ProviderStatus::IncompleteExpired], true) => 'its subscription may still charge the card; cancel it at the provider first',
            $row->paying === true => 'its checkout may still be paid; try again in a day',
            default => null,
        };
    }
}
