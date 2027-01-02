<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\AdminLines;
use App\Http\AdminSession;
use App\Http\AdminStrings;
use App\Http\BookingPayload;
use App\Http\ErrorEnvelope;
use App\Http\OwnDomainOffer;
use App\Http\Requests\OwnDomainRequest;
use App\OwnDomain\DomainRefused;
use App\OwnDomain\DomainSubscriptions;
use App\OwnDomain\OwnDomain;
use App\OwnDomain\OwnDomains;
use App\OwnDomain\OwnDomainStatus;
use App\Tenancy\CurrentTenant;
use App\Tenancy\Slug;
use App\Tenancy\Tenant;
use App\Tenancy\TenantUrls;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Own domain screen, /admin/settings/domain: the domain a business bought, connected to its
 * booking page where the business pays for the add-on or the console gives it. It shows the one DNS record the
 * business adds at its registrar, where the connection stands, a check on demand and the way to
 * disconnect. What each write does is App\OwnDomain\OwnDomains's.
 */
final readonly class OwnDomainController
{
    /** The section of lang/{locale}/admin the page reads its words from. */
    public const string SECTION = 'domain';

    private const string LINES = 'admin/domain.';

    public const string PATH = AdminSession::PREFIX.'/settings/domain';

    /**
     * @param  array{amount: int, currency: string}  $price
     */
    public function __construct(
        private CurrentTenant $current,
        private OwnDomains $domains,
        private TenantUrls $urls,
        private DomainSubscriptions $subscriptions,
        #[Config('own_domains.price')] private array $price,
    ) {}

    public function show(Request $request): Response
    {
        AdminStrings::need($request, self::SECTION);
        $tenant = $this->current->get();
        $domain = $this->domains->of($tenant);

        return Inertia::render('OwnDomain', [
            'address' => $this->urls->origin(Slug::of($tenant->slug)),
            'bought' => $this->domains->bought($tenant),
            'open' => $this->domains->open(),
            'price' => $this->price,
            'billing' => $this->billing($tenant),
            'domain' => $domain === null ? null : [
                'host' => $domain->host->shown(),
                'domain' => $domain->host->shownDomain(),
                'url' => $this->urls->ownDomain($domain->host->value),
                'paid' => $domain->paid,
                'status' => $domain->status->value,
                'problem' => $domain->problem?->value,
                'checked' => $domain->checkedAt === null ? null : BookingPayload::instant($domain->checkedAt),
                'record' => ['name' => $domain->host->label(), 'target' => $this->domains->target($domain)],
            ],
        ]);
    }

    public function store(OwnDomainRequest $request): RedirectResponse|JsonResponse
    {
        try {
            $domain = $this->domains->connect($this->current->get(), $request->named());
        } catch (DomainRefused $refused) {
            return (new ErrorEnvelope('domain_'.$refused->reason, 409, AdminLines::line(self::LINES.'refusals.'.$refused->reason), ['field' => 'host']))->toResponse();
        }

        return $this->back($request, $domain->status === OwnDomainStatus::Live ? 'live' : 'added');
    }

    public function check(Request $request): RedirectResponse
    {
        $domain = $this->domains->of($this->current->get());

        // Disconnected meanwhile on another screen, or paused with the add-on: the page says which.
        if ($domain === null || ! $domain->paid) {
            return redirect()->to(AdminSession::at($request, self::PATH));
        }

        return $this->back($request, self::outcome($this->domains->check($domain, again: true)));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->domains->remove($this->current->get());

        return $this->back($request, 'removed');
    }

    /**
     * Where the business's own payment for the add-on stands: null where it never started one, and
     * whether it can buy one here.
     *
     * @return array{sold: bool, state: string|null, until: string|null}
     */
    private function billing(Tenant $tenant): array
    {
        $row = $this->subscriptions->of($tenant);
        [$state, $until] = match (true) {
            $row === null => [null, null],
            $row->running() && $row->graceEndsAt !== null && $row->entitled => ['grace', $row->graceEndsAt],
            $row->running() && $row->entitled => ['active', $row->periodEnd],
            $this->subscriptions->awaits($row) => ['open', null],
            $row->running() => ['unpaid', null],
            $row->subscriptionId !== null => ['ended', null],
            default => [null, null],
        };

        return [
            'sold' => $this->subscriptions->sold($tenant),
            'state' => $state,
            'until' => $until === null ? null : BookingPayload::instant($until),
        ];
    }

    /** The offer of the add-on closed from its banner, on whichever screen showed it. */
    public function closeOffer(Request $request, OwnDomainOffer $offer): RedirectResponse
    {
        $offer->close($this->current->get());

        return redirect()->back(fallback: AdminSession::at($request, AdminSession::PREFIX));
    }

    private static function outcome(OwnDomain $domain): string
    {
        return match ($domain->status) {
            OwnDomainStatus::Live => $domain->problem === null ? 'live' : 'failing',
            OwnDomainStatus::Pending => 'checked',
            OwnDomainStatus::Failing => 'failing',
        };
    }

    private function back(Request $request, string $flash): RedirectResponse
    {
        $request->session()->flash('flash', ['kind' => in_array($flash, ['checked', 'failing'], true) ? 'info' : 'success', 'message' => AdminLines::line(self::LINES.'flashes.'.$flash)]);

        return redirect()->to(AdminSession::at($request, self::PATH));
    }
}
