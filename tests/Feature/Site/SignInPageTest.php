<?php

use App\Site\SiteLanguage;
use App\Site\SitePages;
use App\Tenancy\TenantUrls;

/*
 * The sign-in page: one field for the address of a shop's page, read however a person copies it,
 * and the way from there to that shop's own sign-in form. An address no shop answers at, or none,
 * shows the page again with what to do and the typing kept; nothing typed leads anywhere but to a
 * shop of the platform.
 */

beforeEach(fn () => $this->withoutVite());

it('leads to the shop\'s own sign-in form from its label, its host or a link to any page of it: {0}', function (string $typed) {
    provisionTenant('luna');
    $urls = app(TenantUrls::class);

    $this->get($urls->central('/en/sign-in').'?'.http_build_query(['address' => str_replace('HOST', $urls->centralHost(), $typed)]))
        ->assertRedirect(tenantUrl('luna', '/admin/login'));
})->with(['luna', ' Luna ', 'luna.HOST', 'https://luna.HOST', 'http://luna.HOST/el?service=4', 'https://luna.HOST/admin/login#top']);

it('shows the page again with what to do and the typing kept where no shop answers: {0}', function (string $typed, string $problem, SiteLanguage $language) {
    $response = $this->get(app(TenantUrls::class)->central($language->uri('/sign-in')).'?'.http_build_query(['address' => $typed]));
    $document = siteDocument($response->assertOk()->assertViewIs('site.sign-in'));

    expect(siteTexts($document, 'main [role="alert"] p'))->toBe([
        siteSentence('sign-in.errors.'.$problem.'.title', $language),
        siteSentence('sign-in.errors.'.$problem.'.body', $language),
    ])
        ->and($document->querySelector('main input[name="address"]')?->getAttribute('value'))->toBe(trim($typed))
        ->and($document->querySelector('main input[name="address"]')?->getAttribute('aria-invalid'))->toBe('true');
})->with([
    'nothing' => [' ', 'empty'],
    'an address nobody has' => ['nobody', 'unknown'],
    'another site' => ['https://luna.example.com/admin', 'unknown'],
    'no address at all' => ['"><script>', 'unknown'],
])->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);

it('asks with a plain form, no error before anything is typed, beside the signup and the way to us', function (SiteLanguage $language) {
    $pages = app(SitePages::class);
    $document = siteDocument($this->get(app(TenantUrls::class)->central($language->uri('/sign-in')))->assertOk());
    $form = $document->querySelector('main form');
    $links = array_map(fn ($link): string => (string) $link->getAttribute('href'), iterator_to_array($document->querySelectorAll('main a'), false));

    expect($form?->getAttribute('method'))->toBe('get')
        ->and($form?->getAttribute('action'))->toBe($pages->url(SitePages::SIGNIN, $language))
        ->and($document->querySelectorAll('main [role="alert"]'))->toHaveCount(0)
        ->and($links)->toBe([$pages->signup($language), $pages->url('site.contact', $language)])
        ->and($document->querySelector('header a.site-signin')?->getAttribute('href'))->toBe($pages->url(SitePages::SIGNIN, $language))
        ->and($document->querySelector('header a.site-signup')?->getAttribute('href'))->toBe($pages->signup($language));
})->with([
    'English' => [SiteLanguage::English],
    'Greek' => [SiteLanguage::Greek],
]);
