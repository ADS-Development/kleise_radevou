<?php

use App\Application\ChainUnavailable;
use App\Application\Clock;
use App\Http\BookingsAnswered;
use App\Http\Controllers\Admin\StaffController;
use App\Infrastructure\Cache\StaffDayMaskCache;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FixedClock;
use Tests\Support\LunaFixture;
use Tests\TestCase;

/*
 * Deactivating a member who still holds bookings, over luna's real rows: a save with no choice
 * writes nothing and answers 409 bookings_inside with the list and the choices; one with a choice
 * is written only over exactly the bookings it was shown; keep and move leave the bookings with
 * the member, and cancel cancels each in its own write, the customer told by the usual email.
 *
 * The cancel enters the transaction runner, so the file truncates rather than wrapping each test
 * in a transaction. 2026-11-03 is a Tuesday; the fixture's bookings are Elena's, 45 minutes from
 * the hour named, and the clock stands on the Monday before at 08:00 Athens.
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
    DB::table('support_sessions')->delete();
    DB::table('users')->delete();
    DB::table('tenants')->delete();
});

/**
 * Saves Elena as the Staff screen does.
 *
 * @param  array<string, mixed>  $body
 * @return TestResponse<Response>
 */
function dobSave(TestCase $test, array $body = ['status' => 'inactive'], string $member = 'Elena Papadaki'): TestResponse
{
    return $test->actingAs(User::query()->where('email', 'owner@luna.example')->sole())
        ->from(tenantUrl('luna', '/admin/staff'))
        ->json('PUT', tenantUrl('luna', '/admin/staff/'.LunaFixture::id('staff', $member)), $body, ['X-Inertia' => 'true']);
}

/**
 * The bookings a refusal listed, each as the next save names it back.
 *
 * @param  TestResponse<Response>  $response
 * @return list<array{uuid: string, status: string}>
 */
function dobSeen(TestResponse $response): array
{
    $seen = [];

    foreach ((array) $response->json('data.bookings') as $booking) {
        assert(is_array($booking) && is_string($booking['uuid']) && is_string($booking['status']));
        $seen[] = ['uuid' => $booking['uuid'], 'status' => $booking['status']];
    }

    return $seen;
}

function dobMember(string $member = 'Elena Papadaki'): mixed
{
    return DB::table('tenant_luna.staff')->where('name', $member)->value('status');
}

function dobStatus(string $uuid): mixed
{
    return DB::table('tenant_luna.bookings')->where('uuid', $uuid)->value('status');
}

it('deactivates a member with no coming booking as it always did, one over and one of another member not counted', function () {
    LunaFixture::booking('confirmed', start: '2026-11-02 07:00');
    $nikos = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    DB::table('tenant_luna.booking_items')->where('booking_id', DB::table('tenant_luna.bookings')->where('uuid', $nikos)->value('id'))->update(['staff_id' => LunaFixture::id('staff', 'Nikos Georgiou')]);

    dobSave($this)->assertRedirect()->assertSessionHas('flash', ['kind' => 'success', 'message' => adminLine(StaffController::DEACTIVATED)]);

    expect(dobMember())->toBe('inactive');
});

it('writes nothing over coming bookings, whatever else the save carries, and answers the list, soonest first, with the count and the choices', function () {
    $later = LunaFixture::booking('confirmed', start: '2026-12-08 11:00');
    $sooner = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    LunaFixture::booking('cancelled', start: '2026-11-04 11:00');

    $refused = dobSave($this, ['name' => 'Elena Renamed', 'status' => 'inactive', 'service_ids' => []])
        ->assertStatus(409)
        ->assertJsonPath('code', BookingsAnswered::CODE)
        ->assertJsonPath('data.detail', adminChoice(StaffController::HOLDS, 2))
        ->assertJsonPath('data.count', 2)
        ->assertJsonPath('data.changed', false)
        ->assertJsonPath('data.choices', ['keep', 'move', 'cancel'])
        ->assertJsonPath('data.bookings.0.customer_name', LunaFixture::CUSTOMER_NAME);

    expect(array_column(dobSeen($refused), 'uuid'))->toBe([$sooner, $later])
        ->and(dobMember())->toBe('active')
        ->and(DB::table('tenant_luna.service_staff')->where('staff_id', LunaFixture::id('staff', 'Elena Papadaki'))->exists())->toBeTrue();
});

it('deactivates and leaves the bookings with the member on keep and on move, telling nobody', function (string $choice) {
    $uuid = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    $seen = dobSeen(dobSave($this));
    seamTransport()->flush();

    dobSave($this, ['status' => 'inactive', 'choice' => $choice, 'seen' => $seen])
        ->assertRedirect()->assertSessionHas('flash', ['kind' => 'success', 'message' => adminLine(StaffController::DEACTIVATED)]);

    expect(dobMember())->toBe('inactive')
        ->and(dobStatus($uuid))->toBe('confirmed')
        ->and(seamTransport()->messages())->toHaveCount(0);
})->with(['keep', 'move']);

it('deactivates, cancels a booking and rejects a request on cancel, and tells each customer by the usual email', function () {
    $booking = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    $request = LunaFixture::booking('awaiting_approval', 'approval', 'future', start: '2026-11-03 15:00', service: 'Bridal trial', requiresApproval: true);
    $seen = dobSeen(dobSave($this));
    seamTransport()->flush();

    dobSave($this, ['status' => 'inactive', 'choice' => 'cancel', 'seen' => $seen])
        ->assertRedirect()->assertSessionHas('flash', ['kind' => 'success', 'message' => adminChoice(StaffController::DEACTIVATED_CANCELLED, 2)]);

    expect(dobMember())->toBe('inactive')
        ->and(dobStatus($booking))->toBe('cancelled')
        ->and(dobStatus($request))->toBe('rejected')
        ->and(seamTransport()->messages()->count())->toBeGreaterThanOrEqual(2);
});

it('writes nothing and answers the fresh list, changed, when a booking landed meanwhile', function () {
    LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    $seen = dobSeen(dobSave($this));
    LunaFixture::booking('confirmed', start: '2026-11-03 15:00');

    $refused = dobSave($this, ['status' => 'inactive', 'choice' => 'cancel', 'seen' => $seen])
        ->assertStatus(409)
        ->assertJsonPath('data.changed', true)
        ->assertJsonPath('data.detail', adminLine(StaffController::HOLDS_CHANGED));

    expect(dobSeen($refused))->toHaveCount(2)
        ->and(dobMember())->toBe('active');
});

it('asks nothing again on a later save of a member already inactive, nor on one that brings the member back', function () {
    LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    DB::table('tenant_luna.staff')->where('name', 'Elena Papadaki')->update(['status' => 'inactive']);

    dobSave($this, ['name' => 'Elena P', 'status' => 'inactive'])->assertRedirect();
    dobSave($this, ['status' => 'active'], 'Elena P')->assertRedirect()->assertSessionHas('flash', ['kind' => 'success', 'message' => adminLine(StaffController::REACTIVATED)]);

    expect(dobMember('Elena P'))->toBe('active');
});

it('refuses a choice outside the three, and one with no list, before anything is written', function () {
    dobSave($this, ['status' => 'inactive', 'choice' => 'drop', 'seen' => []])->assertStatus(400);
    dobSave($this, ['status' => 'inactive', 'choice' => 'keep'])->assertStatus(400);

    expect(dobMember())->toBe('active');
});

it('answers a member nobody has as not found', function () {
    $this->actingAs(User::query()->where('email', 'owner@luna.example')->sole())
        ->json('PUT', tenantUrl('luna', '/admin/staff/999999'), ['status' => 'inactive'], ['X-Inertia' => 'true'])
        ->assertNotFound();
});

it('offers a booking whose member is gone to the members who do its service, with no start until one is picked, and moves it there', function () {
    $uuid = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    $nikos = LunaFixture::id('staff', 'Nikos Georgiou');
    dobSave($this, ['status' => 'inactive', 'choice' => 'move', 'seen' => dobSeen(dobSave($this))])->assertRedirect();

    $read = fn (array $query): TestResponse => $this->getJson(tenantUrl('luna', '/admin/api/bookings/'.$uuid.'/move?'.http_build_query($query)));
    $read(['date' => '2026-11-03'])->assertOk()
        ->assertJsonPath('starts', [])
        ->assertJsonPath('segments.0.gone', true)
        ->assertJsonPath('segments.0.members.0.id', $nikos);
    $given = $read(['date' => '2026-11-03', 'staff' => [0 => $nikos]])->assertOk();
    $start = LunaFixture::at('2026-11-03 11:00');

    // Her own hour is offered to him as it stands.
    expect(array_map(fn (mixed $at): int|false => is_string($at) ? strtotime($at) : false, array_column((array) $given->json('starts'), 'start')))->toContain($start->getTimestamp());

    $this->post(tenantUrl('luna', '/admin/bookings/'.$uuid.'/move'), ['start' => $start->format(DATE_RFC3339), 'staff' => [0 => $nikos], 'tell_customer' => false])->assertRedirect();

    expect(DB::table('tenant_luna.booking_items')->where('booking_id', DB::table('tenant_luna.bookings')->where('uuid', $uuid)->value('id'))->value('staff_id'))->toBe($nikos);
});

it('still refuses the day of a booking whose member is gone where nobody else does its service', function () {
    $uuid = LunaFixture::booking('confirmed', start: '2026-11-03 11:00');
    $elena = LunaFixture::id('staff', 'Elena Papadaki');
    DB::table('tenant_luna.service_staff')->where('service_id', LunaFixture::id('services', 'Haircut'))->where('staff_id', '<>', $elena)->delete();
    dobSave($this, ['status' => 'inactive', 'choice' => 'keep', 'seen' => dobSeen(dobSave($this))])->assertRedirect();

    $this->getJson(tenantUrl('luna', '/admin/api/bookings/'.$uuid.'/move?date=2026-11-03'))->assertStatus(409)->assertJsonPath('data.rule', ChainUnavailable::STAFF_GONE);
});
