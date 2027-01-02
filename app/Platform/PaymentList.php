<?php

declare(strict_types=1);

namespace App\Platform;

use App\Domain\Money\Currency;
use App\Domain\Money\Money;
use App\Infrastructure\Db\SqlText;
use DateTimeImmutable;
use Illuminate\Database\DatabaseManager;
use stdClass;
use UnexpectedValueException;

/**
 * The subscription payments read for the console: every row of subscription_payments, filtered in
 * SQL, the latest paid first and the later row first within one instant, twenty-five a page for the
 * screen, and every match at once for the file, in the same order.
 *
 * The search is one case-insensitive substring over the business's name, its slug, the name, email
 * and tax id the invoice is to, and the invoice's number, its wildcards literal. The two dates are
 * calendar days in the console's zone, To inclusive, as the tenant list reads its own.
 *
 * It asks the provider nothing and writes nothing.
 */
final readonly class PaymentList
{
    public const int PAGE_SIZE = 25;

    /** The reader's name in a refusal, CentralRow's. */
    private const string READER = 'The payments list';

    private const string FROM = 'from subscription_payments payment left join tenants tenant on tenant.id = payment.tenant_id';

    public function __construct(private DatabaseManager $db, private ConsoleTime $time) {}

    /**
     * One page of the list and how many rows match in all.
     *
     * @return array{records: list<ListedPayment>, total: int}
     */
    public function page(PaymentListQuery $query): array
    {
        [$where, $bindings] = $this->where($query);
        $total = $this->db->connection()->scalar(sprintf('select count(*) %s where %s', self::FROM, $where), $bindings);

        return [
            'records' => $this->read($where.' order by payment.paid_at desc, payment.id desc limit ? offset ?', [...$bindings, self::PAGE_SIZE, ($query->page - 1) * self::PAGE_SIZE]),
            'total' => is_int($total) ? $total : throw new UnexpectedValueException('The payments list counted no integer.'),
        ];
    }

    /**
     * Every row that matches, whatever page the query names.
     *
     * @return list<ListedPayment>
     */
    public function every(PaymentListQuery $query): array
    {
        [$where, $bindings] = $this->where($query);

        return $this->read($where.' order by payment.paid_at desc, payment.id desc', $bindings);
    }

    /**
     * @param  list<string|int>  $bindings
     * @return list<ListedPayment>
     */
    private function read(string $rest, array $bindings): array
    {
        $rows = $this->db->connection()->select(sprintf(
            'select payment.id, payment.business, tenant.slug, payment.provider_invoice_id, payment.number, payment.customer_name, payment.customer_email,'
            .' payment.tax_id, payment.address, payment.plan, %s as period_start, %s as period_end, payment.currency, payment.net_minor, payment.tax_minor,'
            .' payment.total_minor, payment.paid_minor, %s as paid_at, payment.live %s where %s',
            SqlText::instantColumn('payment.period_start'),
            SqlText::instantColumn('payment.period_end'),
            SqlText::instantColumn('payment.paid_at'),
            self::FROM,
            $rest,
        ), $bindings);

        return array_map(self::record(...), array_values($rows));
    }

    /**
     * The query's filters as one condition and what it binds, every field left unset adding none.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function where(PaymentListQuery $query): array
    {
        $conditions = ['true'];
        $bindings = [];

        if ($query->search !== null) {
            $conditions[] = "concat_ws(E'\\n', payment.business, tenant.slug, payment.customer_name, payment.customer_email, payment.tax_id, payment.number) ilike ?";
            $bindings[] = '%'.addcslashes($query->search, '\\%_').'%';
        }

        $from = $query->from === null ? null : $this->time->midnight($query->from, 0);
        $until = $query->to === null ? null : $this->time->midnight($query->to, 1);

        if ($from !== null) {
            $conditions[] = 'payment.paid_at >= ?::timestamptz';
            $bindings[] = SqlText::instant($from);
        }

        if ($until !== null) {
            $conditions[] = 'payment.paid_at < ?::timestamptz';
            $bindings[] = SqlText::instant($until);
        }

        return [implode(' and ', $conditions), $bindings];
    }

    private static function record(mixed $row): ListedPayment
    {
        if (! $row instanceof stdClass
            || ! is_int($row->id)
            || ! is_int($row->net_minor)
            || ! is_int($row->tax_minor)
            || ! is_int($row->total_minor)
            || ! is_int($row->paid_minor)
            || ! is_bool($row->live)) {
            throw new UnexpectedValueException('A payment row came back in a shape this reader does not know.');
        }

        $address = CentralRow::optionalText($row, 'address', self::READER);
        $currency = Currency::of(CentralRow::text($row, 'currency', self::READER));
        $instant = fn (string $column): ?DateTimeImmutable => ($text = CentralRow::optionalText($row, $column, self::READER)) === null ? null : SqlText::readInstant($text);

        return new ListedPayment(
            id: $row->id,
            business: CentralRow::text($row, 'business', self::READER),
            slug: CentralRow::optionalText($row, 'slug', self::READER),
            invoiceId: CentralRow::text($row, 'provider_invoice_id', self::READER),
            number: CentralRow::optionalText($row, 'number', self::READER),
            customerName: CentralRow::optionalText($row, 'customer_name', self::READER),
            customerEmail: CentralRow::optionalText($row, 'customer_email', self::READER),
            taxId: CentralRow::optionalText($row, 'tax_id', self::READER),
            address: $address === null ? [] : explode("\n", $address),
            plan: CentralRow::optionalText($row, 'plan', self::READER),
            periodStart: $instant('period_start'),
            periodEnd: $instant('period_end'),
            net: new Money($row->net_minor, $currency),
            tax: new Money($row->tax_minor, $currency),
            total: new Money($row->total_minor, $currency),
            paid: new Money($row->paid_minor, $currency),
            paidAt: SqlText::readInstant(CentralRow::text($row, 'paid_at', self::READER)),
            live: $row->live,
        );
    }
}
