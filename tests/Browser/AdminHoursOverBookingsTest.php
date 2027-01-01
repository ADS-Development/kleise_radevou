<?php

use App\Http\HoursAnswered;
use App\Site\SiteLanguage;
use Database\Seeders\DemoTenantsSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Browser\Support\Admin;
use Tests\Support\LunaFixture;

/*
 * A day taken off on the Shifts screen over a booking already on it, in a real browser and in
 * Greek: the save lists the booking in the editor's place and says what each answer does, writes
 * nothing until one is given, and with Save and move it opens the list whose Move form hands the
 * booking to the other member. The booking is on next week's Wednesday, a day both members work.
 */

beforeEach(function () {
    dropDemoSchemas();
    $this->seed(DemoTenantsSeeder::class);
});

afterEach(fn () => dropDemoSchemas());

it('asks what becomes of the bookings of a day being taken off, and moves one to the member who works it', function () {
    $day = athensToday()->modify('monday next week')->modify('+2 days')->format('Y-m-d');
    $uuid = LunaFixture::booking('confirmed', start: $day.' 11:00');
    $elena = LunaFixture::id('staff', 'Elena Papadaki');
    $nikos = LunaFixture::id('staff', 'Nikos Georgiou');
    DB::table('users')->where('email', 'owner@luna.example')->update(['locale' => SiteLanguage::Greek->value]);
    $start = LunaFixture::at($day.' 11:00')->setTimezone(new DateTimeZone('UTC'))->format(DateTimeImmutable::RFC3339);
    $el = SiteLanguage::Greek->value;

    $page = Admin::signedIn($this, 'luna', Admin::owner('luna'))
        ->navigate(Admin::url('luna', '/shifts?week='.$day))
        ->click('.admin-shifts__row[data-staff="'.$elena.'"] .admin-shifts__cell[data-date="'.$day.'"] .admin-shifts__edit')
        ->click('.admin-shift-day__off')
        ->waitForText(trans('admin/shell.shared.hours.title', [], $el))
        ->assertSeeIn('.admin-inside__detail', trans_choice(HoursAnswered::OUTSIDE, 1, [], $el))
        ->assertCount('.admin-inside__row', 1)
        ->assertSeeIn('.admin-hours__note', trans('admin/shell.shared.hours.note', [], $el));

    expect(DB::table('tenant_luna.shift_overrides')->exists())->toBeFalse();

    $page->click('.admin-inside__move')
        ->waitForText(trans('admin/shell.shared.closure.to_move', [], $el))
        ->click('.admin-to-move__move')
        ->waitForText(trans('admin/bookings.move.time_help', [], $el))
        ->select('#move-staff-0', (string) $nikos)
        ->select('#move-time', $start);
    $page->click('.admin-move__save')
        ->waitForText(trans('admin/bookings.move.confirm.title', [], $el))
        ->click('.admin-move-confirm__confirm')
        ->waitForText(trans('admin/shell.shared.closure.moved', [], $el))
        ->click('.admin-to-move__done')
        ->assertMissing('.admin-to-move')
        ->assertMissing('.admin-shift-day')
        ->assertNoJavaScriptErrors();

    expect(DB::table('tenant_luna.shift_overrides')->where('staff_id', $elena)->value('date'))->toBe($day)
        ->and(DB::table('tenant_luna.booking_items')->join('tenant_luna.bookings', 'bookings.id', '=', 'booking_items.booking_id')->where('bookings.uuid', $uuid)->value('booking_items.staff_id'))->toBe($nikos);
});
