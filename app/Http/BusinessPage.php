<?php

declare(strict_types=1);

namespace App\Http;

use App\Application\Clock;
use App\Application\Dto\CatalogService;
use App\Application\Map\Coordinates;
use App\Infrastructure\Db\CatalogReader;
use App\Infrastructure\Db\StaffRecords;
use App\Infrastructure\Storage\TenantImages;
use App\Notifications\TenantTime;
use App\Site\SiteLanguage;
use App\Site\SiteMoney;
use App\Tenancy\MapState;
use App\Tenancy\Profile;
use App\Tenancy\Settings;
use App\Tenancy\ShopPage;
use App\Tenancy\Slug;
use App\Tenancy\Tenant;
use App\Tenancy\TenantUrls;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Request;
use IntlDateFormatter;
use InvalidArgumentException;
use RuntimeException;

/**
 * The business page's share of the hosted page: the tenant's profile around the flow, the title
 * block and the photo grid above it and the rest below, and the LocalBusiness structured data,
 * all built here from one read of the profile, the hours and the catalogue, and rendered on GET /
 * alone. The manage page renders through the same view and carries none of it.
 *
 * The hours are the staff rows' weekly windows: the implicit member's where the staff feature is
 * absent or the roster holds no other active row, an all-inactive roster falling back to them as
 * the floor reads them, so the page carries the business's own hours wherever the implicit member
 * holds any, else the union per weekday of the active members' windows, merged where they overlap
 * or touch. A week holding no window renders no hours, no open state and no hours in the
 * structured data. They are wall times spelled with no conversion, in the tenant's time format
 * for the table and in 24-hour form for the structured data, so the two read one computation, the
 * title block's open state with them.
 *
 * A field left empty renders nothing. A country alone is no address, since every row defaults to
 * one: the address renders when a street line, a city or a postal code is set. The address block
 * prints the country's name from countries.php in the request's language (Profile::displayLines),
 * a code outside the file as the code it is; the maps search and the structured data keep its
 * code.
 *
 * Every word the page says is a key of pages.php read in the request's language: the view reads
 * the headings and the links through the translator, and this class the open state, the closed
 * day, Get directions and the contact pills' labels; the hours table's weekdays are ICU's names
 * in that language, while the structured data keeps schema.org's English day identifiers, which
 * no reader meets.
 *
 * The cover and the gallery are URLs on the tenant's own origin, TenantUrls::image(), the gallery
 * in the order the row stores it; the structured data names the cover as its image.
 *
 * The team, is the online, active, non-implicit members of the same read the hours come from, in
 * the roster's order, as the booking page's staff step lists them: each with their photo on the
 * tenant's origin or their initials where none, their name and their title. The bio is the staff
 * step's alone and never reaches this page.
 *
 * The map, is drawn where its state is ready and an address stands to hang it on: the stored
 * image on the tenant's origin, a link to directions by the stored point, which the Get
 * directions link then uses too, and the point as the structured data's geo. Any other state
 * leaves the address with its search link, whatever the row last held.
 *
 * The title block's meta line is the open state, the short address and Get directions, each part
 * only where it has something to say. The open state reads the same week the hours list spells
 * against the current instant, read through the Clock port and placed on the tenant's clock:
 * open until the end of today's window that holds the instant, else opening at the start of the
 * next window today, else closed today; a week with no window states none. The hours list marks
 * the tenant's today off the same instant.
 *
 * The photo grid is the cover and the first gallery photos, three cells at most, the first
 * gallery photo taking the cover's cell where no cover is set; the count of the whole gallery
 * rides beside it where the grid shows fewer photos than the gallery holds, for the link to the
 * full gallery further down.
 *
 * ShopPage is the owner's say over all of it: the layout, which the view reads, and the parts
 * turned off, which are left out here, before anything is built, as if they were empty. The hours
 * off take the open state and the structured data's hours with them, and the contact off takes the
 * address, the map, the phone and the links out of both. The rest it brings is the line under the
 * name, the offer until its last day on the tenant's clock, the price list, the reviews, the
 * questions and the contact form; the menu links to the parts that came out holding something.
 */
final readonly class BusinessPage
{
    /**
     * The page's sentences, each a key of lang/{en,el}/pages.php read through the translator in
     * the request's language: the view reads the headings, the links and the alternative texts,
     * and this class the open state, the closed day, Get directions and the contact pills'
     * labels.
     */
    public const string BOOK_NOW = 'pages.business.book_now';

    /** The header's way to My bookings, while the bookings link is on. */
    public const string MY_BOOKINGS = 'pages.business.my_bookings';

    public const string FLOW_TITLE = 'pages.business.flow_title';

    public const string HOURS = 'pages.business.hours';

    /** The heading over the address, the map and the contact pills. */
    public const string FIND_US = 'pages.business.find_us';

    public const string ABOUT = 'pages.business.about';

    /** The full gallery's heading, the section #photos anchors. */
    public const string PHOTOS = 'pages.business.photos';

    /** The grid's way to the full gallery, read as a choice by the gallery's count. */
    public const string SEE_ALL = 'pages.business.see_all';

    /**
     * The open state, from the tenant's week and the current instant on the tenant's clock, :time
     * its time in the tenant's format.
     */
    public const string OPEN_UNTIL = 'pages.business.open_until';

    public const string OPENS_AT = 'pages.business.opens_at';

    public const string CLOSED_TODAY = 'pages.business.closed_today';

    /** The footer's line naming the platform, :name its public name, config site.name. */
    public const string BOOKING_BY = 'pages.business.booking_by';

    public const string TEAM = 'pages.business.team';

    public const string CLOSED = 'pages.business.closed';

    public const string DIRECTIONS = 'pages.business.directions';

    public const string WEBSITE = 'pages.business.website';

    public const string INSTAGRAM = 'pages.business.instagram';

    public const string FACEBOOK = 'pages.business.facebook';

    public const string TIKTOK = 'pages.business.tiktok';

    public const string YOUTUBE = 'pages.business.youtube';

    public const string LINKEDIN = 'pages.business.linkedin';

    /** The owner's own Google Maps link, a pill of its own where no address carries it. */
    public const string MAPS = 'pages.business.maps';

    public const string REVIEWS = 'pages.business.reviews';

    /** The cookie notice's title, its text with :business, and the way back to the choice. */
    public const string COOKIES = 'pages.business.cookies.title';

    public const string COOKIE_SETTINGS = 'pages.business.cookies.settings';

    /** A gallery photo's alternative text: :n its place and :count the gallery's count. */
    public const string PHOTO = 'pages.business.photo';

    /** The map image's alternative text, the image being a link to directions. */
    public const string MAP = 'pages.business.map';

    /** The share button, what it says once the link is copied, and before the link where it cannot be. */
    public const string SHARE = 'pages.business.share';

    public const string SHARE_COPIED = 'pages.business.share_copied';

    public const string SHARE_BY_HAND = 'pages.business.share_by_hand';

    /** The button on a row of the price list. */
    public const string BOOK_SERVICE = 'pages.business.book_service';

    public const string MENU = 'pages.business.menu';

    private const string MENU_PRICES = 'pages.business.menu_prices';

    private const string MENU_TEAM = 'pages.business.menu_team';

    private const string MENU_PRAISE = 'pages.business.menu_praise';

    private const string MENU_FAQ = 'pages.business.menu_faq';

    private const string MENU_CONTACT = 'pages.business.menu_contact';

    public const string CALL = 'pages.business.call';

    public const string PRICES = 'pages.business.prices';

    /** The price list's heading over the services under no category, the booking step's own. */
    private const string OTHER_SERVICES = 'booking.service.other';

    private const string MINUTES = 'booking.duration.minutes';

    private const string HOURS_ALONE = 'booking.duration.hours';

    private const string HOURS_MINUTES = 'booking.duration.hours_minutes';

    public const string OFFER_UNTIL = 'pages.business.offer_until';

    public const string PRAISE = 'pages.business.praise';

    public const string FAQ = 'pages.business.faq';

    public const string TERMS = 'pages.business.terms';

    /** The contact form's words: its heading, its three fields, the trap's and the button. */
    public const string FORM = 'pages.business.form.';

    /** The head's description where the owner wrote neither a line under the name nor About. */
    private const string DESCRIPTION = 'pages.business.description';

    /** The most characters of the head's description, past which a search result cuts it. */
    private const int DESCRIPTION_MAX = 160;

    /** A maps search by the address text, where no map is ready. */
    private const string MAPS_SEARCH = 'https://www.google.com/maps/search/?api=1&query=';

    /** Directions to the stored point, where the map is ready. */
    private const string MAPS_DIRECTIONS = 'https://www.google.com/maps/dir/?api=1&destination=';

    /**
     * The structured data's days, schema.org's identifiers by ISO weekday: names no reader meets,
     * so they stay English whatever the page's language.
     */
    private const array SCHEMA_DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    /** A Monday, from which the formatter is handed each weekday to name. */
    private const string A_MONDAY = '2024-01-01';

    /** ICU's pattern for a weekday's full name standing alone, its standalone form. */
    private const string WEEKDAY_ALONE = 'cccc';

    /** The photo grid's cells at most: the large one and the two stacked beside it. */
    private const int GRID_CELLS = 3;

    public function __construct(
        private StaffRecords $staff,
        private OpeningWeek $opening,
        private CatalogReader $catalog,
        private TenantUrls $urls,
        private Clock $clock,
        private Translator $translator,
        private CountryNames $countries,
        private Request $request,
        #[Config('site.name')] private string $siteName,
    ) {}

    /** The addresses as the visitor sees them, on the business's own domain where the page was opened there. */
    private function urls(): TenantUrls
    {
        return $this->urls->forVisitor($this->request);
    }

    /**
     * What the view renders around the flow, and the structured data as the script element's text,
     * the words this class spells in the language given, the request's. $channel is the link tag
     * the page was opened with, which the price list's links carry on.
     *
     * @return array{design: string, title: string, stack: list<string>, menu: list<array{label: string, href: string}>, tagline: string|null, description: string, image: string|null, offer: array{title: string, text: string|null, until: string|null}|null, prices: list<array{category: string|null, services: list<array{name: string, duration: string, price: string, href: string}>}>, reviews: list<array{text: string, name: string}>, faq: list<array{question: string, answer: string}>, form: bool, share: bool, stays: bool, buttons: bool, terms: bool, meta: list<array{text: string, href: string|null, open: bool|null}>, grid: list<array{photo: string, place: int|null}>, more: int|null, gallery: list<string>, about: string|null, address: list<string>, map: string|null, directions: string|null, phone: string|null, tel: string|null, email: string|null, hours: list<array{day: string, times: string, open: bool, today: bool}>, team: list<array{name: string, title: string|null, photo: string|null, initials: string}>, links: list<array{label: string, href: string}>, site: string, jsonLd: string}
     */
    public function for(Tenant $tenant, Settings $settings, SiteLanguage $language, ShopPage $page, ?string $channel = null): array
    {
        $profile = $page->shows('contact') ? $settings->profile : new Profile(about: $settings->profile->about);
        $members = $this->staff->all($tenant);
        $now = $this->clock->now()->setTimezone($tenant->zone());
        $week = $page->shows('hours') ? $this->opening->of($members, $now->format('Y-m-d')) : [];
        $address = $profile->addressLines();
        $slug = Slug::of($tenant->slug);
        $cover = $settings->coverPath === null ? null : $this->urls()->image($slug, TenantImages::fileOf($settings->coverPath));
        $gallery = $page->shows('photos') ? array_map(fn (string $path): string => $this->urls()->image($slug, TenantImages::fileOf($path)), $settings->galleryPaths) : [];
        $mapPath = $settings->mapPath;
        $point = $address === [] || $mapPath === null ? null : self::readyPoint($settings);
        $map = $point === null ? null : $this->urls()->image($slug, TenantImages::fileOf($mapPath));
        $links = $page->shows('contact') ? $page->details : [];
        $maps = $links['maps'] ?? null;
        $directions = match (true) {
            $address === [] => null,
            $maps !== null => $maps,
            $point !== null => self::MAPS_DIRECTIONS.$point->spelled(),
            default => self::MAPS_SEARCH.rawurlencode(implode(', ', $address)),
        };
        $grid = self::grid($cover, $gallery);
        $shown = count(array_filter($grid, fn (array $cell): bool => $cell['place'] !== null));
        $services = $this->catalog->activeServices($tenant);

        $parts = [
            'design' => $page->design->value,
            'title' => $page->detail('seo_title') ?? $tenant->name,
            'stack' => $page->design->stack(),
            'tagline' => $page->tagline,
            'description' => $this->description($tenant, $page, $settings->profile, $language),
            'image' => $cover ?? $gallery[0] ?? null,
            'offer' => $page->offers($now->format('Y-m-d')) ? $this->offer($page, $language) : null,
            'prices' => $page->shows('prices') ? $this->prices($services, $channel, $language) : [],
            'reviews' => $page->shows('reviews') ? $page->reviews : [],
            'faq' => $page->shows('faq') ? $page->faq : [],
            'form' => $page->shows('form'),
            'share' => $page->shows('share'),
            'stays' => $page->shows('card'),
            'buttons' => $page->shows('buttons'),
            'terms' => $page->terms !== null,
            'meta' => $this->meta($this->openState($week, $now, $settings, $language), $profile, $directions, $language),
            'grid' => $grid,
            'more' => count($gallery) > $shown ? count($gallery) : null,
            'gallery' => $gallery,
            'about' => $page->shows('about') ? $profile->about : null,
            'address' => $profile->displayLines($this->countries->in($language)),
            'map' => $map,
            'directions' => $directions,
            'phone' => $profile->phone,
            'tel' => $profile->phone === null ? null : 'tel:'.preg_replace('/[^0-9+]/', '', $profile->phone),
            'email' => $profile->publicEmail,
            'hours' => $this->hoursTable($week, $settings, (int) $now->format('N'), $language),
            'team' => $page->shows('team') ? $this->team($members, $slug) : [],
            'links' => $this->links($profile, $links, $address === [], $language),
            'site' => $this->siteName,
            'jsonLd' => $this->jsonLd($tenant, $profile, $links, $week, $cover, $point, $services),
        ];

        return ['menu' => $page->shows('menu') ? $this->menu($parts, $language) : [], ...$parts];
    }

    /**
     * The menu: one link per part that came out holding something, in one order whatever the
     * layout, to the part's own id on the page.
     *
     * @param  array<string, mixed>  $parts
     * @return list<array{label: string, href: string}>
     */
    private function menu(array $parts, SiteLanguage $language): array
    {
        $visit = array_filter([$parts['hours'], $parts['address'], $parts['phone'], $parts['email'], $parts['links']]) !== [];
        $links = [
            [self::MENU_PRICES, '#prices', $parts['prices'] !== []],
            [self::MENU_TEAM, '#team', $parts['team'] !== []],
            [self::PHOTOS, '#photos', $parts['gallery'] !== []],
            [self::MENU_PRAISE, '#reviews', $parts['reviews'] !== []],
            [self::MENU_FAQ, '#faq', $parts['faq'] !== []],
            [self::MENU_CONTACT, $visit ? '#visit' : '#message', $visit || $parts['form'] === true],
        ];

        return array_values(array_map(
            fn (array $link): array => ['label' => $this->line($link[0], $language), 'href' => $link[1]],
            array_filter($links, fn (array $link): bool => $link[2]),
        ));
    }

    /**
     * The head's description, which a search result and a shared link's preview print: the owner's
     * own sentence for it, else the line under the name, else About's first words on one line, else
     * a sentence naming the business.
     */
    public function description(Tenant $tenant, ShopPage $page, Profile $profile, SiteLanguage $language): string
    {
        $about = trim(preg_replace('/\s+/u', ' ', $profile->about ?? '') ?? '');

        return match (true) {
            $page->detail('seo_description') !== null => $page->detail('seo_description'),
            $page->tagline !== null => $page->tagline,
            $about === '' => $this->line(self::DESCRIPTION, $language, ['business' => $tenant->name]),
            mb_strlen($about) <= self::DESCRIPTION_MAX => $about,
            default => rtrim(mb_substr($about, 0, self::DESCRIPTION_MAX - 3)).'...',
        };
    }

    /**
     * @return array{title: string, text: string|null, until: string|null}
     */
    private function offer(ShopPage $page, SiteLanguage $language): array
    {
        $zone = new DateTimeZone('UTC');
        $last = $page->offerUntil === null ? false : DateTimeImmutable::createFromFormat('!Y-m-d', $page->offerUntil, $zone);

        return [
            'title' => (string) $page->offerTitle,
            'text' => $page->offerText,
            'until' => $last === false ? null : $this->line(self::OFFER_UNTIL, $language, ['day' => TenantTime::spelledIn($last, $zone, $language)['date']]),
        ];
    }

    /**
     * The services offered online by their categories, in the order the booking step lists them:
     * each category where its first service stands, and the services under none last, headed only
     * where a category stands before them. Each service links to the flow with itself chosen, on
     * the address the page was opened at, so the link holds under a prefix and on any host.
     *
     * @param  list<CatalogService>  $services
     * @return list<array{category: string|null, services: list<array{name: string, duration: string, price: string, href: string}>}>
     */
    private function prices(array $services, ?string $channel, SiteLanguage $language): array
    {
        $groups = [];

        foreach ($services as $service) {
            $groups[$service->category ?? ''][] = [
                'name' => $service->name,
                'duration' => $this->duration($service->durationMin, $language),
                'price' => SiteMoney::format($service->price, $language),
                'href' => '?'.http_build_query([LinkKind::Service->value => $service->id, ...($channel === null ? [] : ['ch' => $channel])]).'#book',
            ];
        }

        $uncategorised = $groups[''] ?? [];
        unset($groups['']);
        $list = [];

        foreach ($groups as $category => $rows) {
            $list[] = ['category' => (string) $category, 'services' => $rows];
        }

        if ($uncategorised !== []) {
            $list[] = ['category' => $list === [] ? null : $this->line(self::OTHER_SERVICES, $language), 'services' => $uncategorised];
        }

        return $list;
    }

    /** A service's length in hours and minutes, by the booking flow's own lines. */
    private function duration(int $minutes, SiteLanguage $language): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $hours === 0 => $this->translator->choice(self::MINUTES, $minutes, [], $language->value),
            $rest === 0 => $this->translator->choice(self::HOURS_ALONE, $hours, [], $language->value),
            default => $this->translator->choice(self::HOURS_MINUTES, $hours, ['minutes' => (string) $rest], $language->value),
        };
    }

    /**
     * The meta line's parts in order, each only where it has something to say: the open state
     * (open true or false), the short address of the first street line and the city, and Get
     * directions with the address block's own href.
     *
     * @param  array{text: string, open: bool}|null  $state
     * @return list<array{text: string, href: string|null, open: bool|null}>
     */
    private function meta(?array $state, Profile $profile, ?string $directions, SiteLanguage $language): array
    {
        $parts = [];

        if ($state !== null) {
            $parts[] = ['text' => $state['text'], 'href' => null, 'open' => $state['open']];
        }

        $place = implode(', ', array_filter([$profile->addressLine1, $profile->city], fn (?string $part): bool => $part !== null && $part !== ''));

        if ($place !== '') {
            $parts[] = ['text' => $place, 'href' => null, 'open' => null];
        }

        if ($directions !== null) {
            $parts[] = ['text' => $this->line(self::DIRECTIONS, $language), 'href' => $directions, 'open' => null];
        }

        return $parts;
    }

    /**
     * Where today stands against the week, on the tenant's clock: inside a window, open until its
     * end; before a window still to come today, opening at its start; else closed today. A week
     * with no window at all states nothing.
     *
     * @param  array<int, list<array{0: string, 1: string}>>  $week
     * @return array{text: string, open: bool}|null
     */
    private function openState(array $week, DateTimeImmutable $now, Settings $settings, SiteLanguage $language): ?array
    {
        if ($week === []) {
            return null;
        }

        $wall = $now->format('H:i');

        foreach ($week[(int) $now->format('N')] ?? [] as [$start, $end]) {
            if ($wall < $start) {
                return ['text' => $this->line(self::OPENS_AT, $language, ['time' => self::spell($start, $settings)]), 'open' => false];
            }

            if ($wall < $end) {
                return ['text' => $this->line(self::OPEN_UNTIL, $language, ['time' => self::spell($end, $settings)]), 'open' => true];
            }
        }

        return ['text' => $this->line(self::CLOSED_TODAY, $language), 'open' => false];
    }

    /**
     * The photo grid's cells: the cover where one is set, then the gallery's first photos, at most
     * three in all. A gallery cell carries its place in the gallery, for its alt; the cover
     * carries none, its alt being empty.
     *
     * @param  list<string>  $gallery
     * @return list<array{photo: string, place: int|null}>
     */
    private static function grid(?string $cover, array $gallery): array
    {
        $cells = $cover === null ? [] : [['photo' => $cover, 'place' => null]];

        foreach (array_slice($gallery, 0, self::GRID_CELLS - count($cells)) as $index => $photo) {
            $cells[] = ['photo' => $photo, 'place' => $index + 1];
        }

        return $cells;
    }

    /**
     * The online, active, non-implicit members in the roster's order, each with the photo's URL
     * or null, and the initials the page shows where no photo is.
     *
     * @param  list<array{name: string, status: string, online: bool, is_implicit: bool, title: string|null, photo_path: string|null}>  $members
     * @return list<array{name: string, title: string|null, photo: string|null, initials: string}>
     */
    private function team(array $members, Slug $slug): array
    {
        $team = [];

        foreach ($members as $member) {
            if ($member['online'] && $member['status'] === 'active' && ! $member['is_implicit']) {
                $team[] = [
                    'name' => $member['name'],
                    'title' => $member['title'],
                    'photo' => $member['photo_path'] === null ? null : $this->urls()->image($slug, TenantImages::fileOf($member['photo_path'])),
                    'initials' => self::initials($member['name']),
                ];
            }
        }

        return $team;
    }

    /** The first letter of the first and of the last word of a name, upper-cased. */
    private static function initials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [''];
        $first = mb_substr($words[0], 0, 1);
        $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    /**
     * Seven rows from the tenant's first weekday, or none for a week with no window at all, each
     * saying whether the day has a window and whether it is the tenant's today. The day is named
     * by ICU in the language given, its standalone form, and spelled nowhere here.
     *
     * @param  array<int, list<array{0: string, 1: string}>>  $week
     * @return list<array{day: string, times: string, open: bool, today: bool}>
     */
    private function hoursTable(array $week, Settings $settings, int $today, SiteLanguage $language): array
    {
        if ($week === []) {
            return [];
        }

        $rows = [];
        $closed = $this->line(self::CLOSED, $language);

        for ($offset = 0; $offset < 7; $offset++) {
            $weekday = ($settings->startOfWeek - 1 + $offset) % 7 + 1;
            $windows = array_map(
                fn (array $window): string => self::spell($window[0], $settings).' - '.self::spell($window[1], $settings),
                $week[$weekday] ?? [],
            );
            $rows[] = [
                'day' => self::weekday($weekday, $language),
                'times' => $windows === [] ? $closed : implode(', ', $windows),
                'open' => $windows !== [],
                'today' => $weekday === $today,
            ];
        }

        return $rows;
    }

    /**
     * An ISO weekday's full name standing alone, as ICU names it in the language given: the day
     * of A_MONDAY's week with that number, read as a calendar date in UTC, so no zone moves it.
     */
    private static function weekday(int $weekday, SiteLanguage $language): string
    {
        $day = (new DateTimeImmutable(self::A_MONDAY, new DateTimeZone('UTC')))->add(new DateInterval(sprintf('P%dD', $weekday - 1)));
        $formatter = new IntlDateFormatter($language->value, IntlDateFormatter::NONE, IntlDateFormatter::NONE, new DateTimeZone('UTC'), IntlDateFormatter::GREGORIAN, self::WEEKDAY_ALONE);
        $name = $formatter->format($day);

        if (! is_string($name)) {
            throw new RuntimeException(sprintf('The formatter could not name weekday %d in %s: %s', $weekday, $language->value, $formatter->getErrorMessage()));
        }

        return $name;
    }

    /**
     * One line of pages.php in the language given, its placeholders filled; a key the file lacks
     * reads as the key, as the translator answers it.
     *
     * @param  array<string, string>  $replace
     */
    private function line(string $key, SiteLanguage $language, array $replace = []): string
    {
        $line = $this->translator->get($key, $replace, $language->value);

        return is_string($line) ? $line : $key;
    }

    /**
     * A wall time in the tenant's format. The zone is named only because a DateTimeImmutable
     * names one; UTC keeps the hour as written, with no conversion and no clock change.
     */
    private static function spell(string $time, Settings $settings): string
    {
        $wall = DateTimeImmutable::createFromFormat('!H:i', $time, new DateTimeZone('UTC'));

        return $wall === false ? $time : $wall->format($settings->timeFormat);
    }

    /** The stored point where the map is ready and whole, else null. */
    private static function readyPoint(Settings $settings): ?Coordinates
    {
        if ($settings->mapState !== MapState::Ready || $settings->lat === null || $settings->lng === null) {
            return null;
        }

        try {
            return new Coordinates($settings->lat, $settings->lng);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * The links' pills: the profile's, the page's own beside them, and the map's where there is no
     * address block to carry it.
     *
     * @param  array<string, string>  $own  the page's links by key
     * @return list<array{label: string, href: string}>
     */
    private function links(Profile $profile, array $own, bool $placeless, SiteLanguage $language): array
    {
        $links = [
            [self::WEBSITE, $profile->website],
            [self::INSTAGRAM, $profile->instagram],
            [self::FACEBOOK, $profile->facebook],
            [self::TIKTOK, $own['tiktok'] ?? null],
            [self::YOUTUBE, $own['youtube'] ?? null],
            [self::LINKEDIN, $own['linkedin'] ?? null],
            [self::MAPS, $placeless ? $own['maps'] ?? null : null],
            [self::REVIEWS, $profile->googleReviewsUrl],
        ];

        return array_values(array_map(
            fn (array $link): array => ['label' => $this->line($link[0], $language), 'href' => (string) $link[1]],
            array_filter($links, fn (array $link): bool => $link[1] !== null),
        ));
    }

    /**
     * One LocalBusiness, JSON-encoded so that nothing in it can close the script element: every
     * angle bracket, ampersand and quote is written as a JSON escape.
     *
     * @param  array<string, string>  $own  the page's links by key
     * @param  array<int, list<array{0: string, 1: string}>>  $week
     * @param  list<CatalogService>  $services
     */
    private function jsonLd(Tenant $tenant, Profile $profile, array $own, array $week, ?string $cover, ?Coordinates $point, array $services): string
    {
        $slug = Slug::of($tenant->slug);
        $data = ['@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => $tenant->name, 'url' => $this->urls()->hostedPage($slug)];

        if ($cover !== null) {
            $data['image'] = $cover;
        }

        if ($profile->phone !== null) {
            $data['telephone'] = $profile->phone;
        }

        if ($profile->addressLine1 !== null || $profile->city !== null || $profile->postalCode !== null) {
            $street = implode(', ', array_filter([$profile->addressLine1, $profile->addressLine2], fn (?string $line): bool => $line !== null));
            $data['address'] = array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $street === '' ? null : $street,
                'addressLocality' => $profile->city,
                'postalCode' => $profile->postalCode,
                'addressCountry' => $profile->country,
            ], fn (?string $value): bool => $value !== null);
        }

        if ($point !== null) {
            $data['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => $point->lat, 'longitude' => $point->lng];
        }

        $hours = [];

        foreach (self::SCHEMA_DAYS as $weekday => $day) {
            foreach ($week[$weekday] ?? [] as [$opens, $closes]) {
                $hours[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'https://schema.org/'.$day, 'opens' => $opens, 'closes' => $closes];
            }
        }

        if ($hours !== []) {
            $data['openingHoursSpecification'] = $hours;
        }

        if (isset($own['maps'])) {
            $data['hasMap'] = $own['maps'];
        }

        $sameAs = array_values(array_filter([$profile->website, $profile->instagram, $profile->facebook, $own['tiktok'] ?? null, $own['youtube'] ?? null, $own['linkedin'] ?? null], fn (?string $url): bool => $url !== null));

        if ($sameAs !== []) {
            $data['sameAs'] = $sameAs;
        }

        $offers = [];

        foreach ($services as $service) {
            $offers[] = [
                '@type' => 'Offer',
                'name' => $service->name,
                'price' => $service->price->decimal(),
                'priceCurrency' => $service->price->currency->code,
                'url' => $this->urls()->bookingLink($slug, [LinkKind::Service->value => $service->id]),
            ];
        }

        if ($offers !== []) {
            $data['makesOffer'] = $offers;
        }

        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
