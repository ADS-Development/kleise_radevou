import { act } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { mount, press, type Mounted } from '@/components/ui/harness';
import { ToastProvider } from '@/toast/toasts';
import Businesses, { dotted, missingSentence, NONE_TO_REVIEW, REGISTRY_OFF } from './Businesses';
import { REASON_WORDS } from './vocabulary';

/*
 * The console's Businesses screen: the businesses worth a look with every reason in words, the
 * list of activities with its form, the news' readers, and its writes, one at a time.
 */

type Visit = { onStart?: () => void; onError?: (errors: Record<string, string>) => void; onSuccess?: () => void; onFinish?: () => void };

const inertia = vi.hoisted(() => ({ props: {} as Record<string, unknown>, post: vi.fn(), get: vi.fn() }));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ href, children }: { href: string; children: string }) => <a href={href}>{children}</a>,
    usePage: () => ({ props: inertia.props }),
    router: { post: inertia.post, get: inertia.get, on: () => () => undefined },
}));

const BUTCHER = { slug: 'butcher', name: 'Meat', tax_id: '094014201', legal_name: 'ΚΡΕΑΣ ΙΚΕ', activity: 'ΚΡΕΟΠΩΛΕΙΟ', reasons: ['activity', 'shared'] };

let view: Mounted;

function show(patch: Record<string, unknown> = {}): void {
    inertia.props = {
        flash: null,
        operator: 'Pat Operator',
        errors: {},
        nav: [],
        zone: 'Europe/Athens',
        registry_on: true,
        businesses: { rows: [BUTCHER], total: 26, page: 2, page_size: 25 },
        missing: 0,
        activities: [{ id: 4, code: '9621', label: 'Hairdressers' }],
        subscribers: 0,
        ...patch,
    };
    view.render(
        <ToastProvider>
            <Businesses />
        </ToastProvider>,
    );
}

const q = (selector: string) => view.host.querySelector(selector);

function last(): [string, Record<string, unknown>, Visit] {
    return inertia.post.mock.lastCall as [string, Record<string, unknown>, Visit];
}

beforeEach(() => {
    inertia.post.mockReset();
    view = mount();
});

afterEach(() => view.unmount());

describe('the Businesses screen', () => {
    it('numbers the businesses on from the page before and words every reason', () => {
        show();
        const row = q('.admin-businesses__row');

        expect(row?.querySelector('td, th')?.textContent).toContain('26');
        expect(row?.querySelector('a')?.getAttribute('href')).toBe('/tenants/butcher');
        expect(row?.querySelector('.admin-businesses__reasons')?.textContent).toContain(`${REASON_WORDS.activity} ${REASON_WORDS.shared}`);
        expect(q('.admin-activities__row')?.textContent).toContain('96.21');
        expect(q('.admin-businesses__registry-off')).toBeNull();
    });

    it('says when there is nothing to look at, when the registry is off and how many gave no number', () => {
        show({ businesses: { rows: [], total: 0, page: 1, page_size: 25 }, registry_on: false, missing: 3 });

        expect(q('.admin-businesses-empty')?.textContent).toContain(NONE_TO_REVIEW);
        expect(q('.admin-businesses__registry-off')?.textContent).toContain(REGISTRY_OFF);
        expect(q('.admin-businesses__missing')?.textContent).toBe(missingSentence(3));
        expect(missingSentence(1)).toContain('1 open business has');
    });

    it('lets a business be, one write at a time', () => {
        show();
        press(q('.admin-businesses__let-be'));
        expect(last().slice(0, 2)).toEqual(['/businesses/butcher/review', {}]);

        act(() => last()[2].onStart?.());
        press(q('.admin-activities__remove'));
        expect(inertia.post).toHaveBeenCalledTimes(1);

        act(() => {
            last()[2].onSuccess?.();
            last()[2].onFinish?.();
        });
        press(q('.admin-activities__remove'));
        expect(last()[0]).toBe('/businesses/activities/4/remove');
    });

    it('puts a refused code under its field and keeps what was typed', () => {
        show();
        const code = q('#activity-code') as HTMLInputElement;
        act(() => {
            Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')?.set?.call(code, 'x');
            code.dispatchEvent(new Event('input', { bubbles: true }));
        });
        act(() => q('form')?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })));
        expect(last().slice(0, 2)).toEqual(['/businesses/activities', { code: 'x', label: '' }]);
        act(() => {
            last()[2].onStart?.();
            last()[2].onError?.({ code: 'refused-code' });
            last()[2].onFinish?.();
        });

        expect(q('#activity-code-error')?.textContent).toBe('refused-code');
        expect(code.value).toBe('x');
    });

    it('offers the readers\' file only where there are any', () => {
        show();
        expect(q('.admin-news-readers a')).toBeNull();
        show({ subscribers: 1 });
        expect(q('.admin-news-readers a')?.getAttribute('href')).toBe('/businesses/news.csv');
        expect(q('.admin-news-readers__count')?.textContent).toContain('1 owner has');
    });

    it('dots a code as it is printed', () => {
        expect([dotted('9621'), dotted('855'), dotted('96211000')]).toEqual(['96.21', '85.5', '96.21.10.00']);
    });
});
