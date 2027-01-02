import { startSharing } from './shareButton';

/*
 * The share button's entry: an entry of the admin build, linked by a business page whose owner has
 * the button on. A module, so it runs once the page above it is parsed.
 */
startSharing(document, {
    share: typeof navigator.share === 'function' && window.matchMedia('(pointer: coarse)').matches ? (link) => navigator.share(link) : null,
    copy: (text) => navigator.clipboard.writeText(text),
});
