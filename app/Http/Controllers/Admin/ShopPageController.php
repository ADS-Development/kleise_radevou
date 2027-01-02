<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\AdminLines;
use App\Http\AdminSession;
use App\Http\AdminStrings;
use App\Http\BookingPage;
use App\Http\BusinessPage;
use App\Http\OwnDomainOffer;
use App\Http\Requests\SettingsRequest;
use App\Http\Requests\ShopPageRequest;
use App\Infrastructure\Db\SettingsReader;
use App\Infrastructure\Db\ShopPageRecords;
use App\Site\SiteLanguage;
use App\Tenancy\CurrentTenant;
use App\Tenancy\PageDesign;
use App\Tenancy\ShopPage;
use App\Tenancy\Slug;
use App\Tenancy\TenantUrls;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Page look screen, GET and PUT /admin/settings/page: the business page's layout, the parts it
 * shows, the texts only it carries, and the contact details, links and Google codes. The address,
 * the logo and the photos stay in Settings, whose Booking page section leads here; the contact
 * details are the profile's own columns, so either screen shows what the other saved.
 *
 * The screen is given each layout's starting parts, so a change of layout moves the ones the owner
 * has not touched, and a link per layout to the page under it, which saves nothing. Where the
 * own-domain add-on is offered to the viewer, its price comes as `domain_offer`.
 */
final readonly class ShopPageController
{
    /** The section of lang/{locale}/admin the page reads its words from. */
    public const string SECTION = 'page';

    public const string SAVED = 'admin/page.flashes.saved';

    public function __construct(
        private CurrentTenant $current,
        private ShopPageRecords $pages,
        private TenantUrls $urls,
        private SettingsReader $settings,
        private BusinessPage $business,
        private OwnDomainOffer $offer,
        private AdminSession $session,
    ) {}

    public function show(Request $request): Response
    {
        AdminStrings::need($request, self::SECTION);
        $tenant = $this->current->get();
        $page = $this->pages->read($tenant);
        $slug = Slug::of($tenant->slug);
        $profile = $this->settings->read($tenant)->profile;

        $offer = $this->offer->to($tenant, $this->session->principal($request));

        if ($offer !== null) {
            AdminStrings::need($request, OwnDomainController::SECTION);
        }

        return Inertia::render('ShopPage', [
            ...($offer === null ? [] : ['domain_offer' => $offer]),
            'page' => ['design' => $page->design->value, ...$page->stored(), ...array_intersect_key($profile->toArray(), array_flip(ShopPageRequest::CONTACT))],
            'described' => $this->business->description($tenant, ShopPage::of($page->design, []), $profile, SiteLanguage::from(app()->getLocale())),
            'hosted' => $this->urls->hostedPage($slug),
            'designs' => array_map(fn (PageDesign $design): array => [
                'value' => $design->value,
                'parts' => ShopPage::startingParts($design),
                'opens_on_services' => $design->opensOnServices(),
                'href' => $this->urls->bookingLink($slug, [BookingPage::DESIGN => $design->value]),
            ], PageDesign::cases()),
            'limits' => [
                'tagline' => ShopPage::TAGLINE_MAX, 'offer_title' => ShopPage::OFFER_TITLE_MAX, 'offer_text' => ShopPage::OFFER_TEXT_MAX,
                'reviews' => ShopPage::REVIEWS, 'review' => ShopPage::REVIEW_MAX, 'reviewer' => ShopPage::REVIEWER_MAX,
                'questions' => ShopPage::QUESTIONS, 'question' => ShopPage::QUESTION_MAX, 'answer' => ShopPage::ANSWER_MAX, 'terms' => ShopPage::TERMS_MAX,
                'seo_title' => ShopPage::DETAILS['seo_title'], 'seo_description' => ShopPage::DETAILS['seo_description'], 'link' => ShopPage::DETAILS['tiktok'], 'maps' => ShopPage::DETAILS['maps'], 'phone' => SettingsRequest::PHONE_MAX,
            ],
        ]);
    }

    public function update(ShopPageRequest $request): RedirectResponse
    {
        $this->pages->write($this->current->get(), $request->page(), $request->contact());
        $request->session()->flash('flash', ['kind' => 'success', 'message' => AdminLines::line(self::SAVED)]);

        return redirect()->back(fallback: AdminSession::at($request, AdminSession::PREFIX.'/settings/page'));
    }
}
