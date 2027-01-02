<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Tenancy\TenantUrls;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The headers every answer carries for the browser's sake, each only where the answer has not set
 * its own: the type as declared and never guessed, no more than the origin to other sites in the
 * Referer, and, over HTTPS, this host asked for over HTTPS from now on. A page that someone signed
 * in acts on, the admin's, the console's, a decision link's and the platform's own site, is shown
 * in no other site's frame; the hosted booking page is, since a business may frame it in its site.
 *
 * Every answer also says, for machines, that its content is not for training models: the
 * tdm-reservation header of the W3C community group's protocol, and the noai words some crawlers
 * read in X-Robots-Tag, which search engines pass over. They state the reservation and stop
 * nobody; robots.txt names the crawlers.
 */
final readonly class SecurityHeaders
{
    /** Thirty days: long enough to matter, short enough to take back. */
    private const string HTTPS_ONLY = 'max-age=2592000';

    public function __construct(private TenantUrls $urls) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Content-Security-Policy' => "base-uri 'self'; object-src 'none'",
            'TDM-Reservation' => '1',
            'X-Robots-Tag' => 'noai, noimageai',
        ];

        if ($this->keptOutOfFrames($request)) {
            $headers['X-Frame-Options'] = 'SAMEORIGIN';
            $headers['Content-Security-Policy'] .= "; frame-ancestors 'self'";
        }

        if ($request->secure()) {
            $headers['Strict-Transport-Security'] = self::HTTPS_ONLY;
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    private function keptOutOfFrames(Request $request): bool
    {
        return in_array($request->getHost(), [$this->urls->centralHost(), $this->urls->consoleHost()], true)
            || $request->is('admin', 'admin/*', 'decide/*', '*/decide/*');
    }
}
