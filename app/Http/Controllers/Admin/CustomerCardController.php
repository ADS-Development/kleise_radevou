<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Dto\CustomerFilter;
use App\Application\Dto\CustomerProfile;
use App\Application\Dto\CustomerRecord;
use App\Http\AdminSession;
use App\Http\BookingPayload;
use App\Http\CustomerPayload;
use App\Http\Requests\CustomerContactRequest;
use App\Http\Requests\StaffRequest;
use App\Http\Requests\TolerantQuery;
use App\Infrastructure\Db\CustomerCards;
use App\Infrastructure\Db\CustomerProfiles;
use App\Infrastructure\Db\CustomerRecords;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The customers the business writes down itself, under manageBookings as both customer pages are
 * and outside the subscription gate, as a customer's profile is.
 *
 * POST /admin/customers adds one and lands on their page. PUT /admin/customers/{customer}/contact
 * writes a customer's name, address and phone and lands back on the page. Neither refuses a phone
 * or an address another customer has: two people may share both, and the screen has already shown
 * who has it and asked.
 *
 * GET /admin/api/customers is what the screens ask while the business types: with search, the
 * customers a name, an address or a part of a phone could mean; with phone or email, the customers
 * who already have either, less the one except names. At most MOST of them, each only what tells
 * one from another, never cached.
 */
final readonly class CustomerCardController
{
    public const string ADDED = 'admin/customers.flashes.added';

    public const string SAVED = 'admin/customers.flashes.contact_saved';

    /** The most customers offered at once: more is a list to read, and the search narrows it. */
    public const int MOST = 6;

    /** The fewest characters a search is asked from. */
    private const int SEARCHED_FROM = 2;

    public function __construct(
        private CurrentTenant $current,
        private CustomerRecords $customers,
        private CustomerCards $cards,
        private CustomerProfiles $profiles,
    ) {}

    public function store(CustomerContactRequest $request): RedirectResponse
    {
        $id = $this->cards->add($this->current->get(), $request->name(), $request->email(), $request->phone());
        $request->session()->flash('flash', ['kind' => 'success', 'message' => StaffRequest::line(self::ADDED)]);

        return redirect()->to(AdminSession::at($request, CustomerPayload::url($id)));
    }

    public function update(CustomerContactRequest $request, string $customer): RedirectResponse
    {
        $tenant = $this->current->get();
        $was = $this->customers->named($tenant, $customer) ?? throw new NotFoundHttpException;
        $this->cards->edit($tenant, $was, $request->name(), $request->email(), $request->phone());
        $request->session()->flash('flash', ['kind' => 'success', 'message' => StaffRequest::line(self::SAVED)]);

        return redirect()->back(fallback: AdminSession::at($request, CustomerPayload::url($was->id)));
    }

    public function offered(Request $request): JsonResponse
    {
        $tenant = $this->current->get();
        $search = TolerantQuery::text($request, 'search');
        $except = TolerantQuery::text($request, 'except');

        if ($search !== null) {
            $found = mb_strlen($search) < self::SEARCHED_FROM ? [] : $this->customers->offered($tenant, new CustomerFilter($search, searchIn: BookingPayload::SEARCHED), self::MOST);
        } else {
            $found = $this->customers->alike($tenant, TolerantQuery::text($request, 'phone'), TolerantQuery::text($request, 'email'), self::MOST, $except !== null && preg_match('/^[1-9][0-9]{0,17}$/', $except) === 1 ? (int) $except : null);
        }

        $profiles = $this->profiles->of($tenant, array_map(fn (CustomerRecord $customer): int => $customer->id, $found));
        $response = new JsonResponse(['customers' => array_map(fn (CustomerRecord $customer): array => [
            'id' => $customer->id,
            'name' => $customer->names[0],
            'email' => $customer->email,
            'phone' => $customer->phones[0] ?? null,
            'last_visit' => $customer->lastVisit === null ? null : BookingPayload::instant($customer->lastVisit),
            'blocked' => ($profiles[$customer->id] ?? CustomerProfile::none())->blocked,
        ], $found)]);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
