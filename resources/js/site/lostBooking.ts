/*
 * Where the booking bundle never arrives, or arrives cut short on a weak connection, the page
 * would show nothing where the booking goes. A bundle that ran has replaced the mount's noscript
 * child, so a mount still holding it a moment after the script settled has no flow: the script is
 * asked for again under another address, past a broken copy a cache may hold, and after the last
 * try the page's own sentence stands with a link that loads the page again.
 */

/** How many times the script is asked for in all, the page's own included. */
export const TRIES = 3;

/** How long a script that has arrived is given to draw, in milliseconds. */
export const GRACE = 1000;

export function watchBooking(document: Document, window: Window): void {
    const mount = document.querySelector('.kr-booking');
    const script = document.querySelector<HTMLScriptElement>('.kr-booking ~ script[src]');
    const lost = document.querySelector<HTMLElement>('.hosted-lost');

    if (mount === null || script === null || lost === null) {
        return;
    }

    let tries = 1;

    const look = (): void => {
        if (mount.querySelector('noscript') === null) {
            return;
        }

        if (tries === TRIES) {
            lost.setAttribute('role', 'alert');
            lost.hidden = false;

            return;
        }

        tries += 1;
        const next = document.createElement('script');
        next.src = `${script.src}?again=${tries}-${Date.now()}`;
        next.addEventListener('load', settled);
        next.addEventListener('error', settled);
        document.head.append(next);
    };

    const settled = (): void => {
        window.setTimeout(look, GRACE);
    };

    lost.querySelector('a')?.addEventListener('click', (event) => {
        event.preventDefault();
        window.location.reload();
    });

    // The page's own script is async, so the window's load waits for it, come or failed.
    if (document.readyState === 'complete') {
        settled();
    } else {
        window.addEventListener('load', settled, { once: true });
    }
}
