<?php

use App\Models\User;
use App\Tenancy\TenantUrls;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

pest()->use(RefreshDatabase::class);

/*
 * The Own domain screen as the owner of Luna presses it, over the provider of a copy on one
 * computer, which answers ready at once. What the checks themselves do is OwnDomainTest's.
 */

beforeEach(function () {
    $this->withoutVite();
    config(['own_domains.provider' => 'local']);
    seedDemo();
    DB::update('update tenants set own_domain_since = now()');
});

/**
 * @param  array<string, mixed>  $body
 * @return TestResponse<Response>
 */
function onOwnDomain(TestCase $test, string $method, string $path = '', array $body = [], string $slug = 'luna'): TestResponse
{
    return $test->actingAs(User::query()->where('email', 'owner@'.$slug.'.example')->sole())->json($method, tenantUrl($slug, '/admin/settings/domain'.$path), $body);
}

it('connects, shows, checks and disconnects a domain', function () {
    $target = DB::scalar("select 'connect-' || own_domain_key || '.' || ? from tenants where slug = 'luna'", [app(TenantUrls::class)->centralHost()]);
    onOwnDomain($this, 'POST', body: ['host' => ' https://LunaHair.gr/ '])->assertRedirect(tenantUrl('luna', '/admin/settings/domain'));
    $this->get(tenantUrl('luna', '/admin/settings/domain'))->assertInertia(fn (AssertableInertia $page) => $page->component('OwnDomain')
        ->where('price', ['amount' => 2500, 'currency' => 'EUR'])->where('bought', true)->where('open', true)->where('domain.host', 'www.lunahair.gr')->where('domain.domain', 'lunahair.gr')
        ->where('domain.status', 'live')->where('domain.record', ['name' => 'www', 'target' => $target])->etc());
    onOwnDomain($this, 'POST', '/check')->assertRedirect()->assertSessionHas('flash.message', __('admin/domain.flashes.live'));
    onOwnDomain($this, 'DELETE')->assertRedirect()->assertSessionHas('flash.message', __('admin/domain.flashes.removed'));
    $this->get(tenantUrl('luna', '/admin/settings/domain'))->assertInertia(fn (AssertableInertia $page) => $page->where('domain', null)->etc());
    // Nothing left to check or to disconnect is no error.
    onOwnDomain($this, 'POST', '/check')->assertRedirect();
    onOwnDomain($this, 'DELETE')->assertRedirect();
});

it('says in one sentence why a domain is not connected', function () {
    onOwnDomain($this, 'POST', body: ['host' => 'nonsense'])->assertBadRequest()->assertSee(__('admin/domain.validation.host'));
    onOwnDomain($this, 'POST')->assertBadRequest();
    onOwnDomain($this, 'POST', body: ['host' => 'lunahair.gr']);
    onOwnDomain($this, 'POST', body: ['host' => 'other.gr'])->assertConflict()->assertJsonPath('code', 'domain_holds_one');
    onOwnDomain($this, 'POST', body: ['host' => 'www.lunahair.gr'], slug: 'pier')->assertConflict()
        ->assertJsonPath('code', 'domain_taken')->assertJsonPath('data.detail', __('admin/domain.refusals.taken'));
    DB::update('update tenants set own_domain_since = null');
    onOwnDomain($this, 'POST', body: ['host' => 'pier.gr'], slug: 'pier')->assertConflict()->assertJsonPath('code', 'domain_not_bought');
});

it('connects nothing where the deployment names no provider', function () {
    config(['own_domains.provider' => '']);
    onOwnDomain($this, 'POST', body: ['host' => 'lunahair.gr'])->assertConflict()->assertJsonPath('code', 'domain_closed');
});

it('is the settings\' alone', function () {
    DB::table('users')->where('email', 'owner@luna.example')->update(['role' => 'staff']);
    onOwnDomain($this, 'GET')->assertForbidden();
    onOwnDomain($this, 'POST', body: ['host' => 'lunahair.gr'])->assertForbidden();
});
