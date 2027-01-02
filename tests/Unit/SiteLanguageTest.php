<?php

use App\Site\SiteLanguage;

/*
 * The site's two languages: Greek at the root and English under /en, the same path segments in
 * both, the Greek route named with the prefix el. Pure: a path and a name in, a path and a name
 * out, and nothing read from a request or the router.
 */

it('spells a page path in each language: the Greek one as it is, the English one under /en, {uri}', function (string $uri, string $english) {
    expect(SiteLanguage::Greek->uri($uri))->toBe($uri)
        ->and(SiteLanguage::English->uri($uri))->toBe($english);
})->with([
    'the home' => ['/', '/en'],
    'a page' => ['/pricing', '/en/pricing'],
    'a page with a parameter' => ['/for/{vertical}', '/en/for/{vertical}'],
]);

it('names a route in each language: the English name as it is, the Greek one with the prefix el.', function () {
    expect(SiteLanguage::English->routeName('site.home'))->toBe('site.home')
        ->and(SiteLanguage::Greek->routeName('site.home'))->toBe('el.site.home')
        ->and(SiteLanguage::Greek->routeName('signup'))->toBe('el.signup');
});

it('reads the language back from a route name and strips it to the page\'s own name', function (string $name, SiteLanguage $language, string $page) {
    expect(SiteLanguage::ofRouteName($name))->toBe($language)
        ->and(SiteLanguage::pageOf($name))->toBe($page);
})->with([
    'the English home' => ['site.home', SiteLanguage::English, 'site.home'],
    'the Greek home' => ['el.site.home', SiteLanguage::Greek, 'site.home'],
    'the Greek signup' => ['el.signup', SiteLanguage::Greek, 'signup'],
    'a name merely starting with el' => ['element', SiteLanguage::English, 'element'],
]);

it('reads the language from a request path by its first segment alone, {path}', function (string $path, SiteLanguage $language) {
    expect(SiteLanguage::ofPath($path))->toBe($language);
})->with([
    'the root' => ['/', SiteLanguage::Greek],
    'a Greek path' => ['pricing/nowhere', SiteLanguage::Greek],
    'the English home' => ['en', SiteLanguage::English],
    'an English path' => ['en/nowhere', SiteLanguage::English],
    'a segment merely starting with en' => ['entry', SiteLanguage::Greek],
    'en further down' => ['for/en', SiteLanguage::Greek],
]);

it('names the other language, the one the switch links to', function () {
    expect(SiteLanguage::English->other())->toBe(SiteLanguage::Greek)
        ->and(SiteLanguage::Greek->other())->toBe(SiteLanguage::English);
});
