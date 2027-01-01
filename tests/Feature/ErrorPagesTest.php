<?php

use App\Http\ErrorReference;
use App\Models\User;
use App\Site\SiteLanguage;
use App\Tenancy\TenantUrls;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\SeamLog;

pest()->use(RefreshDatabase::class);

/*
 * The pages a person reads where a request ends in an error nothing else worded: on the shop's
 * host in the shop's language or the path's, naming the shop, with one button that leads on; the
 * code a failure of ours is known by, the same on the page and in the log; and the same pages on
 * a host that names no shop, on the central host and on the console's.
 */

beforeEach(function () {
    config(['app.debug' => false]);
    provisionTenant('luna', ['name' => 'Luna Hair Studio', 'ownerEmail' => 'owner@luna.example']);
    DB::table('tenants')->where('slug', 'luna')->update(['locale' => SiteLanguage::Greek->value]);
});

/**
 * Registers a route on the shops' hosts behind the tenant group's own middleware, which ends as the
 * test says.
 */
function errorPagesRoute(string $uri, Closure $action, string $name = 'hosted'): void
{
    $page = Route::getRoutes()->getByName($name);

    assert($page instanceof RegisteredRoute);

    Route::domain((string) $page->getDomain())->middleware($page->middleware())->match(['GET', 'POST'], $uri, $action);
}

/**
 * The page's language, name, heading, sentence, button and button's address.
 *
 * @param  TestResponse<Response>  $response
 * @return list<string|null>
 */
function errorPageRead(TestResponse $response): array
{
    $page = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $text = fn (string $selector): ?string => $page->querySelector($selector)?->textContent;

    return [$page->documentElement?->getAttribute('lang'), $text('.name'), $text('h1'), $text('h1 + p'), $text('a'), $page->querySelector('a')?->getAttribute('href')];
}

/**
 * @return list<string>
 */
function errorPageWords(SiteLanguage $language, string $name, string $title, string $sentence, string $label, string $href): array
{
    return [$language->value, $name, siteSentence('errors.'.$title, $language), siteSentence('errors.'.$sentence, $language), siteSentence('errors.actions.'.$label, $language), $href];
}

it('answers an address no page has in the shop\'s language, or the path\'s, naming the shop and leading back to its booking page', function (string $path, SiteLanguage $language, string $home) {
    $response = $this->get(tenantUrl('luna', $path))->assertNotFound();

    expect(errorPageRead($response))->toBe(errorPageWords($language, 'Luna Hair Studio', 'not_found.title', 'not_found.sentence', 'shop', tenantUrl('luna', $home)));
    $response->assertDontSee('class="reference"', false);
})->with([
    'the shop\'s own language' => ['/nowhere', SiteLanguage::Greek, '/'],
    'an English address' => ['/en/nowhere', SiteLanguage::English, '/en'],
    'a Greek address' => ['/el/nowhere', SiteLanguage::Greek, '/el'],
]);

it('speaks the signed-in user\'s language under the admin and leads back to it', function () {
    errorPagesRoute('/admin/_refused', fn () => abort(403));
    $owner = User::query()->where('email', 'owner@luna.example')->sole();
    $owner->forceFill(['locale' => SiteLanguage::English->value])->save();

    expect(errorPageRead($this->actingAs($owner)->post(tenantUrl('luna', '/admin/_refused'))->assertForbidden()))
        ->toBe(errorPageWords(SiteLanguage::English, 'Luna Hair Studio', 'forbidden.title', 'forbidden.sentence', 'admin', tenantUrl('luna', '/admin')));
});

it('opens the form\'s page again where it expired, and never an address of another site', function () {
    errorPagesRoute('/_form', fn () => abort(419));
    $form = tenantUrl('luna', '/my-bookings');

    expect(errorPageRead($this->post(tenantUrl('luna', '/_form'), [], ['Referer' => $form])->assertStatus(419)))
        ->toBe(errorPageWords(SiteLanguage::Greek, 'Luna Hair Studio', 'expired.title', 'expired.sentence', 'reopen', $form))
        ->and(errorPageRead($this->post(tenantUrl('luna', '/_form'), [], ['Referer' => 'https://elsewhere.example/'])))
        ->toBe(errorPageWords(SiteLanguage::Greek, 'Luna Hair Studio', 'expired.title', 'expired.sentence', 'shop', tenantUrl('luna', '/')));
});

it('says a failure is ours, shows nothing of it, and names the code the log holds', function () {
    $log = new SeamLog;
    $this->app->instance(LoggerInterface::class, $log);
    $this->app->instance('log', $log);
    errorPagesRoute('/_throws', fn () => throw new RuntimeException('postgres://secret'));

    $response = $this->get(tenantUrl('luna', '/_throws'))->assertStatus(500)->assertDontSee('secret')->assertDontSee('RuntimeException');
    $code = app(ErrorReference::class)->code();

    expect(errorPageRead($response))->toBe(errorPageWords(SiteLanguage::Greek, 'Luna Hair Studio', 'failure.title', 'failure.sentence', 'retry', tenantUrl('luna', '/_throws')))
        ->and($code)->toMatch('/\A['.ErrorReference::ALPHABET.']{'.ErrorReference::LENGTH.'}\z/')
        ->and(collect($log->records)->pluck('context.reference')->filter()->all())->toBe([$code]);
    $response->assertSee(siteSentence('errors.reference', SiteLanguage::Greek, ['code' => $code]));
});

it('says it does not know whether what was sent was done, and offers no blind repeat of it', function () {
    Exceptions::fake();
    errorPagesRoute('/_throws', fn () => throw new RuntimeException('a fault'));

    expect(errorPageRead($this->post(tenantUrl('luna', '/_throws'))->assertStatus(500)))
        ->toBe(errorPageWords(SiteLanguage::Greek, 'Luna Hair Studio', 'failure.title', 'failure.unsure', 'shop', tenantUrl('luna', '/')));
});

it('words every other status, a 4xx as a refusal and a 5xx as our failure', function (int $status, string $kind) {
    errorPagesRoute('/_ends', fn () => abort($status));

    expect(errorPageRead($this->get(tenantUrl('luna', '/_ends'))->assertStatus($status))[2])->toBe(siteSentence('errors.'.$kind.'.title', SiteLanguage::Greek));
})->with([
    [400, 'refused'], [401, 'refused'], [402, 'refused'], [405, 'not_found'], [409, 'refused'], [429, 'too_many'], [500, 'failure'], [502, 'failure'], [503, 'unavailable'],
]);

it('still answers when the database does not, in Greek or the path\'s language, under the platform\'s name', function (string $path, SiteLanguage $language) {
    Exceptions::fake();
    $settled = DB::connection()->getPdo();
    DB::connection()->setPdo(fn () => throw new PDOException('no connection'))->setReadPdo(null);

    try {
        $response = $this->get(tenantUrl('luna', $path));
    } finally {
        DB::connection()->setPdo($settled)->setReadPdo($settled);
    }

    $response->assertStatus(500);
    expect(array_slice(errorPageRead($response), 0, 4))->toBe([$language->value, siteName(), siteSentence('errors.failure.title', $language), siteSentence('errors.failure.sentence', $language)]);
})->with([['/', SiteLanguage::Greek], ['/en', SiteLanguage::English]]);

it('names no shop on a host that names none, and leads to the platform\'s home', function () {
    expect(errorPageRead($this->get(tenantUrl('nobody', '/'))->assertNotFound()))
        ->toBe(errorPageWords(SiteLanguage::Greek, siteName(), 'not_found.title', 'not_found.sentence', 'home', app(TenantUrls::class)->central('/el')));
});

it('follows the path\'s language on the central host and speaks English on the console\'s', function () {
    expect(errorPageRead($this->post(centralUrl('/el/pricing'))->assertStatus(405)))
        ->toBe(errorPageWords(SiteLanguage::Greek, siteName(), 'not_found.title', 'not_found.sentence', 'home', app(TenantUrls::class)->central('/el')))
        ->and(errorPageRead($this->post(app(TenantUrls::class)->console('/nowhere')))[0])->toBe('en');
});

it('keeps every heading within five words, in both languages', function (SiteLanguage $language) {
    foreach (['not_found', 'expired', 'forbidden', 'too_many', 'refused', 'unavailable', 'failure'] as $kind) {
        expect(count(explode(' ', siteSentence('errors.'.$kind.'.title', $language))))->toBeLessThanOrEqual(5);
    }
})->with(SiteLanguage::cases());
