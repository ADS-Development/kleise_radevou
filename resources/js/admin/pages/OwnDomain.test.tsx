import { afterEach, beforeEach, describe, expect, expectTypeOf, it, vi } from 'vitest';
import { act } from 'react';
import { ADMIN_LINES_EN } from '../lines.generated';
import { mount, press, type Mounted } from '@/components/ui/harness';
import { ToastProvider } from '@/toast/toasts';
import type { DomainStrings } from '@/types';
import OwnDomain, { type ConnectedDomain } from './OwnDomain';

/*
 * The Own domain screen in each of its states: no add-on, the form, a refusal under the field, and a
 * domain waiting, connected, stopped or unpaid, with the one DNS record and the two writes.
 */

type Shape<T> = { -readonly [K in keyof T]: T[K] extends string ? string : Shape<T[K]> };

const inertia = vi.hoisted(() => ({ props: {} as Record<string, unknown>, post: vi.fn(), remove: vi.fn() }));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    usePage: () => ({ props: inertia.props }),
    router: { post: inertia.post, delete: inertia.remove, on: () => () => undefined },
}));

const DOMAIN: ConnectedDomain = { host: 'www.oldowl.gr', domain: 'oldowl.gr', url: 'https://www.oldowl.gr', paid: true, status: 'pending', problem: 'record', checked: '2026-10-15T09:00:00Z', record: { name: 'www', target: 'connect-3fa9c1b20d7e.kleise.test' } };

const text = () => document.querySelector('.admin-domain-page')?.textContent ?? '';

describe('the Own domain screen', () => {
    let view: Mounted | null = null;

    const open = (props: Record<string, unknown>) => {
        inertia.props = {
            language: 'en',
            strings: { domain: ADMIN_LINES_EN.domain },
            tenant: { name: 'Old Owl', slug: 'oldowl', timezone: 'Europe/Athens', currency: 'EUR' },
            settings: { date_format: 'DD/MM/YYYY', time_format: 'HH:mm', week_start: 1 },
            address: 'https://oldowl.kleise.test',
            bought: true,
            open: true,
            price: { amount: 2500, currency: 'EUR' },
            billing: { sold: true, state: null, until: null },
            permissions: ['manageSettings', 'manageBilling'],
            domain: null,
            ...props,
        };
        view = mount();
        view.render(
            <ToastProvider>
                <OwnDomain />
            </ToastProvider>,
        );
    };

    beforeEach(() => {
        inertia.post.mockReset();
        inertia.remove.mockReset();
    });

    afterEach(() => view?.unmount());

    it('types every line of its file', () => {
        expectTypeOf<Shape<typeof ADMIN_LINES_EN.domain>>().toEqualTypeOf<DomainStrings>();
    });

    it('says what the add-on is where it is off, and offers no field', () => {
        open({ bought: false });
        expect(text()).toMatch(/costs \S*25\S* a month \+ VAT/);
        expect(document.querySelector('input')).toBeNull();
    });

    it('sells the add-on to an owner, and says what happens to the account', () => {
        open({ bought: false });
        expect(document.querySelector('.admin-domain__buy')?.textContent).toMatch(/25/);
        expect(text()).toContain('your account and your bookings stay as they are');
        press(document.querySelector('.admin-domain__buy'));
        expect(inertia.post.mock.calls[0]?.[0]).toBe('/admin/settings/domain/buy');
    });

    it('offers no payment to a manager, where it is not sold or where it is given free', () => {
        open({ bought: false, permissions: ['manageSettings'] });
        expect(document.querySelector('.admin-domain__buy')).toBeNull();
        expect(text()).toContain(ADMIN_LINES_EN.domain.billing.owner);
        view?.unmount();
        open({ bought: false, billing: { sold: false, state: null, until: null } });
        expect(document.querySelector('.admin-domain__buy')).toBeNull();
        expect(text()).toContain(ADMIN_LINES_EN.domain.off.next);
        view?.unmount();
        open({ bought: true });
        expect(document.querySelector('#billing')).toBeNull();
    });

    it.each(['active', 'grace', 'unpaid'] as const)('opens the card and the payments while the payment is %s', (state) => {
        open({ bought: state !== 'unpaid', billing: { sold: true, state, until: state === 'unpaid' ? null : '2026-11-15T09:00:00Z' } });
        expect(document.querySelector('.admin-domain__billing')).not.toBeNull();
        press(document.querySelector('.admin-domain__manage'));
        expect(inertia.post.mock.calls[0]?.[0]).toBe('/admin/settings/domain/payment');
    });

    it('lets an open payment be finished and an ended one be bought again', () => {
        open({ bought: false, billing: { sold: true, state: 'open', until: null } });
        expect(document.querySelector('.admin-domain__buy')?.textContent).toBe(ADMIN_LINES_EN.domain.billing.continue);
        view?.unmount();
        open({ bought: false, billing: { sold: true, state: 'ended', until: null } });
        expect(document.querySelector('.admin-domain__buy')?.textContent).toMatch(/25/);
    });

    it('offers no field where no domain can be connected yet', () => {
        open({ open: false });
        expect(text()).toContain(ADMIN_LINES_EN.domain.closed.what);
        expect(document.querySelector('input')).toBeNull();
    });

    it('sends the domain as typed', () => {
        open({});
        expect(document.querySelector('.admin-domain__price')?.textContent).toContain('25');
        const input = document.querySelector('input');
        act(() => {
            Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')?.set?.call(input, 'oldowl.gr');
            input?.dispatchEvent(new Event('input', { bubbles: true }));
        });
        press(document.querySelector('.admin-domain__connect'));
        expect(inertia.post.mock.calls[0]?.slice(0, 2)).toEqual(['/admin/settings/domain', { host: 'oldowl.gr' }]);
    });

    it('shows the one record, why it waits, and how the bare domain follows', () => {
        open({ domain: DOMAIN });
        expect([...document.querySelectorAll('.admin-domain-record dd')].map((value) => value.textContent)).toEqual(['CNAME', 'www', 'connect-3fa9c1b20d7e.kleise.test']);
        expect(text()).toContain(ADMIN_LINES_EN.domain.problems.record);
        expect(text()).toContain('https://www.oldowl.gr');
        press(document.querySelector('.admin-domain__check'));
        expect(inertia.post.mock.calls[0]?.[0]).toBe('/admin/settings/domain/check');
    });

    it('speaks of no bare domain where a name in front is connected', () => {
        open({ domain: { ...DOMAIN, host: 'book.oldowl.gr', record: { ...DOMAIN.record, name: 'book' } } });
        expect(text()).not.toContain('without the www');
    });

    it('says a connected domain is connected and links to it', () => {
        open({ domain: { ...DOMAIN, status: 'live', problem: null } });
        expect(document.querySelector('.admin-domain__status')?.textContent).toBe('Your domain is connected. Your booking page opens at www.oldowl.gr.');
        expect(document.querySelector('a[href="https://www.oldowl.gr"]')).not.toBeNull();
    });

    it('says an unpaid domain leads to the subdomain, and offers no check', () => {
        open({ bought: false, domain: { ...DOMAIN, paid: false, status: 'live', problem: null } });
        expect(document.querySelector('.admin-domain__status')?.textContent).toContain('oldowl.kleise.test');
        expect(document.querySelector('.admin-domain__check')).toBeNull();
    });

    it('asks before it disconnects', () => {
        open({ domain: DOMAIN });
        press(document.querySelector('.admin-domain__remove'));
        expect(inertia.remove).not.toHaveBeenCalled();
        press(document.querySelector('.admin-domain-prompt__confirm'));
        expect(inertia.remove.mock.calls[0]?.[0]).toBe('/admin/settings/domain');
    });
});
