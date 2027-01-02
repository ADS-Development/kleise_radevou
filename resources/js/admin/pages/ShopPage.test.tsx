import { act } from 'react';
import { afterEach, beforeEach, describe, expect, expectTypeOf, it, vi } from 'vitest';
import { ADMIN_LINES_EN } from '../lines.generated';
import { mount, press, type Mounted } from '@/components/ui/harness';
import { KEYED_PAGE, keyedPage } from '@/testing/keyed';
import { ToastProvider } from '@/toast/toasts';
import type { PageStrings } from '@/types';
import ShopPage, { type Design, type DesignChoice, type Parts, type Stored } from './ShopPage';

/*
 * The Page look screen: a change of layout moves the parts the owner never touched and no other;
 * the save sends the whole choice, blank texts as null and empty rows left out; a half-filled row
 * or an offer with no title holds it with the sentence.
 */

const words = keyedPage();

type Shape<T> = { -readonly [K in keyof T]: T[K] extends string ? string : Shape<T[K]> };

const inertia = vi.hoisted(() => ({ props: {} as Record<string, unknown>, put: vi.fn() }));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children }: { children: unknown }) => children,
    usePage: () => ({ props: inertia.props }),
    router: { put: inertia.put, get: vi.fn(), on: () => () => undefined },
}));

const partsOf = (on: boolean): Parts => ({ menu: on, share: true, card: true, offer: true, prices: on, buttons: true, team: true, about: true, photos: true, reviews: true, faq: true, hours: true, contact: true, form: false });

const OPENS = { classic: 'never', photo: 'never', side: 'computer', booking: 'always' } as const;

const DESIGNS: DesignChoice[] = (['classic', 'photo', 'side', 'booking'] as Design[]).map((value) => ({ value, parts: partsOf(value === 'photo' || value === 'side'), opens_on_services: OPENS[value], href: `https://luna.test/?design=${value}` }));

const STORED: Stored = {
    design: 'classic',
    parts: partsOf(false),
    tagline: null,
    offer_title: null,
    offer_text: null,
    offer_until: null,
    reviews: [],
    faq: [],
    terms: null,
    phone: null,
    public_email: null,
    website: null,
    instagram: null,
    facebook: null,
    google_reviews_url: null,
    tiktok: null,
    youtube: null,
    linkedin: null,
    maps: null,
    seo_title: null,
    seo_description: null,
    search_console: null,
    analytics: null,
};

function type(selector: string, value: string): void {
    const input = document.querySelector<HTMLInputElement | HTMLTextAreaElement>(selector);
    const setter = Object.getOwnPropertyDescriptor(Object.getPrototypeOf(input) as object, 'value')?.set;

    act(() => {
        setter?.call(input, value);
        input?.dispatchEvent(new Event('input', { bubbles: true }));
    });
}

const q = (selector: string) => document.querySelector<HTMLInputElement>(selector);

const sent = () => inertia.put.mock.calls.at(-1)?.[1] as Record<string, unknown>;

const WAS = { phone: null, public_email: null, website: null, instagram: null, facebook: null, google_reviews_url: null };

describe('the Page look screen', () => {
    let view: Mounted;

    beforeEach(() => {
        inertia.put.mockReset();
        inertia.props = {
            tenant: { name: 'Luna', slug: 'luna', timezone: 'Europe/Athens', currency: 'EUR' },
            settings: { granularity: 15, week_start: 1, date_format: 'd/m/Y', time_format: 'H:i', messages: [] },
            language: 'en',
            strings: { shell: {}, page: KEYED_PAGE },
            page: STORED,
            hosted: 'https://luna.test/',
            described: 'Book at Luna.',
            designs: DESIGNS,
            limits: { tagline: 140, offer_title: 80, offer_text: 300, reviews: 2, review: 500, reviewer: 60, questions: 12, question: 150, answer: 1000, terms: 20000, seo_title: 70, seo_description: 200, link: 500, maps: 2000, phone: 40 },
        };
        view = mount();
        view.render(
            <ToastProvider>
                <ShopPage />
            </ToastProvider>,
        );
    });

    afterEach(() => view.unmount());

    const save = () => press(q('.admin-shop-page__save'));

    it('types every key its file holds and nothing else', () => {
        expectTypeOf<Shape<PageStrings>>().toEqualTypeOf<Shape<(typeof ADMIN_LINES_EN)['page']>>();
    });

    it('moves the parts the owner left alone with the layout and keeps the ones they set', () => {
        press(q('#part-prices'));
        press(q('#part-team'));
        press(q('input[value="photo"]'));

        expect(q('#part-menu')?.checked).toBe(true);
        expect(q('#part-prices')?.checked).toBe(true);
        expect(q('#part-team')?.checked).toBe(false);

        press(q('input[value="classic"]'));

        expect(q('#part-menu')?.checked).toBe(false);
        expect(q('#part-team')?.checked).toBe(false);
    });

    it('says under each layout whether it opens on the services as Google asks, and saves the one that puts them first', () => {
        const fits = (design: Design) => q(`#design-${design}-google`)?.textContent;

        expect(fits('classic')).toBe(words.text('designs.google_never'));
        expect(fits('side')).toBe(words.text('designs.google_computer'));
        expect(fits('booking')).toBe(words.text('designs.google_always'));

        press(q('input[value="booking"]'));
        save();

        expect(sent()).toMatchObject({ design: 'booking', parts: partsOf(false) });
    });

    it('offers the staying card under the side layout alone', () => {
        expect(q('#part-card')).toBeNull();
        press(q('input[value="side"]'));
        press(q('#part-card'));
        save();

        expect(sent()).toMatchObject({ design: 'side', parts: { card: false, share: true, buttons: true } });
    });

    it('sends the whole choice, blank texts as null and empty rows left out', () => {
        type('#page-tagline', 'Cuts');
        press(q('.admin-section--reviews .admin-rows__add'));
        press(q('.admin-section--faq .admin-rows__add'));
        type('#faq-0-question', 'Parking?');
        type('#faq-0-answer', 'Yes');
        save();

        expect(sent()).toEqual({ ...STORED, tagline: 'Cuts', faq: [{ question: 'Parking?', answer: 'Yes' }], was: WAS });
    });

    it('holds the save for half a review and for an offer with no title, saying why', () => {
        press(q('.admin-section--reviews .admin-rows__add'));
        type('#review-0-text', 'Great');

        expect(q('.admin-shop-page__save')?.disabled).toBe(true);
        expect(q('#review-0-text-error')?.textContent).toBe(words.text('validation.review'));

        press(q('.admin-rows__remove'));
        type('#page-offer-text', 'All week');

        expect(q('#page-offer-title-error')?.textContent).toBe(words.text('validation.offer_title'));
        expect(q('.admin-shop-page__save')?.disabled).toBe(true);
    });

    it('sends the contact details and the Google codes as typed, and a cleared one as null', () => {
        type('#page-instagram', 'instagram.com/luna');
        type('#page-analytics', 'G-ABC1234567');
        type('#page-maps', 'x');
        type('#page-maps', ' ');
        save();

        expect(sent()).toEqual({ ...STORED, instagram: 'instagram.com/luna', analytics: 'G-ABC1234567', was: WAS });
    });

    it('shows each text as the server kept it once the save lands, but one typed in again since', () => {
        type('#page-tiktok', 'tiktok.com/@luna');
        type('#page-phone', '1');
        save();
        type('#page-phone', '12');
        inertia.props = { ...inertia.props, page: { ...STORED, tiktok: 'https://tiktok.com/@luna', phone: '1' } };
        act(() => {
            const options = inertia.put.mock.calls.at(-1)?.[2] as Record<'onStart' | 'onSuccess' | 'onFinish', (value?: unknown) => void>;

            options.onStart();
            options.onSuccess({ props: {} });
            options.onFinish({});
        });

        expect(q('#page-tiktok')?.value).toBe('https://tiktok.com/@luna');
        expect(q('#page-phone')?.value).toBe('12');

        save();
        expect(sent()).toMatchObject({ phone: '12', was: { ...WAS, phone: '1' } });
    });

    it('samples the search result: the name and the page sentence until the owner writes their own', () => {
        const sample = () => q('.admin-sample')?.textContent ?? '';

        expect(sample()).toContain('Luna');
        expect(sample()).toContain('Book at Luna.');

        type('#page-tagline', 'Cuts and colour');
        expect(sample()).toContain('Cuts and colour');

        type('#page-seo_title', 'Hair in Athens');
        type('#page-seo_description', 'a'.repeat(160));
        expect(sample()).toContain('Hair in Athens');
        expect(sample()).toContain(`${'a'.repeat(155)}...`);
        expect(sample()).not.toContain('Cuts and colour');
    });

    it('offers no more rows than the page takes', () => {
        press(q('.admin-section--reviews .admin-rows__add'));
        press(q('.admin-section--reviews .admin-rows__add'));

        expect(q('.admin-section--reviews .admin-rows__add')).toBeNull();
    });
});
