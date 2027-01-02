/**
 * A ref for an answer that appears at the foot of a page after a press: brings it to the middle of
 * the screen as it appears, clear of the save bar and the phone's tab bar, which both stand over
 * the page's foot.
 */
export function intoView(element: HTMLElement | null): void {
    element?.scrollIntoView({ block: 'center' });
}
