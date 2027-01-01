<?php

use App\Http\Controllers\Admin\StaffController;
use App\Site\SiteLanguage;
use Database\Seeders\DemoTenantsSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Browser\Support\Admin;
use Tests\Support\LunaFixture;

/*
 * A member deactivated from their own page while a booking is still with them, in a real browser
 * and in Greek: the save opens the dialog that lists the booking and says what each answer does;
 * handing it over deactivates the member and opens the list, whose Move form already stands on
 * the member who can take it, never offers the one who left, and moves it; the calendar is then
 * clear of her. The booking is on a coming Wednesday, a day both members work.
 */

beforeEach(function () {
    dropDemoSchemas();
    $this->seed(DemoTenantsSeeder::class);
});

afterEach(fn () => dropDemoSchemas());

it('asks what becomes of the bookings of a member being deactivated, and hands one over to the member who can take it', function () {
    $today = athensToday();
    $day = $today->add(new DateInterval('P'.((3 - (int) $today->format('N') + 7) % 7 ?: 7).'D'))->format('Y-m-d');
    $uuid = LunaFixture::booking('confirmed', start: $day.' 11:00');
    $elena = LunaFixture::id('staff', 'Elena Papadaki');
    $nikos = LunaFixture::id('staff', 'Nikos Georgiou');
    DB::table('users')->where('email', 'owner@luna.example')->update(['locale' => SiteLanguage::Greek->value]);
    $start = LunaFixture::at($day.' 11:00')->setTimezone(new DateTimeZone('UTC'))->format(DateTimeImmutable::RFC3339);
    $el = SiteLanguage::Greek->value;

    $page = Admin::signedIn($this, 'luna', Admin::owner('luna'))
        ->navigate(Admin::url('luna', '/staff/'.$elena))
        ->select('#staff-status', 'inactive')
        ->click('.admin-staff-save')
        ->waitForText(trans('admin/shell.shared.deactivation.title', [], $el))
        ->assertSeeIn('.admin-inside__detail', trans_choice(StaffController::HOLDS, 1, [], $el))
        ->assertCount('.admin-inside__row', 1)
        ->assertSeeIn('.admin-deactivation__note', trans('admin/shell.shared.deactivation.note', [], $el));

    expect(DB::table('tenant_luna.staff')->where('id', $elena)->value('status'))->toBe('active');

    $page->click('.admin-inside__move')
        ->waitForText(trans('admin/shell.shared.closure.to_move', [], $el))
        ->click('.admin-to-move__move')
        ->waitForText(trans('admin/bookings.move.time_help', [], $el))
        ->assertValue('#move-staff-0', (string) $nikos)
        ->assertMissing('#move-staff-0 option[value="'.$elena.'"]')
        ->select('#move-time', $start);
    $page->click('.admin-move__save')
        ->waitForText(trans('admin/bookings.move.confirm.title', [], $el))
        ->click('.admin-move-confirm__confirm')
        ->waitForText(trans('admin/shell.shared.closure.moved', [], $el))
        ->click('.admin-to-move__done')
        ->assertMissing('.admin-to-move')
        ->assertNoJavaScriptErrors();

    expect(DB::table('tenant_luna.staff')->where('id', $elena)->value('status'))->toBe('inactive')
        ->and(DB::table('tenant_luna.booking_items')->join('tenant_luna.bookings', 'bookings.id', '=', 'booking_items.booking_id')->where('bookings.uuid', $uuid)->value('booking_items.staff_id'))->toBe($nikos);
});
