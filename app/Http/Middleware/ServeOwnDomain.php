<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\BookingPage;
use App\OwnDomain\DomainProof;
use App\OwnDomain\OwnDomains;
use App\Tenancy\Slug;
use App\Tenancy\TenantPages;
use App\Tenancy\TenantUrls;
use App\Tenancy\VisitedOrigin;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as TextResponse;
use Illuminate\Routing\UrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A business's own domain. A request to one is read as a request to the business's subdomain, so
 * routing, resolution, the limits and the language know one host per business, while the origin the
 * visitor opened is kept aside (VisitedOrigin) for what the page writes back; a redirect to a page
 * of the subdomain is sent to the same page of the domain, so the address never changes under a
 * customer.
 *
 * The domain carries the customer's pages and the booking API alone. The admin and the signed links
 * of the emails live on the subdomain: a GET for one is sent there and any other verb is a 404. So
 * is a domain that does not serve, waiting, removed or unpaid: its visitors go to the subdomain.
 *
 * The other way round, the business page, its terms and its cookies on the subdomain send the
 * visitor on to the domain while it answers, so the business has one public address. The redirect
 * is temporary and stored nowhere, since the subdomain takes over the moment the domain stops.
 *
 * The domain's visitors come through the Worker of cloudflare/own-domains-worker.js, which asks the
 * platform's own host and names the domain and the visitor's address in two headers, believed only
 * beside the secret both sides hold. Those answers are kept out of the edge's cache, which would
 * hold one business's file under every business's address.
 */
final readonly class ServeOwnDomain
{
    public const string SECRET = 'X-Kleise-Secret';

    public const string HOST = 'X-Kleise-Host';

    public const string VISITOR = 'X-Kleise-Visitor';

    private const int SECRET_MIN = 32;

    /** A domain is its business's to move elsewhere, so a browser holds it to https for a day at a time. */
    private const string HTTPS_A_DAY = 'max-age=86400';

    public function __construct(
        private OwnDomains $domains,
        private DomainProof $proof,
        private TenantUrls $urls,
        private UrlGenerator $links,
        #[Config('own_domains.worker_secret')] private ?string $secret,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $carried = $this->carriedHost($request);
        $host = $carried ?? strtolower($request->getHost());

        if ($carried === null && $this->ours($host)) {
            return $this->toTheDomain($request) ?? $next($request);
        }

        $response = $this->answer($request, $next, $host);

        if ($carried !== null) {
            $response->headers->set('CDN-Cache-Control', 'no-store');
        }

        return $response;
    }

    /**
     * @param  Closure(Request): Response  $next
     */
    private function answer(Request $request, Closure $next, string $host): Response
    {
        $domain = $this->domains->byHost($host);

        // A domain is the business's once its DNS record has named it.
        if ($domain === null || $domain->slug === null || ! $domain->proven()) {
            return $next($request);
        }

        if ('/'.ltrim($request->path(), '/') === DomainProof::PATH) {
            return new TextResponse($this->proof->word($domain->host), Response::HTTP_OK, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
        }

        $subdomain = $this->urls->origin(Slug::of($domain->slug));

        if (! $domain->serves() || ! self::visitors($request->path())) {
            return $request->isMethodSafe() ? self::away($subdomain.$request->getRequestUri()) : throw new NotFoundHttpException;
        }

        $own = $this->urls->ownDomain($domain->host->value);
        VisitedOrigin::put($request, $own);
        $internal = substr($subdomain, strpos($subdomain, '://') + 3);
        $request->headers->set('Host', $internal);
        $request->server->set('HTTP_HOST', $internal);
        $this->links->useAssetOrigin($own);

        try {
            $response = $next($request);
        } finally {
            $this->links->useAssetOrigin(null);
        }

        $response->headers->set('Strict-Transport-Security', self::HTTPS_A_DAY);
        $this->keepHere($response, $subdomain, $own);

        return $response;
    }

    /** A redirect to a customer's page of the subdomain, sent to the same page of the domain. */
    private function keepHere(Response $response, string $subdomain, string $own): void
    {
        $location = $response->headers->get('Location');

        if ($location === null || ! str_starts_with($location.'/', $subdomain.'/')) {
            return;
        }

        $rest = substr($location, strlen($subdomain));

        if (self::visitors(parse_url($rest, PHP_URL_PATH) ?: '/')) {
            $response instanceof RedirectResponse ? $response->setTargetUrl($own.$rest) : $response->headers->set('Location', $own.$rest);
        }
    }

    /** The way from the subdomain's public pages to the domain that answers for them, or null. */
    private function toTheDomain(Request $request): ?Response
    {
        $label = $this->urls->labelOf($request->getHost());

        if ($label === null || $request->getHost() === $this->urls->consoleHost() || ! $request->isMethodSafe() || ! in_array(self::bare($request->path()), ['/', BookingPage::TERMS_PATH, BookingPage::COOKIES_PATH], true)) {
            return null;
        }

        $domain = $this->domains->officialOf($label);

        return $domain === null ? null : self::away($this->urls->ownDomain($domain->host->value).$request->getRequestUri());
    }

    /**
     * The domain the Worker carries the request for, or null where the request does not prove it is
     * the Worker's. The visitor's address becomes the connection's, which the limits count.
     */
    private function carriedHost(Request $request): ?string
    {
        $host = $request->headers->get(self::HOST);
        $given = $request->headers->get(self::SECRET);

        if ($host === null || $given === null || $this->secret === null || strlen($this->secret) < self::SECRET_MIN || ! hash_equals($this->secret, $given)) {
            return null;
        }

        $visitor = $request->headers->get(self::VISITOR);

        if (is_string($visitor) && filter_var($visitor, FILTER_VALIDATE_IP) !== false) {
            $request->server->set('REMOTE_ADDR', $visitor);
            $request->headers->remove('X-Forwarded-For');
        }

        $request->headers->remove(self::SECRET);

        return strtolower($host);
    }

    /** Whether a host is the platform's: the central host and everything directly under it. */
    private function ours(string $host): bool
    {
        return $host === $this->urls->centralHost() || $this->urls->labelOf($host) !== null;
    }

    /** Whether a path is a customer's: not the admin's, an email's signed link's or the probe's. */
    private static function visitors(string $path): bool
    {
        return preg_match('#^/(admin|decide|probe)(/|$)|^/pay/[^/]+/link$#', self::bare($path)) !== 1;
    }

    /** A path without its language's prefix. */
    private static function bare(string $path): string
    {
        $prefix = TenantPages::prefixOf($path);
        $path = '/'.trim($path, '/');

        return $prefix === null ? $path : (substr($path, strlen('/'.$prefix->value)) ?: '/');
    }

    private static function away(string $address): Response
    {
        return new RedirectResponse($address, Response::HTTP_FOUND, ['Cache-Control' => 'no-store']);
    }
}
