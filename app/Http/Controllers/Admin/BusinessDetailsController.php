<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Registry\BusinessRegistry;
use App\Http\AdminLines;
use App\Http\AdminSession;
use App\Http\AdminStrings;
use App\Http\Requests\BusinessDetailsRequest;
use App\Http\Requests\NewsChoiceRequest;
use App\Jobs\CheckBusiness;
use App\Tenancy\BusinessDetails;
use App\Tenancy\BusinessRecords;
use App\Tenancy\CurrentTenant;
use App\Tenancy\MarketingConsent;
use App\Tenancy\MarketingList;
use App\Tenancy\TaxNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * The Business details screen, GET and PUT /admin/settings/business, and the owner's choice about
 * the platform's news, PUT /admin/settings/business/news: the owner's alone. It is where a
 * business from before the signup asked for a tax number adds it, and where any corrects what it
 * gave. The two are saved apart, so stopping the news never waits on a tax number.
 *
 * A save of another number queues the registry's check. The details the owner left as they were
 * are then the former number's, and go, for the registry to fill with the new one's; where it
 * cannot be asked, off or a number from abroad, they stay as typed.
 */
final readonly class BusinessDetailsController
{
    /** The section of lang/{locale}/admin the page reads its words from. */
    public const string SECTION = 'business';

    private const string PATH = AdminSession::PREFIX.'/settings/business';

    public function __construct(
        private CurrentTenant $current,
        private AdminSession $session,
        private BusinessRecords $records,
        private BusinessRegistry $registry,
        private MarketingList $marketing,
    ) {}

    public function show(Request $request): Response
    {
        AdminStrings::need($request, self::SECTION);
        $details = BusinessDetails::of($this->current->get());

        return Inertia::render('BusinessDetails', [
            'details' => [
                'tax_id' => $details?->shownTaxId(),
                'legal_name' => $details?->legalName,
                'tax_office' => $details?->taxOffice,
                'activity' => $details?->activity,
                'address_line' => $details?->addressLine,
                'postal_code' => $details?->postalCode,
                'city' => $details?->city,
                'invoice_email' => $details?->invoiceEmail,
            ],
            'state' => $this->state($details),
            'news' => $this->marketing->holds($this->owner($request)),
            'limits' => ['tax_id' => TaxNumber::TYPED_MAX, 'text' => BusinessDetailsRequest::TEXT_MAX],
        ]);
    }

    public function update(BusinessDetailsRequest $request): RedirectResponse
    {
        $tenant = $this->current->get();
        $number = $request->number();
        $details = $request->details();
        $held = BusinessDetails::of($tenant);
        $moved = $held === null || $held->taxId !== $number->number || $held->country !== $number->country;

        if ($moved && $held?->taxId !== null && $number->country === TaxNumber::GREECE && $this->registry->on()) {
            $former = ['legal_name' => $held->legalName, 'tax_office' => $held->taxOffice, 'activity' => $held->activity, 'address_line' => $held->addressLine, 'postal_code' => $held->postalCode, 'city' => $held->city];

            foreach ($former as $field => $value) {
                $details[$field] = $details[$field] === $value ? null : $details[$field];
            }
        }

        $this->records->save($tenant, $number, $details);

        if ($moved) {
            CheckBusiness::dispatch($tenant->id);
        }

        return $this->saved($request, 'saved');
    }

    public function news(NewsChoiceRequest $request): RedirectResponse
    {
        $wanted = $request->boolean('news');
        $owner = $this->owner($request);

        if ($wanted) {
            $this->marketing->join($owner, new MarketingConsent);
        } else {
            $this->marketing->leave($owner);
        }

        return $this->saved($request, $wanted ? 'news_on' : 'news_off');
    }

    /** Where the registry's check stands, as a key of business.php's state, or null for nothing to say. */
    private function state(?BusinessDetails $details): ?string
    {
        return match (true) {
            $details?->lookupState === BusinessDetails::NOT_FOUND => 'not_found',
            $details?->lookupState === BusinessDetails::FOUND => $details->active === false ? 'inactive' : 'found',
            $details?->awaitsRegistry() === true && $this->registry->on() => 'waiting',
            default => null,
        };
    }

    private function saved(Request $request, string $flash): RedirectResponse
    {
        $request->session()->flash('flash', ['kind' => 'success', 'message' => AdminLines::line('admin/business.flashes.'.$flash)]);

        return redirect()->to(AdminSession::at($request, self::PATH));
    }

    /** The signed-in owner's id. The route's permission is a user's alone, so support never arrives. */
    private function owner(Request $request): int
    {
        return $this->session->principal($request)?->ownStaffUserId() ?? throw new AccessDeniedHttpException;
    }
}
