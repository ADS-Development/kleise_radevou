<?php

use App\Tenancy\TenantUrls;
use Database\Seeders\DemoTenantsSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Browser\Support\Flow;
use Tests\Browser\Support\FlowScripts;

/*
 * A booking made whole on a business's own domain: the visitor opens the subdomain, is taken to
 * the domain, books there, and the address bar still says the domain at the end, with the booking
 * counted as the page's own and not an embed's. www.lunahair.localhost stands in for a bought
 * domain, since a browser opens every name under localhost on this machine.
 */

beforeEach(function () {
    dropDemoSchemas();
    $this->seed(DemoTenantsSeeder::class);
});

afterEach(fn () => dropDemoSchemas());

it('books on the business\'s own domain and never leaves it', function () {
    DB::update("update tenants set own_domain_since = now() where slug = 'luna'");
    DB::insert("insert into own_domains (tenant_id, host, status) select id, 'www.lunahair.localhost', 'live' from tenants where slug = 'luna'");
    $domain = app(TenantUrls::class)->ownDomain('www.lunahair.localhost');
    $monday = Flow::day('Europe/Athens', 1);
    $start = Flow::start($monday, 14);

    $page = $this->visit(hostedPage('luna'))
        ->assertScript('location.origin', $domain)
        ->assertScript(FlowScripts::SETTLED, true)
        ->click('Haircut')
        ->click(Flow::said('estimate.continue'))
        ->assertScript(FlowScripts::STEP, 'staff')
        ->click(Flow::said('staff.any'))
        ->click(Flow::said('estimate.continue'))
        ->assertScript(FlowScripts::STEP, 'when');

    Flow::weekOf($page, $monday)
        ->click(sprintf('.kr-booking__day[value="%s"]', $monday->format('Y-m-d')))
        ->assertScript(FlowScripts::SETTLED, true)
        ->click(Flow::said('when.period.afternoon'))
        ->assertScript(sprintf("document.querySelector('.kr-booking__slot[value=\"%s\"]') !== null", $start), true)
        ->click(sprintf('.kr-booking__slot[value="%s"]', $start))
        ->assertScript(FlowScripts::STEP, 'details')
        ->type('customer_name', 'Casey Customer')
        ->type('customer_email', 'casey@example.com')
        ->click(Flow::said('estimate.continue'))
        ->assertScript(FlowScripts::stepReached('review'), true)
        ->click(Flow::said('review.confirm'))
        ->assertScript(FlowScripts::stepReached('done'), true)
        ->assertScript('location.origin', $domain);

    expect(DB::table('tenant_luna.bookings')->pluck('source')->all())->toBe(['hosted']);
});
