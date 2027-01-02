<?php

use App\Site\DomainPrice;
use App\Site\SiteLanguage;
use App\Site\SitePages;
use App\Tenancy\TenantUrls;
use Dom\HTMLDocument;
use Tests\TestCase;

/*
 * The pricing page, as served and read with no script run: the whole product at nought beside the
 * one thing with a price, a shop's own domain, its amount config/site.php's, formatted in the
 * page's language, with the words saying it is a month's price with VAT on top or inside, as the
 * configuration says; what the free product includes; and the questions of
 * pricing.php answered.
 *
 * The page's head and its h1 are CentralSurfaceTest's walk. A Greek sentence is read through the
 * translator with the locale named, never spelled here; an amount's euro sign and the no-break
 * space before it in Greek are escapes.
 */

beforeEach(fn () => $this->withoutVite());

/**
 * The pricing page in a language as served.
 */
function pricingDocument(TestCase $test, SiteLanguage $language): HTMLDocument
{
    $response = $test->get(app(TenantUrls::class)->central($language->uri('/pricing')));

    $response->assertOk()->assertViewIs('site.pricing');

    return siteDocument($response);
}

it('shows the whole product at nought with the signup action beside the domain\'s price a month, VAT on top', function (SiteLanguage $language, string $nothing, string $amount) {
    $document = pricingDocument($this, $language);

    expect(siteTexts($document, 'main .site-price-free .site-price-amount'))->toBe([$nothing])
        ->and(siteTexts($document, 'main .site-price-free h3'))->toBe([siteSentence('pricing.free.name', $language)])
        ->and($document->querySelector('main .site-price-free a.site-price-signup')?->getAttribute('href'))->toBe(app(SitePages::class)->signup($language))
        ->and(siteTexts($document, 'main .site-price-domain .site-price-amount'))->toBe([$amount])
        ->and(siteTexts($document, 'main .site-price-domain h3'))->toBe([siteSentence('pricing.domain.name', $language)])
        ->and(siteTexts($document, 'main .site-price-domain .site-price-period'))->toBe([siteSentence('pricing.period.excluded', $language)]);
})->with([
    'English' => [SiteLanguage::English, "\u{20AC}0", "\u{20AC}25"],
    'Greek' => [SiteLanguage::Greek, "0\u{A0}\u{20AC}", "25\u{A0}\u{20AC}"],
]);

it('says of VAT what the configuration says: {0}', function (string $vat, SiteLanguage $language) {
    config(['site.domain_price.vat' => $vat]);

    expect(siteTexts(pricingDocument($this, $language), 'main .site-price-domain .site-price-period'))->toBe([siteSentence('pricing.period.'.$vat, $language)]);
})->with(['excluded', 'included'])->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('spells an amount with cents in full and refuses a word about VAT it does not know', function () {
    config(['site.domain_price.minor' => 1990]);

    expect(app(DomainPrice::class)->in(SiteLanguage::English)['amount'])->toBe("\u{20AC}19.90")
        ->and(app(DomainPrice::class)->in(SiteLanguage::Greek)['amount'])->toBe("19,90\u{A0}\u{20AC}");

    config(['site.domain_price.vat' => 'perhaps']);

    expect(fn () => app(DomainPrice::class)->in(SiteLanguage::English))->toThrow(LogicException::class);
});

it('lists what the free product includes and answers the questions of pricing.php, each a heading over its answer, in the file\'s order', function (SiteLanguage $language) {
    $document = pricingDocument($this, $language);
    $items = siteCopyKeys('pricing.faq.items', $language);

    expect($items)->toBe(['free', 'commission', 'domain', 'stop'])
        ->and(siteTexts($document, 'main .site-pricing-lead'))->toBe([siteSentence('pricing.lead', $language)])
        ->and(siteTexts($document, 'main .site-pricing-includes li'))->toBe(siteSentences('pricing.includes.items', $language))
        ->and(siteTexts($document, 'main .site-pricing-faq-item h3'))->toBe(array_map(fn (string $item): string => siteSentence('pricing.faq.items.'.$item.'.question', $language), $items));

    foreach ($items as $item) {
        expect(siteTexts($document, 'main .site-pricing-faq-item#'.$item.' p'))->toBe(siteSentences('pricing.faq.items.'.$item.'.answer', $language), $item);
    }
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('agrees with the home, the features and the FAQ pages: the commission claim in the same sentence wherever the site makes it, and whether it stays free', function (SiteLanguage $language) {
    $claim = siteSentence('home.hero.claims.commission', $language);

    assert($claim !== '');

    expect(siteSentences('pricing.faq.items.commission.answer', $language)[0] ?? '')->toStartWith($claim)
        ->and(siteSentences('faq.items.commission.answer', $language)[0] ?? '')->toStartWith($claim)
        ->and(implode(' ', siteSentences('features.groups.payments.body', $language)))->toContain($claim)
        ->and(siteSentences('pricing.faq.items.free.answer', $language))->toBe(siteSentences('faq.items.free.answer', $language));
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('carries no form, no script and no control that hides an answer', function (SiteLanguage $language) {
    $document = pricingDocument($this, $language);

    expect($document->querySelectorAll('form'))->toHaveCount(0)
        ->and($document->querySelectorAll('script'))->toHaveCount(0)
        ->and($document->querySelectorAll('main details, main [hidden], main button'))->toHaveCount(0);
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('declares the formatter\'s intl extension in composer.json and the lock\'s platform block, so a host without it is refused at composer install and never answers 500', function () {
    $json = json_decode((string) file_get_contents(base_path('composer.json')), true);
    $lock = json_decode((string) file_get_contents(base_path('composer.lock')), true);

    expect(data_get($json, 'require.ext-intl'))->toBe('*')
        ->and(data_get($lock, 'platform.ext-intl'))->toBe('*');
});
