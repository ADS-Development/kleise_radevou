<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

pest()->use(RefreshDatabase::class);

/*
 * The own-domain offer on Home and on Page look: made to an owner whose business has no add-on,
 * where a domain can be connected, and closed for good from either screen.
 */

beforeEach(function () {
    $this->withoutVite();
    config(['own_domains.provider' => 'local']);
    seedDemo();
    DB::table('tenant_luna.settings')->where('id', 1)->update(['setup_finished_at' => DB::raw('now()')]);
});

/**
 * @return TestResponse<Response>
 */
function offerOn(TestCase $test, string $path): TestResponse
{
    return $test->actingAs(User::query()->where('email', 'owner@luna.example')->sole())->get(tenantUrl('luna', $path))->assertOk();
}

it('offers the add-on with its price and its words, and never again once closed', function (string $path) {
    offerOn($this, $path)->assertInertia(fn (AssertableInertia $page) => $page->where('domain_offer', config('own_domains.price'))->has('strings.domain.offer')->etc());

    $this->from(tenantUrl('luna', $path))->post(tenantUrl('luna', '/admin/settings/domain/offer/close'))->assertRedirect(tenantUrl('luna', $path));

    foreach (['/admin', '/admin/settings/page'] as $screen) {
        offerOn($this, $screen)->assertInertia(fn (AssertableInertia $page) => $page->missing('domain_offer')->missing('strings.domain')->etc());
    }
})->with(['/admin', '/admin/settings/page']);

it('makes no offer where there is nothing to sell or nobody to buy', function (Closure $change) {
    $change();

    offerOn($this, '/admin')->assertInertia(fn (AssertableInertia $page) => $page->missing('domain_offer')->etc());
    offerOn($this, '/admin/settings/page')->assertInertia(fn (AssertableInertia $page) => $page->missing('domain_offer')->etc());
})->with([
    'the add-on given free' => [fn () => DB::update('update tenants set own_domain_since = now()')],
    'the add-on bought and paid' => [fn () => DB::insert("insert into own_domain_subscriptions (tenant_id, entitled) select id, true from tenants where slug = 'luna'")],
    'no provider' => [fn () => config(['own_domains.provider' => ''])],
    'a manager' => [fn () => DB::table('users')->where('email', 'owner@luna.example')->update(['role' => 'manager'])],
]);

it('waits on Home until setup is over, so two banners never stand together', function () {
    DB::table('tenant_luna.settings')->where('id', 1)->update(['setup_finished_at' => null, 'setup_team_skipped_at' => null, 'setup_link_finished_at' => null, 'link_copied_at' => null]);

    offerOn($this, '/admin')->assertInertia(fn (AssertableInertia $page) => $page->has('setup')->missing('domain_offer')->etc());
});

it('names the price the site names', function () {
    expect(config()->integer('site.domain_price.minor'))->toBe(config()->integer('own_domains.price.amount'))
        ->and(config()->string('site.domain_price.currency'))->toBe(config()->string('own_domains.price.currency'));
});
