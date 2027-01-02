<?php

use App\Site\DomainPrice;
use App\Site\SiteLanguage;
use App\Site\SitePages;
use App\Tenancy\TenantUrls;

/*
 * The site's banners: one partial in three sizes over the three messages of banners.php. Each page
 * that carries one is read as served for its title, its sentence, with the domain's price the
 * configuration's, and where its action leads.
 */

beforeEach(fn () => $this->withoutVite());

it('carries its banners in the page\'s language, each leading where its action says: {0}', function (string $path, string $banners, SiteLanguage $language) {
    $pages = app(SitePages::class);
    $document = siteDocument($this->get(app(TenantUrls::class)->central($language->uri($path)))->assertOk());
    $price = ['price' => app(DomainPrice::class)->in($language)['full']];
    $leads = ['site' => $pages->signup($language), 'domain' => $pages->url(SitePages::PRICING, $language), 'own_site' => $pages->url(SitePages::CONTACT, $language)];
    $read = [];

    foreach ($document->querySelectorAll('main .site-banner') as $banner) {
        $read[] = [
            $banner->getAttribute('data-banner'),
            trim((string) $banner->querySelector('h2')?->textContent),
            trim((string) $banner->querySelector('h2 + p')?->textContent),
            $banner->querySelector('a')?->getAttribute('href'),
        ];
    }

    expect($read)->toBe(array_map(fn (string $message): array => [
        $message,
        siteSentence('banners.'.$message.'.title', $language),
        siteSentence('banners.'.$message.'.body', $language, $price),
        $leads[$message],
    ], explode(' ', $banners)));
})->with([
    'the features' => ['/features', 'site own_site'],
    'the pricing' => ['/pricing', 'own_site'],
    'the FAQ' => ['/faq', 'domain'],
    'a vertical' => ['/for/nails', 'site'],
])->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('says a message in one line on the strip, with no picture', function (string $message, SiteLanguage $language) {
    app()->setLocale($language->value);
    $price = app(DomainPrice::class)->in($language);
    $strip = $this->view('site.partials.banner', ['message' => $message, 'size' => 'strip', 'href' => '/somewhere', 'price' => $price]);

    $strip->assertSee(siteSentence('banners.'.$message.'.short', $language, ['price' => $price['full']]))
        ->assertSee(siteSentence('banners.'.$message.'.action', $language))
        ->assertDontSee('<img', false);
})->with(['site', 'domain', 'own_site'])->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);
