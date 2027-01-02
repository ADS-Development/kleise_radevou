<?php

declare(strict_types=1);

namespace App\Tenancy;

use Illuminate\Http\Request;

/**
 * The origin in the visitor's address bar. ServeOwnDomain reads a request to a business's own
 * domain as one to its subdomain, so every route and limit knows one host, and leaves the origin
 * the visitor opened here; on every other request it is the request's own.
 */
final class VisitedOrigin
{
    private const string ATTRIBUTE = 'own_domain.origin';

    private function __construct() {}

    public static function put(Request $request, string $origin): void
    {
        $request->attributes->set(self::ATTRIBUTE, $origin);
    }

    /** The own domain's origin, or null for a request that came to a host of the platform's. */
    public static function own(Request $request): ?string
    {
        $origin = $request->attributes->get(self::ATTRIBUTE);

        return is_string($origin) ? $origin : null;
    }

    public static function of(Request $request): string
    {
        return self::own($request) ?? $request->getSchemeAndHttpHost();
    }

    /** The whole address the visitor asked for. */
    public static function uri(Request $request): string
    {
        $own = self::own($request);

        return $own === null ? $request->getUri() : $own.$request->getRequestUri();
    }
}
