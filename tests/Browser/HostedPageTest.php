<?php

use App\Http\Controllers\EmbedScriptController;
use App\Site\SiteLanguage;
use App\Tenancy\PageDesign;
use Database\Seeders\DemoTenantsSeeder;

/*
 * Two provisioned tenants opened at their subdomains in a real browser, showing two brands from
 * one application. The demo seeder provisions them, so the seeder is under test here too. The
 * theme is checked as the browser computed it, on the mount element's primary and on the Book
 * now pill's background on the white header, because an attribute that is written but not
 * applied would pass a source check and fail the tenant. The business page's layout is read the
 * same way, as the browser laid it out: the white header stuck to the top on a wide screen, the
 * title block, the flow at the column's full width, the sections after it and the footer, and on
 * a phone one column with the header scrolling away and the fixed Book now bar.
 */

beforeEach(function () {
    dropDemoSchemas();
    $this->seed(DemoTenantsSeeder::class);
});

afterEach(fn () => dropDemoSchemas());

it('shows each demo tenant its own name and theme at its own subdomain, luna violet and pier blue', function () {
    $this->visit(hostedPage('luna'))
        ->assertTitle('Luna Hair Studio')
        ->assertSeeIn('.hosted-header', 'Luna Hair Studio')
        ->assertDontSee('Pier Physiotherapy')
        ->assertScript("document.body.getAttribute('data-theme')", 'violet')
        ->assertAttribute('.kr-booking', 'data-theme', 'violet')
        ->assertScript("getComputedStyle(document.querySelector('.kr-booking')).getPropertyValue('--kr-primary').trim()", '#7c3aed')
        ->assertScript("getComputedStyle(document.querySelector('header')).backgroundColor", 'rgb(255, 255, 255)')
        ->assertScript("getComputedStyle(document.querySelector('.hosted-book')).backgroundColor", 'rgb(124, 58, 237)');

    $this->visit(hostedPage('pier'))
        ->assertTitle('Pier Physiotherapy')
        ->assertSeeIn('.hosted-header', 'Pier Physiotherapy')
        ->assertDontSee('Luna Hair Studio')
        ->assertScript("document.body.getAttribute('data-theme')", 'blue')
        ->assertAttribute('.kr-booking', 'data-theme', 'blue')
        ->assertScript("getComputedStyle(document.querySelector('.kr-booking')).getPropertyValue('--kr-primary').trim()", '#2563eb')
        ->assertScript("getComputedStyle(document.querySelector('header')).backgroundColor", 'rgb(255, 255, 255)')
        ->assertScript("getComputedStyle(document.querySelector('.hosted-book')).backgroundColor", 'rgb(37, 99, 235)');
});

it('lays the business page out in one 1120px column, its 40px sides inside, on a wide screen and in one column on a phone, the Book now bar fixed there', function () {
    // Wide: the white header 72px tall and stuck to the top, the brand disc in the primary, the
    // title block's h1 at 40px, the sections in their order under the flow, the flow taking the
    // column's full width, the footer last.
    $wide = <<<'JS'
        (() => {
            const header = document.querySelector('.hosted-header');
            const main = document.querySelector('.hosted-main');
            const mount = document.querySelector('.kr-booking');
            const top = (selector) => document.querySelector(selector).getBoundingClientRect().top;
            const inner = main.getBoundingClientRect().width - parseFloat(getComputedStyle(main).paddingLeft) - parseFloat(getComputedStyle(main).paddingRight);
            return [
                getComputedStyle(header).position,
                header.getBoundingClientRect().height,
                getComputedStyle(document.querySelector('.hosted-disc')).backgroundColor,
                getComputedStyle(document.querySelector('.hosted-title h1')).fontSize,
                main.getBoundingClientRect().width,
                Math.abs(mount.getBoundingClientRect().width - inner) < 1,
                top('.hosted-title h1') < top('.kr-booking') && top('.kr-booking') < top('.hosted-team') && top('.hosted-team') < top('.hosted-hours') && top('.hosted-hours') < top('.hosted-footer'),
                getComputedStyle(document.querySelector('.hosted-bar')).display,
                getComputedStyle(document.querySelector('#book')).display !== 'none' && document.querySelector('#book').getBoundingClientRect().width <= 1,
            ].join('|');
        })()
        JS;
    // Phone: the header scrolls away, its Book now gives way to the fixed bar at the foot of the
    // screen, the column takes the screen less its 16px gutters, nothing scrolls sideways.
    $phone = <<<'JS'
        (() => {
            const header = document.querySelector('.hosted-header');
            const main = document.querySelector('.hosted-main');
            const bar = document.querySelector('.hosted-bar').getBoundingClientRect();
            return [
                getComputedStyle(header).position,
                getComputedStyle(document.querySelector('.hosted-header .hosted-book')).display,
                getComputedStyle(document.querySelector('.hosted-bar')).position,
                Math.abs(bar.bottom - window.innerHeight) < 1,
                parseFloat(getComputedStyle(main).paddingLeft),
                document.documentElement.scrollWidth <= window.innerWidth,
            ].join('|');
        })()
        JS;

    $this->visit(hostedPage('luna'))
        ->resize(1440, 900)
        ->assertScript($wide, 'sticky|72|rgb(124, 58, 237)|40px|1120|true|true|none|true')
        ->resize(390, 844)
        ->assertScript($phone, 'static|none|fixed|true|16|true')
        ->assertNoJavaScriptErrors();
});

it('answers 404 at an unknown subdomain', function () {
    $this->visit(hostedPage('nobody'))
        ->assertTitle(siteSentence('errors.not_found.title', SiteLanguage::Greek).' - '.config()->string('site.name'))
        ->assertScript("fetch(location.href, {cache: 'no-store'}).then(response => response.status)", 404);
});

it('keeps the side layout\'s card whole and in view on a laptop as the page scrolls, scrolling within itself on a lower one, its hours a click away, lets it go with the part off, and copies the link where there is no share sheet', function () {
    settingsOf('luna')->update(['phone' => '210 1234567', 'address_line1' => 'Ermou 1', 'city' => 'Athens', 'page_design' => 'side', 'page' => '{}']);
    $card = <<<'JS'
        (() => {
            window.scrollTo(0, 300);
            const card = document.querySelector('.hosted-card');
            const box = card.getBoundingClientRect();
            const header = document.querySelector('.hosted-header').getBoundingClientRect();
            return [
                window.scrollY > 200,
                getComputedStyle(card).position,
                box.top >= header.bottom && box.bottom <= window.innerHeight,
                card.scrollHeight <= card.clientHeight,
                document.querySelector('.hosted-card-week').open,
            ].join('|');
        })()
        JS;

    $this->visit(hostedPage('luna'))
        ->resize(1366, 650)
        ->assertScript($card, 'true|sticky|true|true|false')
        ->resize(1280, 480)
        ->assertScript($card, 'true|sticky|true|false|false')
        ->click('.hosted-card-week summary')
        ->assertVisible('.hosted-card-week .hosted-hours')
        ->assertScript("(() => { Object.defineProperty(navigator, 'clipboard', { value: { writeText: async (text) => { window.copied = text; } } }); document.querySelector('.hosted-share').click(); return true; })()", true)
        ->assertSeeIn('.hosted-share-said', pageSentence('pages.business.share_copied', [], SiteLanguage::English))
        ->assertScript('window.copied === document.querySelector("link[rel=canonical]").href', true)
        ->resize(390, 844)
        ->assertScript("getComputedStyle(document.querySelector('.hosted-card-week')).display + getComputedStyle(document.querySelector('.hosted-card-hours')).display", 'noneflex')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertNoJavaScriptErrors();

    settingsOf('luna')->update(['page' => json_encode(['parts' => ['card' => false]])]);
    $this->visit(hostedPage('luna'))->resize(1366, 900)
        ->assertScript("getComputedStyle(document.querySelector('.hosted-card')).position", 'static');
});

it('lands on the booking from a price row on a phone, whose flow grows after the jump, and keeps the photo cover\'s Book now legible with no photo', function () {
    settingsOf('luna')->update(['page_design' => 'classic', 'page' => json_encode(['parts' => ['prices' => true]])]);
    $this->visit(hostedPage('luna'))->on()->iPhone15()
        ->click('.hosted-price-book >> nth=0')
        ->assertSee('Select professional')
        ->assertScript("Math.abs(document.querySelector('#book').getBoundingClientRect().top) < 40", true);

    settingsOf('luna')->update(['page_design' => 'photo']);
    $this->visit(hostedPage('luna'))
        ->assertMissing('.hosted-hero > img')
        ->assertScript("getComputedStyle(document.querySelector('.hosted-hero-acts a')).backgroundColor", 'rgb(255, 255, 255)');
});

it('shows a whole service as the page opens on a low laptop and a small phone under the layout that says so, whatever photos and offer it holds, and only on the laptop under the side one', function () {
    settingsOf('luna')->update(['phone' => '210 1234567', 'address_line1' => 'Ermou 1', 'city' => 'Athens', 'cover_path' => 'luna/cover.png', 'gallery_paths' => '{luna/one.png,luna/two.png,luna/three.png}']);
    // The line under the name runs to two on the phone; one at its longest can push the first
    // service's foot under the bar there, which the layout's own help tells the owner.
    // The phone's fixed Book now bar covers the window's foot, so what it covers is not in view.
    $seen = <<<'JS'
        (() => {
            const service = document.querySelector('.kr-booking__service').getBoundingClientRect();
            const bar = document.querySelector('.hosted-bar').getBoundingClientRect();
            return window.scrollY === 0 && service.height > 0 && service.bottom <= window.innerHeight - bar.height && document.documentElement.scrollWidth <= window.innerWidth;
        })()
        JS;

    foreach (PageDesign::cases() as $design) {
        $opens = $design->opensOnServices();
        settingsOf('luna')->update(['page_design' => $design->value, 'page' => json_encode(['tagline' => 'Cuts, colour and beard care in the centre of Athens.', 'offer_title' => 'Two for one', 'parts' => ['menu' => true]])]);

        $this->visit(hostedPage('luna'))
            ->resize(1366, 633)
            ->assertVisible('.kr-booking__service >> nth=0')
            ->assertScript($seen, $opens !== 'never')
            ->resize(360, 640)
            ->assertScript($seen, $opens === 'always');
    }

    // What the share button says takes a row of its own on a tablet, never the name's width.
    $this->visit(hostedPage('luna'))->resize(700, 800)
        ->assertVisible('.hosted-top .hosted-share')
        ->assertScript("(() => { const name = document.querySelector('.hosted-top h1'); const before = name.getBoundingClientRect().width; document.querySelector('.hosted-share-said').textContent = 'Copy the link from the address bar and send it to a friend'; return name.getBoundingClientRect().width === before; })()", true);
});

it('says so and offers another try where the booking script never comes', function () {
    app()->bind(EmbedScriptController::class, fn (): object => new class
    {
        public function __invoke(): never
        {
            abort(404);
        }
    });

    $this->visit(hostedPage('luna'))
        ->waitForText(pageSentence('pages.lost.text', [], SiteLanguage::English))
        ->assertVisible('.hosted-lost a')
        ->assertScript("document.querySelectorAll('script[src*=\"embed.js?again\"]').length", 2);
});
