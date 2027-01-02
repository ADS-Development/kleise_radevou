import { act } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { type Mounted, mount, press } from '@/components/ui/harness';
import { ToastProvider } from '@/toast/toasts';
import { CustomerContactCard } from './CustomerContactCard';
import { CustomerMerge } from './CustomerMerge';
import type { Customer } from './model';
import { NewCustomer } from './NewCustomer';
import { REST_MS } from './offered';
import { CustomersProvider } from './words';
import { keyedCustomers } from '@/testing/keyed';

/*
 * The fields a customer is written down with: New customer's dialog posts what was typed once there
 * is a name, and the page's Contact card puts it, each naming who else has the phone or the email
 * with a link to their page and refusing nothing. Every word is keyed.
 */

const inertia = vi.hoisted(() => ({ post: vi.fn(), put: vi.fn() }));

vi.mock('@inertiajs/react', () => ({ router: { post: inertia.post, put: inertia.put, on: () => () => undefined } }));

const MARIOS: Customer = {
    id: 12,
    name: 'Marios Pappas',
    names: ['Marios Pappas'],
    email: null,
    phones: ['690 000 4821'],
    first_visit: null,
    last_visit: null,
    bookings: 0,
    upcoming: 0,
    completed: 0,
    no_shows: 0,
    cancelled: 0,
    url: '/admin/customers/12',
    tags: [],
    blocked: false,
};

let mounted: Mounted;
let fetched: ReturnType<typeof vi.fn>;

beforeEach(() => {
    mounted = mount();
    fetched = vi.fn(async () => new Response(JSON.stringify({ customers: [{ id: 11, name: 'Eleni Pappa', email: null, phone: '690 000 4821', last_visit: null }] }), { status: 200 }));
    vi.stubGlobal('fetch', fetched);
    inertia.post.mockReset();
    inertia.put.mockReset();
});

afterEach(() => {
    mounted.unmount();
    vi.unstubAllGlobals();
});

function type(selector: string, value: string): void {
    const input = document.querySelector<HTMLInputElement>(selector);

    act(() => {
        Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')?.set?.call(input, value);
        input?.dispatchEvent(new Event('input', { bubbles: true }));
    });
}

async function rested(): Promise<void> {
    await act(async () => {
        await new Promise((resolve) => setTimeout(resolve, REST_MS + 20));
    });
}

describe('New customer', () => {
    it('adds one with a name alone, held until there is one', () => {
        mounted.render(
            <ToastProvider>
                <CustomersProvider words={keyedCustomers()}>
                    <NewCustomer />
                </CustomersProvider>
            </ToastProvider>,
        );
        press(document.querySelector('.admin-customers-new'));
        const add = () => document.querySelector<HTMLButtonElement>('.admin-new-customer__add');

        expect(add()?.disabled).toBe(true);
        type('#new-customer-name', 'Marios Pappas');
        press(add());
        expect(inertia.post.mock.calls[0]?.slice(0, 2)).toEqual(['/admin/customers', { customer_name: 'Marios Pappas', customer_email: '', customer_phone: '' }]);
    });

    it('names who has the phone already, a link to them, and still adds', async () => {
        mounted.render(
            <ToastProvider>
                <CustomersProvider words={keyedCustomers()}>
                    <NewCustomer />
                </CustomersProvider>
            </ToastProvider>,
        );
        press(document.querySelector('.admin-customers-new'));
        type('#new-customer-name', 'Marios Pappas');
        type('#new-customer-phone', '6900004821');
        await rested();

        expect(fetched).toHaveBeenCalledTimes(1);
        expect(document.querySelector<HTMLAnchorElement>('.admin-customer-alike a')?.getAttribute('href')).toBe('/admin/customers/11');
        expect(document.querySelector<HTMLButtonElement>('.admin-new-customer__add')?.disabled).toBe(false);
    });
});

describe('joining another card', () => {
    const opened = async () => {
        mounted.render(
            <ToastProvider>
                <CustomersProvider words={keyedCustomers()}>
                    <CustomerMerge customer={MARIOS} />
                </CustomersProvider>
            </ToastProvider>,
        );
        press(document.querySelector('.admin-customer-merge__open'));
        await rested();
    };
    const confirm = () => document.querySelector<HTMLButtonElement>('.admin-customer-merge__confirm');

    it('offers who shares the phone first, asks whose details stay, and posts the choice', async () => {
        await opened();
        expect(String(fetched.mock.calls[0]?.[0])).toContain('except=12');
        expect(confirm()?.disabled).toBe(true);

        press(document.querySelector('.admin-wizard-hit'));
        expect(document.querySelector('.admin-customer-merge__blocked')).toBeNull();
        const choices = [...document.querySelectorAll<HTMLInputElement>('input[name="customer-merge-details"]')];
        expect(choices.map((choice) => choice.checked)).toEqual([true, false]);
        act(() => choices[1]?.click());
        press(confirm());

        expect(inertia.post.mock.calls[0]?.slice(0, 2)).toEqual(['/admin/customers/12/merge', { other: 11, details: 'other' }]);
    });

    it('says before the join that the other is blocked', async () => {
        fetched.mockImplementation(async () => new Response(JSON.stringify({ customers: [{ id: 11, name: 'Eleni Pappa', email: null, phone: null, last_visit: null, blocked: true }] }), { status: 200 }));
        await opened();
        press(document.querySelector('.admin-wizard-hit'));
        expect(document.querySelector('.admin-customer-merge__blocked')?.textContent).toContain(keyedCustomers().text('merge.blocked'));
    });

    it('never offers the customer themselves, and says when a search finds nobody else or does not run', async () => {
        const words = keyedCustomers();
        fetched.mockImplementation(async () => new Response(JSON.stringify({ customers: [{ id: 12, name: 'Marios Pappas', email: null, phone: '690 000 4821', last_visit: null }] }), { status: 200 }));
        await opened();
        expect(document.querySelector('.admin-wizard-hit')).toBeNull();

        type('#customer-merge-search', 'Marios');
        await rested();
        expect(document.querySelector('.admin-wizard-hit')).toBeNull();
        expect(document.querySelector('.admin-customer-merge')?.textContent).toContain(words.text('merge.none'));

        fetched.mockImplementation(async () => new Response('', { status: 500 }));
        type('#customer-merge-search', 'Eleni');
        await rested();
        expect(document.querySelector('.admin-customer-merge')?.textContent).toContain(words.text('merge.search_error'));
    });
});

describe('what is wrong with a field', () => {
    it('says a phone is short once the field is left, and refuses nothing', () => {
        mounted.render(
            <ToastProvider>
                <CustomerContactCard customer={MARIOS} />
            </ToastProvider>,
        );
        const phone = document.querySelector<HTMLInputElement>('#customer-contact-phone');
        const line = () => phone?.closest('.admin-field')?.querySelector('.admin-field__help')?.textContent ?? null;

        expect(line()).toBeNull();
        act(() => phone?.focus());
        type('#customer-contact-phone', '123');
        expect(line()).toBeNull();
        act(() => phone?.blur());
        expect(line()).not.toBeNull();
        expect(document.querySelector<HTMLButtonElement>('.admin-customer-contact__save')?.disabled).toBe(false);
    });
});

describe('the Contact card', () => {
    it('puts an email learned later, and asks who shares the phone but them', async () => {
        mounted.render(
            <ToastProvider>
                <CustomerContactCard customer={MARIOS} />
            </ToastProvider>,
        );
        await rested();
        expect(String(fetched.mock.calls[0]?.[0])).toContain('except=12');

        type('#customer-contact-email', 'marios@example.com');
        press(document.querySelector('.admin-customer-contact__save'));
        expect(inertia.put.mock.calls[0]?.slice(0, 2)).toEqual(['/admin/customers/12/contact', { customer_name: 'Marios Pappas', customer_email: 'marios@example.com', customer_phone: '690 000 4821' }]);
    });
});
