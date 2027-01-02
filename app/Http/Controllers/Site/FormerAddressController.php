<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Site\SiteLanguage;
use App\Tenancy\TenantUrls;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A Greek page's address from when it lived under /el, sent for good to the page at the root, its
 * query kept. Built on the central host's own address, so no path leads to another host.
 */
final readonly class FormerAddressController
{
    public function __construct(private TenantUrls $urls) {}

    public function __invoke(Request $request, string $path = ''): RedirectResponse
    {
        $query = $request->getQueryString();

        return new RedirectResponse(
            $this->urls->central(SiteLanguage::Greek->uri('/'.ltrim($path, '/'))).($query === null ? '' : '?'.$query),
            Response::HTTP_MOVED_PERMANENTLY,
        );
    }
}
