import { Head, Link, usePage } from '@inertiajs/react';
import { Receipt } from 'lucide-react';
import { firstNumber, Pagination } from '@/components/pagination';
import { SettledList } from '@/components/settled-list';
import { Button, buttonLook } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { DateField } from '@/components/ui/date-field';
import { EmptyState } from '@/components/ui/empty-state';
import { Field } from '@/components/ui/field';
import { TextInput } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { Table, TableBody, TableHead, TableRow, Td, Th } from '@/components/ui/table';
import { keepTyped, useAnsweredBar, usePartialRead } from '@/lib/partial-read';
import { cn } from '@/lib/utils';
import type { ConsoleProps } from '@/types';
import { consoleClock, WEEK_START } from './clock';

/*
 * The payments list: every subscription charge the businesses paid us, latest first, twenty-five a
 * page, with what our own ERP needs to issue the tax document. Each row is the instant paid on the
 * console's clock with the provider's invoice number, the business, linked while it is open, who
 * the invoice is to with the tax id and the address, a missing tax id said in words, the plan and
 * its period, and the net, the VAT and the total as the server spelled them. A payment made with
 * the provider's test keys is marked, since no money moved; one whose card was charged less than
 * the total, a credit having covered part of it, names what was charged.
 *
 * The filter bar and the page work as the tenant list's: the query string is the whole state, every
 * change is a partial reload on the first page, and nothing is optimistic. Download CSV is a plain
 * link to the file of the filters the server last answered, every page of them.
 */

export type PaymentRow = {
    id: number;
    /** The instant paid, spelled by the server on the console's clock. */
    paid_at: string;
    number: string | null;
    business: string;
    /** The path of the tenant's detail, or null once the business is closed. */
    detail: string | null;
    customer: string | null;
    tax_id: string | null;
    address: string[];
    email: string | null;
    plan: string | null;
    period_from: string | null;
    period_to: string | null;
    net: string;
    tax: string;
    total: string;
    /** What the card was charged, where that is not the total. */
    charged: string | null;
    currency: string;
    live: boolean;
};

/** The filters as the server read them, an unset one the empty string; the two dates YYYY-MM-DD. */
export type PaymentFilters = { search: string; from: string; to: string };

type Props = ConsoleProps & {
    filters: PaymentFilters;
    payments: { rows: PaymentRow[]; total: number; page: number; page_size: number };
};

const LIST = '/payments';

const CSV = '/payments/csv';

/** What a filter or a page reads again: the rows and the filters they answer. */
const LIST_PROPS = ['payments', 'filters'];

const PAYMENTS_TITLE = 'Payments';

export const PAYMENTS_LEAD = 'Subscription payments, ready for your ERP. Refunds are not listed here; check them at the billing provider.';

const NO_FILTERS: PaymentFilters = { search: '', from: '', to: '' };

export const NO_PAYMENTS = 'No payments yet';

export const NO_PAYMENTS_SENTENCE = 'Every subscription payment appears here as soon as it is made.';

export const NO_PAYMENTS_MATCH = 'No payments match these filters.';

export const NO_PAYMENTS_ON_PAGE = 'No payments on this page.';

export const PAYMENTS_LIST_ERROR = 'The payments could not be loaded. Check your connection and change a filter to try again.';

export const NO_TAX_ID = 'No tax ID';

export const TEST_PAYMENT = 'Test payment';

const DOWNLOAD = 'Download CSV';

const CLEAR = 'Clear filters';

const CLEARING = 'Clearing filters';

const HEADINGS = ['Paid', 'Business', 'Invoice to', 'Plan', 'Net', 'VAT', 'Total'] as const;

const [PAID_HEADING, BUSINESS_HEADING, TO_HEADING, PLAN_HEADING, NET_HEADING, VAT_HEADING, TOTAL_HEADING] = HEADINGS;

/** The query string of the filters and a page, the unset ones and the first page left out. */
function paymentQuery(filters: PaymentFilters, page: number): Record<string, string> {
    const query = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''));

    return page > 1 ? { ...query, page: String(page) } : query;
}

/** The file of the filters the server answered, every page of them. */
function csvUrl(filters: PaymentFilters): string {
    const query = new URLSearchParams(paymentQuery(filters, 1)).toString();

    return query === '' ? CSV : `${CSV}?${query}`;
}

function filtered(filters: PaymentFilters): boolean {
    return Object.values(filters).some((value) => value !== '');
}

const MUTED = 'block text-sm text-muted-foreground';

const AMOUNT = 'tabular-nums whitespace-nowrap';

export default function Payments() {
    const { props } = usePage<Props>();
    const list = usePartialRead(LIST_PROPS);
    const [filters, setFilters] = useAnsweredBar<PaymentFilters>(props.filters, props.filters, list.loading, (bar) => ({ ...props.filters, search: keepTyped(bar.search, props.filters.search) }));
    const clock = consoleClock(props.zone);
    const { rows, total, page, page_size: pageSize } = props.payments;

    const load = (next: PaymentFilters, to: number) => list.read(LIST, paymentQuery(next, to));

    const change = (next: PaymentFilters) => {
        setFilters(next);
        load(next, 1);
    };

    const emptySentence = total > 0 ? NO_PAYMENTS_ON_PAGE : filtered(props.filters) ? NO_PAYMENTS_MATCH : null;

    return (
        <>
            <Head title={PAYMENTS_TITLE} />
            <div className="admin-payments-screen flex flex-col gap-4">
                <PageHeader
                    title={PAYMENTS_TITLE}
                    actions={
                        total > 0 ? (
                            <a href={csvUrl(props.filters)} className={cn('admin-payments-download', buttonLook('primary'))}>
                                {DOWNLOAD}
                            </a>
                        ) : undefined
                    }
                />
                <p className="admin-payments-lead text-sm text-muted-foreground">{PAYMENTS_LEAD}</p>
                <Card className="admin-filter-bar admin-payments-filters @container flex flex-col gap-3" aria-label="Filters">
                    <div className="admin-filter-bar__fields grid grid-cols-1 gap-3 @xl:grid-cols-3">
                        <Field id="payments-search" label="Search">
                            {(control) => <TextInput {...control} type="search" value={filters.search} placeholder="Business, tax ID or invoice" onChange={(event) => change({ ...filters, search: event.target.value })} />}
                        </Field>
                        <Field id="payments-from" label="Paid from">
                            {(control) => <DateField {...control} className="admin-payments-from" value={filters.from} clock={clock} weekStart={WEEK_START} onChange={(from) => change({ ...filters, from })} />}
                        </Field>
                        <Field id="payments-to" label="Paid to">
                            {(control) => <DateField {...control} className="admin-payments-to" value={filters.to} clock={clock} weekStart={WEEK_START} onChange={(to) => change({ ...filters, to })} />}
                        </Field>
                    </div>
                    {filtered(props.filters) && (
                        <div className="flex">
                            <Button variant="link" className="admin-payments-clear" busy={list.loading} busyLabel={CLEARING} onClick={() => change(NO_FILTERS)}>
                                {CLEAR}
                            </Button>
                        </div>
                    )}
                </Card>
                <SettledList
                    count={rows.length}
                    state={{ loading: list.loading, error: list.error }}
                    errorSentence={PAYMENTS_LIST_ERROR}
                    empty={
                        <Card flush>
                            <EmptyState className="admin-payments-empty" icon={<Receipt />}>
                                {emptySentence ?? (
                                    <>
                                        <p className="text-foreground">{NO_PAYMENTS}</p>
                                        <p>{NO_PAYMENTS_SENTENCE}</p>
                                    </>
                                )}
                            </EmptyState>
                        </Card>
                    }
                >
                    <Card flush className="admin-card admin-payments" aria-labelledby="payments-head">
                        <header className="flex items-center justify-between border-b px-4 py-3">
                            <h2 id="payments-head" className="font-semibold">
                                {PAYMENTS_TITLE}
                            </h2>
                            <p className="admin-payments__count text-sm text-muted-foreground">
                                {rows.length} of {total}
                            </p>
                        </header>
                        <Table numberedFrom={firstNumber(page, pageSize)}>
                            <TableHead>
                                <TableRow>
                                    {HEADINGS.map((heading) => (
                                        <Th key={heading}>{heading}</Th>
                                    ))}
                                </TableRow>
                            </TableHead>
                            <TableBody>
                                {rows.map((row) => (
                                    <PaymentLine key={row.id} row={row} />
                                ))}
                            </TableBody>
                        </Table>
                        <Pagination page={page} total={total} pageSize={pageSize} onPage={(next) => load(filters, next)} />
                    </Card>
                </SettledList>
            </div>
        </>
    );
}

function PaymentLine({ row }: { row: PaymentRow }) {
    return (
        <TableRow className="admin-payments__row">
            <Td label={PAID_HEADING} header className="admin-payments__paid">
                {row.paid_at}
                {row.number !== null && <span className={MUTED}>{row.number}</span>}
                {!row.live && <span className="admin-payments__test block text-sm font-semibold text-destructive">{TEST_PAYMENT}</span>}
            </Td>
            <Td label={BUSINESS_HEADING} className="admin-payments__business">
                {row.detail === null ? (
                    row.business
                ) : (
                    <Link href={row.detail} className="font-medium underline-offset-4 hover:underline">
                        {row.business}
                    </Link>
                )}
            </Td>
            <Td label={TO_HEADING} className="admin-payments__to">
                {row.customer !== null && <span className="block">{row.customer}</span>}
                <span className={cn('admin-payments__tax-id block', row.tax_id === null && 'font-semibold text-destructive')}>{row.tax_id ?? NO_TAX_ID}</span>
                {row.address.length > 0 && <span className={MUTED}>{row.address.join(', ')}</span>}
                {row.email !== null && <span className={MUTED}>{row.email}</span>}
            </Td>
            <Td label={PLAN_HEADING} className="admin-payments__plan">
                {row.plan}
                {row.period_from !== null && row.period_to !== null && (
                    <span className={MUTED}>
                        {row.period_from} to {row.period_to}
                    </span>
                )}
            </Td>
            <Td label={NET_HEADING} className={cn('admin-payments__net', AMOUNT)}>
                {row.net}
            </Td>
            <Td label={VAT_HEADING} className={cn('admin-payments__tax', AMOUNT)}>
                {row.tax}
            </Td>
            <Td label={TOTAL_HEADING} className={cn('admin-payments__total font-semibold', AMOUNT)}>
                {row.total} {row.currency}
                {row.charged !== null && (
                    <span className={cn('admin-payments__charged', MUTED, 'font-normal')}>
                        Card charged {row.charged}
                    </span>
                )}
            </Td>
        </TableRow>
    );
}
