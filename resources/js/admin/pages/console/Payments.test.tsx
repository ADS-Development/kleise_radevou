import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { mount, type Mounted, press } from '@/components/ui/harness';
import Payments, { NO_PAYMENTS, NO_PAYMENTS_MATCH, NO_PAYMENTS_ON_PAGE, NO_TAX_ID, type PaymentFilters, type PaymentRow, TEST_PAYMENT } from './Payments';

/*
 * The payments list: the rows as the server sent them with a missing tax id, a test payment and a
 * part covered by credit said in words, the running number first, the filters as a partial reload
 * and the file's link carrying the filters the server answered.
 */

const inertia = vi.hoisted(() => ({ props: {} as Record<string, unknown>, get: vi.fn() }));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ href, className, children }: { href: string; className?: string; children?: unknown }) => (
        <a href={href} className={className}>
            {children as string}
        </a>
    ),
    usePage: () => ({ props: inertia.props }),
    router: { get: inertia.get, on: () => () => undefined },
}));

const PAID: PaymentRow = {
    id: 2,
    paid_at: 'Thursday 15 October 2026 at 00:30',
    number: 'KLEISE-0002',
    business: 'Luna Hair Studio',
    detail: '/tenants/luna',
    customer: 'Luna IKE',
    tax_id: 'EL123456789',
    address: ['Ermou 10', '105 63 Athens', 'GR'],
    email: 'owner@luna.example',
    plan: 'Team',
    period_from: '15/10/2026',
    period_to: '14/11/2026',
    net: '24.95',
    tax: '5.99',
    total: '30.94',
    charged: null,
    currency: 'EUR',
    live: true,
};

const BARE: PaymentRow = { ...PAID, id: 1, number: null, business: 'Gone Salon', detail: null, customer: null, tax_id: null, address: [], email: null, plan: null, period_from: null, period_to: null, charged: '20.00', live: false };

let view: Mounted;

function render(rows: PaymentRow[], patch: { filters?: Partial<PaymentFilters>; total?: number; page?: number } = {}): void {
    inertia.props = {
        flash: null,
        operator: 'Pat Operator',
        errors: {},
        nav: [],
        zone: 'Europe/Athens',
        filters: { search: '', from: '', to: '', ...patch.filters },
        payments: { rows, total: patch.total ?? rows.length, page: patch.page ?? 1, page_size: 25 },
    };
    view = mount();
    view.render(<Payments />);
}

function q(selector: string): Element | null {
    return view.host.querySelector(selector);
}

describe('the payments list', () => {
    beforeEach(() => inertia.get.mockReset());

    afterEach(() => view.unmount());

    it('reads a payment with all it needs for the tax document, the running number first', () => {
        render([PAID], { total: 26, page: 2 });
        const cells = [...(q('.admin-payments__row')?.children ?? [])].map((cell) => cell.textContent);

        expect(cells).toEqual([
            '[kit.table.number]26',
            'PaidThursday 15 October 2026 at 00:30KLEISE-0002',
            'BusinessLuna Hair Studio',
            'Invoice toLuna IKEEL123456789Ermou 10, 105 63 Athens, GRowner@luna.example',
            'PlanTeam15/10/2026 to 14/11/2026',
            'Net24.95',
            'VAT5.99',
            'Total30.94 EUR',
        ]);
        expect(q('.admin-payments__business a')?.getAttribute('href')).toBe('/tenants/luna');
    });

    it('says in words what a payment lacks, that it is a test, and what the card was charged', () => {
        render([BARE]);

        expect(q('.admin-payments__tax-id')?.textContent).toBe(NO_TAX_ID);
        expect(q('.admin-payments__test')?.textContent).toBe(TEST_PAYMENT);
        expect(q('.admin-payments__charged')?.textContent).toBe('Card charged 20.00');
        expect(q('.admin-payments__business a')).toBeNull();
    });

    it('links the file of the filters the server answered, whatever the page', () => {
        render([PAID], { filters: { search: 'luna & co', from: '2026-10-01' }, total: 30, page: 2 });

        expect(q('.admin-payments-download')?.getAttribute('href')).toBe('/payments/csv?search=luna+%26+co&from=2026-10-01');
    });

    it('clears the filters with a partial reload of the list', () => {
        render([PAID], { filters: { search: 'luna' } });
        press(q('.admin-payments-clear') as HTMLButtonElement);

        expect(inertia.get.mock.lastCall?.[0]).toBe('/payments');
        expect(inertia.get.mock.lastCall?.[1]).toEqual({});
        expect(inertia.get.mock.lastCall?.[2]).toMatchObject({ only: ['payments', 'filters'] });
    });

    it.each([
        ['none yet', {}, NO_PAYMENTS],
        ['none that match', { filters: { search: 'x' } }, NO_PAYMENTS_MATCH],
        ['none on this page', { total: 3, page: 9 }, NO_PAYMENTS_ON_PAGE],
    ])('says so where there are %s', (_, patch, sentence) => {
        render([], patch);

        expect(q('.admin-payments-empty')?.textContent).toContain(sentence);
    });
});
