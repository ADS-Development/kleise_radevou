import type { ReactNode } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { mount, type Mounted, press } from '@/components/ui/harness';
import { ADMIN_LINES_EN } from '@/lines.generated';
import type { DomainStrings } from '@/types';
import { DomainOffer } from './DomainOffer';

/*
 * The own-domain offer: its words with the price in them in both sizes, the way to the Own domain
 * screen, the close posting once, and nothing where the server sends no price.
 */

const inertia = vi.hoisted(() => ({ post: vi.fn() }));

vi.mock('@inertiajs/react', () => ({
    Link: ({ href, className, children }: { href: string; className?: string; children: ReactNode }) => (
        <a href={href} className={className}>
            {children}
        </a>
    ),
    router: { post: inertia.post },
}));

const strings = ADMIN_LINES_EN.domain as DomainStrings;
const price = { amount: 2500, currency: 'EUR' };

let page: Mounted;

beforeEach(() => inertia.post.mockClear());
afterEach(() => page.unmount());

describe('DomainOffer', () => {
    it.each([
        ['strip', strings.offer.short],
        ['card', strings.offer.body],
    ] as const)('says the price on the %s, leads to the Own domain screen and closes by one post', (size, sentence) => {
        page = mount();
        page.render(<DomainOffer price={price} strings={strings} size={size} />);

        expect(page.host.textContent).toContain(sentence.replace(':amount', '\u{20AC}25.00'));
        expect(page.host.querySelector('a')?.getAttribute('href')).toBe('/admin/settings/domain');

        press(page.host.querySelector('.admin-domain-offer__close') as HTMLElement);

        expect(inertia.post).toHaveBeenCalledTimes(1);
        expect(inertia.post.mock.calls[0]?.[0]).toBe('/admin/settings/domain/offer/close');
    });

    it('draws nothing where no offer is made', () => {
        page = mount();
        page.render(<DomainOffer price={undefined} strings={strings} size="card" />);

        expect(page.host.textContent).toBe('');
    });
});
