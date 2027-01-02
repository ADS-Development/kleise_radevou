/*
 * The business page's share button. On a phone or a tablet it opens the device's own share sheet;
 * on a computer it copies the page's address and says so beside itself. Where neither works, in a
 * browser inside another app or a frame that may not write to the clipboard, it prints the address
 * to be copied by hand. Closing the sheet is a choice and says nothing.
 */

type Link = { title: string; url: string };

export type Sharer = {
    /** The device's share sheet, or null where the button copies instead. */
    share: ((link: Link) => Promise<void>) | null;
    copy: (text: string) => Promise<void>;
};

export function startSharing(page: Document, sharer: Sharer): void {
    const button = page.querySelector<HTMLButtonElement>('.hosted-share');
    const said = page.querySelector<HTMLElement>('.hosted-share-said');

    if (button === null || said === null) {
        return;
    }

    const url = page.querySelector<HTMLLinkElement>('link[rel="canonical"]')?.href ?? page.location.href;
    const { title = '', copied = '', byHand = '' } = button.dataset;

    const hand = async (): Promise<string> => {
        if (sharer.share !== null) {
            try {
                await sharer.share({ title, url });

                return '';
            } catch (refusal) {
                if (refusal instanceof Error && refusal.name === 'AbortError') {
                    return '';
                }
            }
        }

        try {
            await sharer.copy(url);

            return copied;
        } catch {
            return `${byHand} ${url}`;
        }
    };

    button.addEventListener('click', () => {
        said.textContent = '';
        void hand().then((sentence) => {
            said.textContent = sentence;
        });
    });
    button.hidden = false;
}
