import { act } from 'react';
import { afterEach, beforeEach, describe, expect, expectTypeOf, it, vi } from 'vitest';
import { mount, type Mounted } from '@/components/ui/harness';
import { ADMIN_LINES_EN } from '../lines.generated';
import { KEYED_BUSINESS, keyedBusiness } from '@/testing/keyed';
import { ToastProvider } from '@/toast/toasts';
import type { BusinessStrings } from '@/types';
import BusinessDetails, { type BusinessDetailsPage } from './BusinessDetails';

/*
 * The Business details screen: the fields as the server kept them, the line about the registry,
 * and the two saves, each sending its own half alone; a refused number under its field, and the
 * fields read again after a save that kept less than was typed.
 */

const words = keyedBusiness();

type Shape<T> = { -readonly [K in keyof T]: T[K] extends string ? string : Shape<T[K]> };

type Visit = { onStart?: () => void; onSuccess?: () => void; onFinish?: () => void };

const inertia = vi.hoisted(() => ({ props: {} as Record<string, unknown>, put: vi.fn(), listeners: new Map<string, (event: Event) => void>() }));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children }: { children: unknown }) => children,
    usePage: () => ({ props: inertia.props }),
    router: {
        put: inertia.put,
        get: vi.fn(),
        on: (name: string, listener: (event: Event) => void) => {
            inertia.listeners.set(name, listener);

            return () => inertia.listeners.delete(name);
        },
    },
}));

const EMPTY: BusinessDetailsPage['details'] = { tax_id: null, legal_name: null, tax_office: null, activity: null, address_line: null, postal_code: null, city: null, invoice_email: null };

let view: Mounted;

function show(patch: Partial<BusinessDetailsPage> = {}): void {
    inertia.props = {
        tenant: { name: 'Luna', slug: 'luna', timezone: 'Europe/Athens', currency: 'EUR' },
        language: 'en',
        strings: { shell: {}, business: KEYED_BUSINESS },
        details: EMPTY,
        state: null,
        news: false,
        limits: { tax_id: 30, text: 200 },
        ...patch,
    };
    view.render(
        <ToastProvider>
            <BusinessDetails />
        </ToastProvider>,
    );
}

const field = (name: string) => view.host.querySelector<HTMLInputElement>(`#business-${name}`);

function type(name: string, value: string): void {
    const input = field(name);
    act(() => {
        Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')?.set?.call(input, value);
        input?.dispatchEvent(new Event('input', { bubbles: true }));
    });
}

function submit(at: number): void {
    act(() => view.host.querySelectorAll('form')[at]?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })));
}

function last(): [string, Record<string, unknown>, Visit] {
    return inertia.put.mock.lastCall as [string, Record<string, unknown>, Visit];
}

beforeEach(() => {
    inertia.put.mockReset();
    view = mount();
});

afterEach(() => view.unmount());

describe('the Business details screen', () => {
    it('types every key its file holds and nothing else', () => {
        expectTypeOf<Shape<BusinessStrings>>().toEqualTypeOf<Shape<(typeof ADMIN_LINES_EN)['business']>>();
    });

    it('reads the details as kept, and says where the registry stands only where there is something to say', () => {
        show({ details: { ...EMPTY, tax_id: '094014201', city: 'Athens' } });
        expect(field('tax_id')?.value).toBe('094014201');
        expect(field('city')?.value).toBe('Athens');
        expect(field('legal_name')?.value).toBe('');
        expect(view.host.querySelector('.admin-business__state')).toBeNull();

        for (const state of ['waiting', 'found', 'not_found', 'inactive'] as const) {
            show({ state });
            expect(view.host.querySelector('.admin-business__state')?.textContent).toContain(words.text(`state.${state}`));
        }
    });

    it('sends every detail on its own save and the news on theirs', () => {
        show({ details: { ...EMPTY, tax_id: '094014201' } });
        type('city', 'Patra');
        submit(0);
        expect(last().slice(0, 2)).toEqual(['/admin/settings/business', { tax_id: '094014201', legal_name: '', tax_office: '', activity: '', address_line: '', postal_code: '', city: 'Patra', invoice_email: '' }]);
        act(() => {
            last()[2].onSuccess?.();
            last()[2].onFinish?.();
        });

        act(() => field('news')?.click());
        submit(1);
        expect(last().slice(0, 2)).toEqual(['/admin/settings/business/news', { news: true }]);
    });

    it('puts a refused number under its field', () => {
        show();
        type('tax_id', '1');
        submit(0);
        act(() => {
            last()[2].onStart?.();
            inertia.listeners.get('invalid')?.(new CustomEvent('invalid', { cancelable: true, detail: { response: { status: 400, data: { code: 'invalid_request', data: { status: 400, detail: 'refused-number', field: 'tax_id' } } } } }));
            last()[2].onFinish?.();
        });

        expect(field('tax_id')?.getAttribute('aria-invalid')).toBe('true');
        expect(view.host.querySelector('#business-tax_id-error')?.textContent).toBe('refused-number');
        expect(field('tax_id')?.value).toBe('1');
    });

    it('reads the fields again once the server kept something else, and keeps what is typed when only the news were saved', () => {
        const details = { ...EMPTY, tax_id: '094014201', legal_name: 'Former' };
        show({ details });
        type('city', 'Typed');
        show({ details: { ...details }, news: true });
        expect(field('city')?.value).toBe('Typed');

        show({ details: { ...details, legal_name: null } });
        expect(field('legal_name')?.value).toBe('');
        expect(field('city')?.value).toBe('');
    });
});
