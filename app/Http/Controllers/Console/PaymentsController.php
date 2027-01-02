<?php

declare(strict_types=1);

namespace App\Http\Controllers\Console;

use App\Http\CsvDownload;
use App\Http\PaymentCsv;
use App\Http\Requests\ConsolePaymentsRequest;
use App\Platform\ConsoleTime;
use App\Platform\ListedPayment;
use App\Platform\PaymentList;
use DateTimeImmutable;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The console's payments list under operator, GET /payments: every subscription charge the
 * businesses paid, latest first, with what the platform's own ERP needs to issue its tax document.
 * Rendered from our own rows, which the billing webhook writes; the provider is asked nothing.
 *
 * The query string is the list's whole state, read tolerantly. The filters are read eager and the
 * page is a closure, so a filter or a page is a partial reload of the two. GET /payments/csv
 * answers every payment the same filters match as a file, whatever page is on screen.
 */
final readonly class PaymentsController
{
    public function __construct(private PaymentList $list, private ConsoleTime $time) {}

    public function index(ConsolePaymentsRequest $request): InertiaResponse
    {
        $query = $request->filter();

        return Inertia::render('console/Payments', [
            'filters' => ['search' => $query->search ?? '', 'from' => $query->from ?? '', 'to' => $query->to ?? ''],
            'payments' => function () use ($query): array {
                $read = $this->list->page($query);

                return [
                    'rows' => array_map($this->row(...), $read['records']),
                    'total' => $read['total'],
                    'page' => $query->page,
                    'page_size' => PaymentList::PAGE_SIZE,
                ];
            },
        ]);
    }

    public function csv(ConsolePaymentsRequest $request): StreamedResponse
    {
        $query = $request->filter();
        $name = implode('-', array_filter(['payments', $query->from === null ? null : 'from-'.$query->from, $query->to === null ? null : 'to-'.$query->to], is_string(...)));

        return CsvDownload::of(PaymentCsv::rows($this->list->every($query), $this->time->zone()), $name.'.csv');
    }

    /**
     * @return array<string, mixed>
     */
    private function row(ListedPayment $payment): array
    {
        return [
            'id' => $payment->id,
            'paid_at' => $this->time->onScreen($payment->paidAt),
            'number' => $payment->number,
            'business' => $payment->business,
            'detail' => $payment->slug === null ? null : '/tenants/'.$payment->slug,
            'customer' => $payment->customerName,
            'tax_id' => $payment->taxId,
            'address' => $payment->address,
            'email' => $payment->customerEmail,
            'plan' => $payment->plan,
            'period_from' => $this->day($payment->periodStart),
            'period_to' => $this->day($payment->periodEnd),
            'net' => $payment->net->decimal(),
            'tax' => $payment->tax->decimal(),
            'total' => $payment->total->decimal(),
            'charged' => $payment->paid->minor === $payment->total->minor ? null : $payment->paid->decimal(),
            'currency' => $payment->total->currency->code,
            'live' => $payment->live,
        ];
    }

    private function day(?DateTimeImmutable $instant): ?string
    {
        return $instant?->setTimezone($this->time->zone())->format('d/m/Y');
    }
}
