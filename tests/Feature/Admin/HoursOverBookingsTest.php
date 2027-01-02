<?php

use App\Application\Clock;
use App\Http\BookingsAnswered;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShiftsController;
use App\Http\HoursAnswered;
use App\Infrastructure\Cache\StaffDayMaskCache;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FixedClock;
use Tests\Support\LunaFixture;
use Tests\Support\WeeklyHours;
use Tests\TestCase;

/*
 * Hours changed over bookings they no longer hold, over luna's real rows: a pattern, one date, a
 * date going back to the pattern and the business's opening hours each write nothing and answer
 * 409 bookings_inside with the bookings they would leave outside, and are written only with a
 * choice over exactly those.
 *
 * The cancel enters the transaction runner, so the file truncates rather than wrapping each test
 * in a transaction. Elena works Monday to Friday, 09:00 to 13:00 and 14:00 to 18:00; 2026-11-03
 * is a Tuesday, the fixture's bookings are hers, 45 minutes from the hour named, and the clock
 * stands on the Monday before at 08:00 Athens.
 */

pest()->use(DatabaseTruncation::class);

beforeEach(function () {
    $this->withoutVite();
    dropDemoSchemas();
    seedDemo();
    app()->instance(StaffDayMaskCache::class, coldMaskCache());
    app()->instance(Clock::class, FixedClock::at('2026-11-02 06:00:00'));
    settingsOf('luna')->update(['reminder_lead_hours' => 0]);
    seamTransport()->flush();
});

afterEach(function () {
    dropDemoSchemas();
    DB::table('users')->delete();
    DB::table('tenants')->delete();
});

/**
 * One write of hours as luna's owner sends it from the Shifts screen.
 *
 * @param  array<string, mixed>  $body
 * @return TestResponse<Response>
 */
function hobWrite(TestCase $test, string $path, array $body = [], string $method = 'PUT'): TestResponse
{
    return $test->actingAs(User::query()->where('email', 'owner@luna.example')->sole())
        ->from(tenantUrl('luna', '/admin/shifts'))
        ->json($method, tenantUrl('luna', $path), $body, ['X-Inertia' => 'true']);
}

/**
 * Elena's pattern as the editor sends it: the weekdays given, each with the windows given.
 *
 * @param  list<int>  $weekdays
 * @param  list<array{string, string}>  $windows
 * @param  array<string, mixed>  $more
 * @return TestResponse<Response>
 */
function hobPattern(TestCase $test, array $weekdays, array $windows = [['09:00', '18:00']], array $more = []): TestResponse
{
    $week = [];

    foreach ($weekdays as $weekday) {
        foreach ($windows as [$start, $end]) {
            $week[] = ['weekday' => $weekday, 'start' => $start, 'end' => $end];
        }
    }

    return hobWrite($test, '/admin/shifts/'.hobElena().'/pattern', ['cadence_weeks' => 1, 'starts_on' => '2026-11-02', 'ends_on' => null, 'windows' => $week, ...$more]);
}

/**
 * One date of Elena's, as the day editor sends it.
 *
 * @param  list<array{start: string, end: string}>  $windows
 * @param  array<string, mixed>  $more
 * @return TestResponse<Response>
 */
function hobDay(TestCase $test, string $date, array $windows, array $more = []): TestResponse
{
    return hobWrite($test, '/admin/shifts/'.hobElena().'/days/'.$date, ['windows' => $windows, ...$more]);
}

function hobElena(): int
{
    return LunaFixture::id('staff', 'Elena Papadaki');
}

/**
 * The bookings a refusal listed, each as the next save names it back.
 *
 * @param  TestResponse<Response>  $response
 * @return list<array{uuid: string, status: string}>
 */
function hobSeen(TestResponse $response): array
{
    $response->assertStatus(409)->assertJsonPath('code', BookingsAnswered::CODE);
    $seen = [];

    foreach ((array) $response->json('data.bookings') as $booking) {
        assert(is_array($booking) && is_string($booking['uuid']) && is_string($booking['status']));
        $seen[] = ['uuid' => $booking['uuid'], 'status' => $booking['status']];
    }

    return $seen;
}

/**
 * @param  TestResponse<Response>  $response
 * @return list<string>
 */
function hobListed(TestResponse $response): array
{
    return array_column(hobSeen($response), 'uuid');
}

function hobStatus(string $uuid): mixed
{
    return DB::table('tenant_luna.bookings')->where('uuid', $uuid)->value('status');
}

function hobStoredPattern(): mixed
{
    return DB::table('tenant_luna.shift_patterns')->where('staff_id', hobElena())->value('windows');
}

it('writes no pattern that drops a weekday with bookings, however far ahead, and answers them soonest first with the count and the choices', function () {
    $later = LunaFixture::booking('confirmed', start: '2027-06-08 11:00');
    $sooner = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    LunaFixture::booking('confirmed', start: '2026-11-04 11:00');
    LunaFixture::booking('cancelled', start: '2026-11-10 11:00');
    $stored = hobStoredPattern();

    $refused = hobPattern($this, [1, 3, 4, 5])
        ->assertJsonPath('data.detail', adminChoice(HoursAnswered::OUTSIDE, 2))
        ->assertJsonPath('data.count', 2)
        ->assertJsonPath('data.changed', false)
        ->assertJsonPath('data.choices', ['keep', 'move', 'cancel'])
        ->assertJsonPath('data.bookings.0.customer_name', LunaFixture::CUSTOMER_NAME);

    expect(hobListed($refused))->toBe([$sooner, $later])
        ->and(hobStoredPattern())->toBe($stored);
});

it('asks nothing where the hours still hold every booking, where a booking is over or another member\'s, and where the hours never held it', function () {
    LunaFixture::booking('confirmed', start: '2026-11-02 07:00');
    LunaFixture::booking('confirmed', start: '2026-11-03 20:00');
    LunaFixture::booking('confirmed', start: '2026-11-04 11:00');
    $nikos = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    DB::table('tenant_luna.booking_items')->where('booking_id', DB::table('tenant_luna.bookings')->where('uuid', $nikos)->value('id'))->update(['staff_id' => LunaFixture::id('staff', 'Nikos Georgiou')]);

    hobPattern($this, [1, 3, 4, 5])->assertRedirect()->assertSessionHas('flash', ['kind' => 'success', 'message' => adminLine(ShiftsController::PATTERN_SAVED)]);
});

it('counts a booking cut in part, and holds one across two windows that touch', function () {
    $uuid = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');

    hobDay($this, '2026-11-03', [['start' => '09:00', 'end' => '11:15'], ['start' => '11:15', 'end' => '18:00']])->assertRedirect();

    expect(hobListed(hobDay($this, '2026-11-03', [['start' => '09:00', 'end' => '11:30']])))->toBe([$uuid])
        ->and(hobListed(hobDay($this, '2026-11-03', [['start' => '11:15', 'end' => '18:00']])))->toBe([$uuid]);
});

it('asks over one date for that date alone, and over a date going back to the pattern for what the pattern does not hold', function () {
    $tuesday = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    $saturday = LunaFixture::booking('confirmed', start: '2026-11-07 11:00');
    LunaFixture::booking('confirmed', start: '2026-11-10 11:00');
    $path = '/admin/shifts/'.hobElena().'/days/2026-11-07';

    expect(hobListed(hobDay($this, '2026-11-03', [])))->toBe([$tuesday])
        ->and(DB::table('tenant_luna.shift_overrides')->exists())->toBeFalse();

    hobDay($this, '2026-11-07', [['start' => '10:00', 'end' => '14:00']])->assertRedirect();
    $seen = hobSeen(hobWrite($this, $path, method: 'DELETE'));

    expect($seen)->toBe([['uuid' => $saturday, 'status' => 'confirmed']])
        ->and(DB::table('tenant_luna.shift_overrides')->count())->toBe(1);

    hobWrite($this, $path, ['choice' => 'keep', 'seen' => $seen], 'DELETE')
        ->assertRedirect()->assertSessionHas('flash', ['kind' => 'success', 'message' => adminLine(ShiftsController::DAY_RESET)]);

    expect(DB::table('tenant_luna.shift_overrides')->exists())->toBeFalse();
});

it('leaves out a date whose own hours still hold the booking, lists the weeks a longer repeat skips and the dates past the pattern\'s end', function () {
    LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    $skipped = LunaFixture::booking('confirmed', start: '2026-11-10 11:00');
    LunaFixture::booking('confirmed', start: '2026-11-17 11:00');
    LunaFixture::booking('confirmed', start: '2026-11-24 11:00');
    $ended = LunaFixture::booking('confirmed', start: '2026-12-15 11:00');
    hobDay($this, '2026-11-24', [['start' => '10:00', 'end' => '14:00']])->assertRedirect();

    expect(hobListed(hobPattern($this, [2], more: ['cadence_weeks' => 2, 'ends_on' => '2026-12-06'])))->toBe([$skipped, $ended]);
});

it('compares on the shop\'s own clock on both sides of the clocks changing', function () {
    $winter = LunaFixture::booking('confirmed', start: '2026-11-03 17:00');
    $summer = LunaFixture::booking('confirmed', start: '2027-04-06 17:00');

    hobPattern($this, [1, 2, 3, 4, 5], [['09:00', '17:45']])->assertRedirect();

    expect(hobListed(hobPattern($this, [1, 2, 3, 4, 5], [['09:00', '17:30']])))->toBe([$winter, $summer]);
});

it('saves and leaves the bookings as they are on keep and on move, telling nobody', function (string $choice) {
    $uuid = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    $seen = hobSeen(hobDay($this, '2026-11-03', []));
    seamTransport()->flush();

    hobDay($this, '2026-11-03', [], ['choice' => $choice, 'seen' => $seen])
        ->assertRedirect()->assertSessionHas('flash', ['kind' => 'success', 'message' => adminLine(ShiftsController::DAY_SAVED)]);

    expect(DB::table('tenant_luna.shift_overrides')->count())->toBe(1)
        ->and(hobStatus($uuid))->toBe('confirmed')
        ->and(seamTransport()->messages())->toHaveCount(0);
})->with(['keep', 'move']);

it('saves, cancels a booking and rejects a request on cancel, and tells each customer by the usual email', function () {
    $booking = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    $request = LunaFixture::booking('awaiting_approval', 'approval', 'future', start: '2026-11-03 15:00', service: 'Bridal trial', requiresApproval: true);
    $seen = hobSeen(hobPattern($this, [1, 3, 4, 5]));
    seamTransport()->flush();

    hobPattern($this, [1, 3, 4, 5], more: ['choice' => 'cancel', 'seen' => $seen])
        ->assertRedirect()->assertSessionHas('flash', ['kind' => 'success', 'message' => adminChoice(HoursAnswered::CANCELLED, 2)]);

    expect(hobStatus($booking))->toBe('cancelled')
        ->and(hobStatus($request))->toBe('rejected')
        ->and(seamTransport()->messages()->count())->toBeGreaterThanOrEqual(2);
});

it('writes nothing and answers the fresh list, changed, when a booking landed meanwhile', function () {
    LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    $seen = hobSeen(hobDay($this, '2026-11-03', []));
    LunaFixture::booking('confirmed', start: '2026-11-03 15:00');

    $refused = hobDay($this, '2026-11-03', [], ['choice' => 'cancel', 'seen' => $seen])
        ->assertJsonPath('data.changed', true)
        ->assertJsonPath('data.detail', adminLine(HoursAnswered::OUTSIDE_CHANGED));

    expect(hobSeen($refused))->toHaveCount(2)
        ->and(DB::table('tenant_luna.shift_overrides')->exists())->toBeFalse();
});

it('refuses a choice outside the three, and one with no list, on every write of hours', function () {
    $shifts = '/admin/shifts/'.hobElena();
    $writes = [
        ['PUT', $shifts.'/pattern', ['cadence_weeks' => 1, 'starts_on' => '2026-11-02', 'ends_on' => null, 'windows' => []]],
        ['PUT', $shifts.'/days/2026-11-03', ['windows' => []]],
        ['DELETE', $shifts.'/days/2026-11-03', []],
        ['PUT', '/admin/opening-hours', ['rules' => []]],
    ];

    foreach ($writes as [$method, $path, $body]) {
        hobWrite($this, $path, [...$body, 'choice' => 'drop', 'seen' => []], $method)->assertStatus(400);
        hobWrite($this, $path, [...$body, 'choice' => 'keep'], $method)->assertStatus(400);
    }
});

it('asks over the opening hours of a business with no team for the bookings on its own row', function () {
    $own = DB::table('tenant_luna.staff')->where('is_implicit', true)->value('id');
    assert(is_int($own));
    WeeklyHours::week('tenant_luna', $own, [[2, '09:00', '18:00'], [3, '09:00', '18:00']]);
    $uuid = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    DB::table('tenant_luna.booking_items')->update(['staff_id' => $own]);
    $rules = [['weekday' => 3, 'start' => '09:00', 'end' => '18:00']];

    $seen = hobSeen(hobWrite($this, '/admin/opening-hours', ['rules' => $rules]));
    expect($seen)->toBe([['uuid' => $uuid, 'status' => 'confirmed']]);

    hobWrite($this, '/admin/opening-hours', ['rules' => $rules, 'choice' => 'keep', 'seen' => $seen])
        ->assertRedirect()->assertSessionHas('flash', ['kind' => 'success', 'message' => adminLine(SettingsController::HOURS_SAVED)]);

    expect(hobStatus($uuid))->toBe('confirmed');
});

it('asks over the one week setup gives every member for the bookings of each, and writes it to all once answered', function () {
    DB::table('tenant_luna.settings')->where('id', 1)->update(['setup_opened_at' => null, 'setup_finished_at' => null, 'setup_link_finished_at' => null, 'hours_confirmed_at' => null]);
    $nikos = LunaFixture::id('staff', 'Nikos Georgiou');
    WeeklyHours::week('tenant_luna', hobElena(), [[2, '09:00', '18:00'], [3, '09:00', '18:00']]);
    WeeklyHours::week('tenant_luna', $nikos, [[2, '09:00', '18:00'], [3, '09:00', '18:00']]);
    $hers = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    $his = LunaFixture::booking('confirmed', start: '2026-11-03 15:00');
    LunaFixture::booking('confirmed', start: '2026-11-04 11:00');
    DB::table('tenant_luna.booking_items')->whereIn('booking_id', DB::table('tenant_luna.bookings')->where('uuid', $his)->select('id'))->update(['staff_id' => $nikos]);
    $rules = [['weekday' => 3, 'start' => '09:00', 'end' => '18:00']];
    $before = DB::table('tenant_luna.shift_patterns')->orderBy('staff_id')->pluck('windows', 'staff_id')->all();

    $seen = hobSeen(hobWrite($this, '/admin/setup/hours', ['rules' => $rules]));
    expect(array_column($seen, 'uuid'))->toBe([$hers, $his])
        ->and(DB::table('tenant_luna.shift_patterns')->orderBy('staff_id')->pluck('windows', 'staff_id')->all())->toBe($before);

    hobWrite($this, '/admin/setup/hours', ['rules' => $rules, 'choice' => 'cancel', 'seen' => $seen])
        ->assertRedirect()->assertSessionHas('flash', ['kind' => 'success', 'message' => trans_choice(HoursAnswered::CANCELLED, 2)]);

    $after = DB::table('tenant_luna.shift_patterns')->pluck('windows', 'staff_id')->all();
    expect([hobStatus($hers), hobStatus($his)])->toBe(['cancelled', 'cancelled'])
        ->and($after[hobElena()])->toBe($after[$nikos])
        ->and($after[$nikos])->not->toBe($before[$nikos]);
});
