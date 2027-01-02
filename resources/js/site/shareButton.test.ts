import { beforeEach, describe, expect, it, vi } from 'vitest';
import { type Sharer, startSharing } from './shareButton';

/*
 * The share button: shown by its script, the share sheet where there is one, else the address
 * copied with a word about it, else the address itself to copy by hand.
 */

const URL_OF_PAGE = 'https://luna.test/el';

const button = () => document.querySelector<HTMLButtonElement>('.hosted-share');

const said = () => document.querySelector('.hosted-share-said')?.textContent;

async function pressed(sharer: Sharer): Promise<void> {
    startSharing(document, sharer);
    button()?.click();
    await new Promise((done) => setTimeout(done));
}

function refusal(name: string): Error {
    const error = new Error(name);
    error.name = name;

    return error;
}

describe('the share button', () => {
    beforeEach(() => {
        document.head.innerHTML = `<link rel="canonical" href="${URL_OF_PAGE}">`;
        document.body.innerHTML = `<button class="hosted-share" data-title="Luna" data-copied="Copied." data-by-hand="Copy:" hidden>Share</button><span class="hosted-share-said"></span>`;
    });

    it('opens the share sheet with the page and says nothing', async () => {
        const share = vi.fn().mockResolvedValue(undefined);
        const copy = vi.fn();
        await pressed({ share, copy });

        expect(button()?.hidden).toBe(false);
        expect(share).toHaveBeenCalledWith({ title: 'Luna', url: URL_OF_PAGE });
        expect(copy).not.toHaveBeenCalled();
        expect(said()).toBe('');
    });

    it('says and copies nothing when the sheet is closed', async () => {
        const copy = vi.fn();
        await pressed({ share: vi.fn().mockRejectedValue(refusal('AbortError')), copy });

        expect(copy).not.toHaveBeenCalled();
        expect(said()).toBe('');
    });

    it.each([
        ['there is no sheet', null],
        ['the sheet is refused', vi.fn().mockRejectedValue(refusal('NotAllowedError'))],
    ])('copies the address when %s', async (_when, share) => {
        const copy = vi.fn().mockResolvedValue(undefined);
        await pressed({ share, copy });

        expect(copy).toHaveBeenCalledWith(URL_OF_PAGE);
        expect(said()).toBe('Copied.');
    });

    it('prints the address when it cannot be copied', async () => {
        await pressed({ share: null, copy: vi.fn().mockRejectedValue(refusal('NotAllowedError')) });

        expect(said()).toBe(`Copy: ${URL_OF_PAGE}`);
    });

    it('does nothing on a page without the button', () => {
        document.body.innerHTML = '';

        expect(() => startSharing(document, { share: null, copy: vi.fn() })).not.toThrow();
    });
});
