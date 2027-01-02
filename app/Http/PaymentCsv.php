<?php

declare(strict_types=1);

namespace App\Http;

use App\Platform\ListedPayment;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The payments list's Download CSV as rows, for the platform's own ERP: one header row and a row a
 * payment in the screen's order, the running number first, a field a column and nothing joined, so
 * a column can be matched to a field there. English, as the console is. A day is YYYY-MM-DD on the
 * console's clock, an amount its plain decimal with a dot and the currency in a column of its own.
 * CsvDownload writes the file.
 */
final readonly class PaymentCsv
{
    private const array HEAD = [
        'No.', 'Paid on', 'Invoice number', 'Business', 'Invoiced to', 'Tax ID', 'Address', 'Email',
        'Plan', 'Period from', 'Period to', 'Net', 'VAT', 'Total', 'Charged to card', 'Currency', 'Payment', 'Provider reference',
    ];

    /**
     * @param  list<ListedPayment>  $payments
     * @return list<list<string>>
     */
    public static function rows(array $payments, DateTimeZone $zone): array
    {
        $day = fn (?DateTimeImmutable $instant): string => $instant?->setTimezone($zone)->format('Y-m-d') ?? '';
        $rows = [self::HEAD];

        foreach ($payments as $at => $payment) {
            $rows[] = [
                (string) ($at + 1),
                $day($payment->paidAt),
                $payment->number ?? '',
                $payment->business,
                $payment->customerName ?? '',
                $payment->taxId ?? '',
                implode(', ', $payment->address),
                $payment->customerEmail ?? '',
                $payment->plan ?? '',
                $day($payment->periodStart),
                $day($payment->periodEnd),
                $payment->net->decimal(),
                $payment->tax->decimal(),
                $payment->total->decimal(),
                $payment->paid->decimal(),
                $payment->total->currency->code,
                $payment->live ? 'Real' : 'Test',
                $payment->invoiceId,
            ];
        }

        return $rows;
    }
}
