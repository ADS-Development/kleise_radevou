<?php

use App\Site\SiteLanguage;
use Database\Seeders\DemoTenantsSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Browser\Support\Admin;
use Tests\Support\LunaFixture;

/*
 * An owner who serves customers beside a team, in a real browser and in Greek: the business's own
 * row says it takes no bookings, on the list and on its page, and what to do, the new member's form fills in the owner from the
 * account they are signed in with, and the service only the business's row performs says on the
 * list that nobody does, until the owner is picked for it.
 */

beforeEach(function () {
    dropDemoSchemas();
    $this->seed(DemoTenantsSeeder::class);
});

afterEach(fn () => dropDemoSchemas());

it('lets an owner add themselves as a member with the account they have, and pick themselves for the service nobody was doing', function () {
    $el = SiteLanguage::Greek->value;
    $owner = DB::table('users')->where('email', 'owner@luna.example')->sole();
    DB::table('users')->where('email', 'owner@luna.example')->update(['locale' => $el]);
    $business = DB::table('tenant_luna.staff')->where('is_implicit', true)->value('id');
    assert(is_int($business) && is_string($owner->name));
    $trial = LunaFixture::id('services', 'Bridal trial');
    DB::table('tenant_luna.service_staff')->where('service_id', $trial)->delete();
    DB::table('tenant_luna.service_staff')->insert(['service_id' => $trial, 'staff_id' => $business]);

    $page = Admin::signedIn($this, 'luna', Admin::owner('luna'))
        ->navigate(Admin::url('luna', '/staff'))
        ->assertSeeIn('.admin-staff__business', trans('admin/staff.table.business', [], $el))
        ->assertSee(trans('admin/staff.statuses.aside', [], $el))
        ->navigate(Admin::url('luna', '/staff/'.$business))
        ->assertSeeIn('.admin-staff-aside', trans('admin/staff.form.implicit_aside', [], $el))
        ->navigate(Admin::url('luna', '/staff/new'))
        ->assertSeeIn('.admin-staff-me', trans('admin/staff.form.me_ask', [], $el));
    $page->click('.admin-staff-me__add')
        ->assertValue('#staff-name', $owner->name)
        ->assertValue('#staff-email', 'owner@luna.example')
        ->assertMissing('.admin-staff-me')
        ->click('.admin-staff-save')
        ->waitForText(trans('admin/staff.flashes.created', [], $el));
    $me = DB::table('tenant_luna.staff')->where('user_id', $owner->id)->value('id');
    assert(is_int($me));

    $page->navigate(Admin::url('luna', '/services'))
        ->assertCount('.admin-services__nobody', 1)
        ->assertSeeIn('.admin-services__nobody', trans('admin/services.table.nobody', [], $el))
        ->navigate(Admin::url('luna', '/services/'.$trial))
        ->assertMissing('#service-staff-'.$business)
        ->click('#service-staff-'.$me)
        ->click('.admin-service-save')
        ->waitForText(trans('admin/services.flashes.saved', [], $el))
        ->navigate(Admin::url('luna', '/services'))
        ->assertMissing('.admin-services__nobody')
        ->assertNoJavaScriptErrors();

    expect(DB::table('tenant_luna.service_staff')->where('service_id', $trial)->orderBy('staff_id')->pluck('staff_id')->all())->toContain($me)
        ->and(DB::table('users')->where('id', $owner->id)->value('role'))->toBe($owner->role);
});
