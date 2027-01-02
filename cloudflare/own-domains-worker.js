/*
 * Brings the visitors of the businesses' own domains to the platform.
 *
 * A business points its domain at its own connect-... name of the platform and Cloudflare for SaaS answers it with
 * a certificate of its own. This Worker then asks the platform's own host for the page, so the
 * server needs no certificate and no setting per domain, and names in two headers the domain and
 * the visitor's address. The server believes them only beside the secret, so nobody else can speak
 * for a domain or hide behind an address. The same names sent by a visitor are overwritten.
 *
 * Settings of the Worker: PLATFORM_HOST (kleiseradevou.gr), ORIGIN_HOST (connect.kleiseradevou.gr)
 * and the secret OWN_DOMAINS_WORKER_SECRET, the same as in the server's environment. Its route is
 * every host of the zone, with the platform's own hosts excluded; where one is not, the request
 * goes on untouched.
 */
export default {
    async fetch(request, env) {
        const url = new URL(request.url);
        const host = url.hostname.toLowerCase();

        if (host === env.PLATFORM_HOST || host.endsWith(`.${env.PLATFORM_HOST}`) || url.pathname.startsWith('/.well-known/acme-challenge/') || url.pathname.startsWith('/.well-known/pki-validation/')) {
            return fetch(request);
        }

        if (url.protocol === 'http:') {
            url.protocol = 'https:';

            return Response.redirect(url.href, 301);
        }

        if (!env.OWN_DOMAINS_WORKER_SECRET) {
            return new Response('Not available.', { status: 503, headers: { 'Retry-After': '300', 'Cache-Control': 'no-store' } });
        }

        const headers = new Headers(request.headers);
        headers.set('X-Kleise-Secret', env.OWN_DOMAINS_WORKER_SECRET);
        headers.set('X-Kleise-Host', host);
        headers.set('X-Kleise-Visitor', request.headers.get('CF-Connecting-IP') ?? '');

        url.hostname = env.ORIGIN_HOST;

        // A redirect is the visitor's to follow: the address in their bar is the one it names.
        return fetch(new Request(url.href, { method: request.method, headers, body: request.body, redirect: 'manual', ...(request.body === null ? {} : { duplex: 'half' }) }));
    },
};
