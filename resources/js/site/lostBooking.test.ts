import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { GRACE, TRIES, watchBooking } from './lostBooking';

const asked = (): HTMLScriptElement[] => [...document.head.querySelectorAll<HTMLScriptElement>('script')];
const lost = (): HTMLElement => document.querySelector<HTMLElement>('.hosted-lost')!;

/** The newest asked-for script settles, and its moment to draw passes. */
function settle(): void {
    asked().at(-1)!.dispatchEvent(new Event('error'));
    vi.advanceTimersByTime(GRACE);
}

describe('the watch over the booking script', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        document.head.innerHTML = '';
        document.body.innerHTML = '<div class="kr-booking"><noscript>No script</noscript></div><script type="text/plain" src="http://acme.test/embed.js"></script><div class="hosted-lost" hidden><p>Lost</p><a href="">Again</a></div>';
    });

    afterEach(() => vi.useRealTimers());

    it('leaves a page whose flow was drawn alone', () => {
        watchBooking(document, window);
        document.querySelector('.kr-booking')!.innerHTML = '<div>Flow</div>';
        vi.advanceTimersByTime(GRACE);

        expect(asked()).toHaveLength(0);
        expect(lost().hidden).toBe(true);
    });

    it('asks again under another address and says nothing once the flow is drawn', () => {
        watchBooking(document, window);
        vi.advanceTimersByTime(GRACE);

        expect(asked()).toHaveLength(1);
        expect(asked()[0]!.src).toMatch(/^http:\/\/acme\.test\/embed\.js\?again=2-/);

        document.querySelector('.kr-booking')!.innerHTML = '<div>Flow</div>';
        settle();

        expect(asked()).toHaveLength(1);
        expect(lost().hidden).toBe(true);
    });

    it('shows the sentence, announced, after the last try', () => {
        watchBooking(document, window);
        vi.advanceTimersByTime(GRACE);

        for (let tried = 2; tried <= TRIES; tried += 1) {
            expect(lost().hidden).toBe(true);
            settle();
        }

        expect(asked()).toHaveLength(TRIES - 1);
        expect(lost().hidden).toBe(false);
        expect(lost().getAttribute('role')).toBe('alert');
    });

    it('does nothing on a page with no booking', () => {
        document.body.innerHTML = '';

        expect(() => watchBooking(document, window)).not.toThrow();
    });
});
