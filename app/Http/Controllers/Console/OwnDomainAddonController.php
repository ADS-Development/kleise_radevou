<?php

declare(strict_types=1);

namespace App\Http\Controllers\Console;

use App\Http\ConsoleSession;
use App\Platform\OwnDomainAddon;
use App\Platform\TenantLookup;
use App\Tenancy\TenantUrls;
use Illuminate\Http\Request;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The console's switch of the own-domain add-on, POST /tenants/{slug}/own-domain under operator,
 * the body on, true or false. It answers the redirect back to the tenant's detail with its flash,
 * and a slug naming no tenant the console's 404. What it writes is App\Platform\OwnDomainAddon's.
 */
final readonly class OwnDomainAddonController
{
    public const string ON = 'The business has the own-domain add-on free of charge. It can connect its domain from Settings.';

    public const string OFF = 'The own-domain add-on is no longer given free of charge. Unless the business pays for it, a connected domain now leads to the subdomain.';

    public function __construct(
        private OwnDomainAddon $addon,
        private TenantLookup $tenants,
        private ConsoleSession $session,
        private TenantUrls $urls,
        private NotFoundController $notFound,
    ) {}

    public function __invoke(Request $request, string $slug): Response
    {
        $tenant = $this->tenants->bySlug($slug);

        if ($tenant === null) {
            return ($this->notFound)($request);
        }

        $operator = $this->session->operator($request) ?? throw new LogicException('A console write ran without an operator; its route declares no operator.');
        $on = $request->boolean('on');
        $this->addon->change($tenant, $operator, $on);
        $request->session()->flash('flash', ['kind' => 'success', 'message' => $on ? self::ON : self::OFF]);

        return redirect()->to($this->urls->console('/tenants/'.$tenant->slug));
    }
}
