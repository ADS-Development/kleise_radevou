import { startConsent } from './consentBanner';

/*
 * The consent banner's entry: an entry of the admin build, linked by the central host's two root
 * views and by a business page with an id of its own, beside the banner they render. A module, so it
 * runs once the banner above it is parsed.
 */
startConsent({
    document,
    window,
    cookies: document,
    secure: window.location.protocol === 'https:',
    reload: () => window.location.reload(),
});
