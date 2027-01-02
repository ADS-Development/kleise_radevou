<?php

use App\Site\DomainPrice;
use App\Site\SiteLanguage;
use App\Site\SitePages;
use App\Site\Vertical;
use App\Tenancy\TenantUrls;
use Dom\Attr;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/*
 * The home page, as served and read with no script run: the hero, its headline over its four
 * claims and its two actions, the first to the signup in the page's language and a second
 * to the demo section below; the shop's page and its own domain's price; a day at
 * a shop, hour by hour; how a shop sets itself up in four steps; what else it gets; the price; the demo
 * section, the hero's second action's target, mounting the embed from the demo's origin beside its sentence
 * and a link to the demo's own page; the verticals strip, linking the six vertical pages in the
 * page's language; four of the FAQ's questions; and a closing call to the signup. Every sentence is
 * home.php's in the page's language, the strip's labels site.php's.
 *
 * The Greek page's signup actions link the Greek form, el.signup, through the one helper every
 * signup action of the site reads.
 *
 * A Greek sentence is read through the translator with the locale named, never spelled here.
 */

beforeEach(fn () => $this->withoutVite());

/**
 * The home page in a language as served.
 */
function homeDocument(TestCase $test, SiteLanguage $language): HTMLDocument
{
    $response = $test->get(app(TenantUrls::class)->central($language->uri('/')));

    $response->assertOk();

    return siteDocument($response);
}

it('heads the home with its headline over its four claims, in each language', function (SiteLanguage $language) {
    $document = homeDocument($this, $language);

    $claims = array_map(fn (string $claim): string => siteSentence('home.hero.claims.'.$claim, $language, ['price' => app(DomainPrice::class)->in($language)['full']]), siteCopyKeys('home.hero.claims', $language));

    expect(siteTexts($document, 'main .site-hero h1'))->toBe([siteSentence('home.heading', $language)])
        ->and($claims)->toHaveCount(4)
        ->and(siteTexts($document, 'main .site-hero .site-hero-claims li'))->toBe($claims);
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('carries the hero\'s two actions: the first to the signup form, and a second to the demo section below', function (SiteLanguage $language) {
    $document = homeDocument($this, $language);
    $start = $document->querySelector('main .site-hero a.site-hero-start');
    $demo = $document->querySelector('main .site-hero a.site-hero-demo');

    expect(trim((string) $start?->textContent))->toBe(siteSentence('home.hero.start', $language))
        ->and($start?->getAttribute('href'))->toBe(app(SitePages::class)->signup($language))
        ->and(trim((string) $demo?->textContent))->toBe(siteSentence('home.hero.demo', $language))
        ->and($demo?->getAttribute('href'))->toBe('#demo');
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('sets its headline as the heading\'s own words, broken in lines', function (SiteLanguage $language) {
    expect(implode(' ', siteSentences('home.heading_lines', $language)))->toBe(siteSentence('home.heading', $language));
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('walks a day at a shop in the clock\'s order, each hour under its time with its heading and its sentences', function (SiteLanguage $language) {
    $document = homeDocument($this, $language);
    $hours = siteCopyKeys('home.day.hours', $language);
    $times = siteTexts($document, 'main .site-home-day .site-hour time');

    expect($hours)->toBe(['morning', 'booking', 'call', 'reminder', 'close'])
        ->and($times)->toHaveCount(5)->toBe(collect($times)->sort()->values()->all())
        ->and(siteTexts($document, 'main .site-home-day .site-hour h3'))->toBe(array_map(fn (string $hour): string => siteSentence('home.day.hours.'.$hour.'.title', $language), $hours))
        ->and(siteTexts($document, 'main .site-home-day .site-hour .site-lead'))->toBe(array_map(fn (string $hour): string => siteSentence('home.day.hours.'.$hour.'.body', $language), $hours));
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('shows the product itself: every picture is a file of the page\'s language with the size its place is held at and its own alternative text, empty on one a drawing hides', function (string $path, SiteLanguage $language) {
    $document = siteDocument($this->get(app(TenantUrls::class)->central($language->uri($path))));
    $pictures = iterator_to_array($document->querySelectorAll('main img'), false);

    expect($pictures)->not->toBe([]);

    foreach ($pictures as $picture) {
        $source = (string) $picture->getAttribute('src');
        $size = is_file(public_path($source)) ? getimagesize(public_path($source)) : false;

        expect($source)->toStartWith('/site/'.$language->value.'/')
            ->and($size === false ? null : [(string) $size[0], (string) $size[1]])->toBe([$picture->getAttribute('width'), $picture->getAttribute('height')], $source)
            ->and($picture->getAttribute('alt'))->toBe($picture->closest('[aria-hidden="true"]') instanceof Element ? '' : siteSentence('home.shots.'.basename($source, '.webp'), $language));
    }
})->with(['/', '/features', '/for/barbers'])->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('names the domain\'s price from the configuration, on the page\'s section and on the price\'s card', function (SiteLanguage $language, string $amount) {
    config(['site.domain_price.minor' => 3000]);
    $document = homeDocument($this, $language);

    expect((string) $document->querySelector('main .site-home-page')?->textContent)->toContain(siteSentence('home.page.domain', $language, ['price' => $amount.' '.siteSentence('pricing.period.excluded', $language)]))
        ->and(siteTexts($document, 'main .site-home-price .site-price-domain .site-price-amount'))->toBe([$amount]);
})->with([
    'English' => [SiteLanguage::English, "\u{20AC}30"],
    'Greek' => [SiteLanguage::Greek, "30\u{A0}\u{20AC}"],
]);

it('tells how it starts in four steps, in order, each a heading over a sentence', function (SiteLanguage $language) {
    $document = homeDocument($this, $language);
    $steps = __('home.steps.items', [], $language->value);

    assert(is_array($steps));

    expect(array_keys($steps))->toBe(['signup', 'setup', 'customers', 'share'])
        ->and(siteTexts($document, 'main .site-home-steps h2'))->toBe([siteSentence('home.steps.heading', $language)])
        ->and($document->querySelectorAll('main .site-home-steps ol > li'))->toHaveCount(4)
        ->and(siteTexts($document, 'main .site-home-steps ol > li h3'))->toBe(array_map(fn (int|string $step): string => siteSentence('home.steps.items.'.$step.'.title', $language), array_keys($steps)))
        ->and(siteTexts($document, 'main .site-home-steps ol > li p'))->toBe(array_map(fn (int|string $step): string => siteSentence('home.steps.items.'.$step.'.body', $language), array_keys($steps)));
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('closes with a call to the signup form', function (SiteLanguage $language) {
    $document = homeDocument($this, $language);
    $action = $document->querySelector('main .site-home-closing a.site-home-signup');

    expect(siteTexts($document, 'main .site-home-closing h2'))->toBe([siteSentence('home.closing.heading', $language)])
        ->and(siteTexts($document, 'main .site-home-closing .site-home-closing-body'))->toBe([siteSentence('home.closing.body', $language)])
        ->and(trim((string) $action?->textContent))->toBe(siteSentence('home.closing.action', $language))
        ->and($action?->getAttribute('href'))->toBe(app(SitePages::class)->signup($language));
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('sets the page in order, from the hero to the closing call, the demo section the one the hero\'s second action anchors to', function (SiteLanguage $language) {
    $document = homeDocument($this, $language);
    $sections = [];

    foreach ($document->querySelectorAll('main > section') as $section) {
        $sections[] = explode(' ', (string) $section->getAttribute('class'))[0];
    }

    expect($sections)->toBe(['site-hero', 'site-home-page', 'site-home-day', 'site-home-steps', 'site-home-more', 'site-home-price', 'site-home-demo', 'site-home-verticals', 'site-home-faq', 'site-home-closing'])
        ->and($document->querySelectorAll('[id="demo"]'))->toHaveCount(1)
        ->and($document->getElementById('demo')?->tagName)->toBe('SECTION')
        ->and($document->getElementById('demo')?->parentElement?->tagName)->toBe('MAIN')
        ->and(explode(' ', (string) $document->getElementById('demo')?->getAttribute('class'))[0])->toBe('site-home-demo')
        ->and($document->querySelector('main .site-hero a.site-hero-demo')?->getAttribute('href'))->toBe('#demo')
        ->and($document->querySelectorAll('main h1'))->toHaveCount(1);
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('mounts the demo\'s embed in the demo section, the script from the demo\'s origin and the embed\'s mount element, under its sentence and beside a link to the demo\'s own page in the page\'s language', function (SiteLanguage $language, string $path) {
    $urls = app(TenantUrls::class);
    $demo = siteDemoSlug();
    $document = homeDocument($this, $language);
    $section = $document->querySelector('main > section.site-home-demo');
    $mounts = $document->querySelectorAll('.kr-booking');
    $mount = $section?->querySelector('.kr-booking');
    $scripts = [];

    foreach ($document->querySelectorAll('script') as $script) {
        $scripts[] = [(string) $script->getAttribute('src'), $script->hasAttribute('async'), $script->closest('section')?->getAttribute('id')];
    }

    expect($urls->embedScript($demo))->toBe($urls->origin($demo).'/embed.js')
        ->and($urls->origin($demo))->not->toBe($urls->central(''))
        ->and(siteTexts($document, 'main .site-home-demo h2'))->toBe([siteSentence('home.demo.heading', $language)])
        ->and(siteTexts($document, 'main .site-home-demo .site-home-demo-body'))->toBe([siteSentence('home.demo.body', $language)])
        // The mount element, the page's one, with no data attribute: book mode, nothing
        // preselected, no channel. Its one child is the noscript sentence, which the React root
        // replaces on its first render.
        ->and($mounts)->toHaveCount(1)
        ->and($mount?->tagName)->toBe('DIV')
        ->and($mount?->getAttribute('class'))->toBe('kr-booking')
        ->and(array_map(fn (Attr $attribute): string => $attribute->name, iterator_to_array($mount->attributes ?? [], false)))->toBe(['class'])
        ->and($mount?->childNodes)->toHaveCount(1)
        ->and($mount?->firstElementChild?->tagName)->toBe('NOSCRIPT')
        ->and(trim((string) $mount?->textContent))->toBe(siteSentence('home.demo.noscript', $language))
        // The page's one script, the embed's from the demo's origin, async, in the section after
        // the mount, as the snippet a tenant pastes has it (TenantUrls::embedSnippet).
        ->and($scripts)->toBe([[$urls->embedScript($demo), true, 'demo']])
        ->and($mount?->nextElementSibling?->tagName)->toBe('SCRIPT')
        ->and(siteTexts($document, 'main .site-home-demo a.site-home-demo-page'))->toBe([siteSentence('home.demo.page', $language)])
        // The hosted page in the page's language: the bare path, the Greek demo's default, from
        // /el, and the /en path from the English home.
        ->and($section?->querySelector('a.site-home-demo-page')?->getAttribute('href'))->toBe($urls->origin($demo).$path);
})->with([
    'English' => [SiteLanguage::English, '/en'],
    'Greek' => [SiteLanguage::Greek, '/'],
]);

it('links the six verticals from its strip, each in the page\'s language and labelled from site.php, in Vertical\'s order', function (SiteLanguage $language) {
    $urls = app(TenantUrls::class);
    $document = homeDocument($this, $language);
    $links = [];

    foreach ($document->querySelectorAll('main .site-home-verticals li a') as $anchor) {
        $links[] = [(string) $anchor->getAttribute('href'), trim((string) $anchor->textContent)];
    }

    expect(siteTexts($document, 'main .site-home-verticals h2'))->toBe([siteSentence('home.verticals.heading', $language)])
        ->and($links)->toBe(array_map(fn (Vertical $vertical): array => [
            $urls->central($language->uri('/for/'.$vertical->value)),
            siteSentence('site.pages.vertical.'.$vertical->value, $language),
        ], Vertical::cases()));
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('links every signup action to the form in the page\'s language through the one helper, the Greek form under /el now its route exists', function () {
    $urls = app(TenantUrls::class);
    $hrefs = fn (SiteLanguage $language): array => array_map(
        fn (Element $action): string => (string) $action->getAttribute('href'),
        iterator_to_array(homeDocument($this, $language)->querySelectorAll('main a.site-home-signup'), false),
    );

    expect(Route::has('el.signup'))->toBeTrue()
        ->and($hrefs(SiteLanguage::English))->toBe(array_fill(0, 3, $urls->central('/signup')))
        ->and($hrefs(SiteLanguage::Greek))->toBe(array_fill(0, 3, $urls->central('/el/signup')));
});
