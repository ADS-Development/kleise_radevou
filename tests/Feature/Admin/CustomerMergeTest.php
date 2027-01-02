<?php

use App\Application\Clock;
use App\Application\Dto\CustomerFilter;
use App\Http\BookingPayload;
use App\Infrastructure\Db\CustomerProfiles;
use App\Infrastructure\Db\CustomerRecords;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FixedClock;
use Tests\Support\LunaFixture;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

/*
 * Two customers joined into one, over luna's real rows: their bookings, notes, tags and block all
 * on the one that stays, the details of whichever was chosen, the address that gave way still
 * theirs for a booking, a block, a search and an old link, what has no place on the card in a note,
 * and a join that cannot be made writing nothing.
 *
 * Not wrapped in a transaction: the bookings enter the transaction runner.
 */

pest()->use(DatabaseTruncation::class);

beforeEach(function () {
    $this->withoutVite();
    dropDemoSchemas();
    seedDemo();
    app()->instance(Clock::class, FixedClock::at('2026-11-02 06:00:00'));
    settingsOf('luna')->update(['reminder_lead_hours' => 0]);
    seamTransport()->flush();
    actingAs(mergeOwner());
});

afterEach(function () {
    dropDemoSchemas();
    DB::table('users')->delete();
    DB::table('tenants')->delete();
});

function mergeOwner(): User
{
    return User::query()->where('email', 'owner@luna.example')->sole();
}

/** Adds a customer by hand and answers their id. */
function mergeCard(string $name, string $phone = '', string $email = ''): int
{
    postJson(tenantUrl('luna', '/admin/customers'), ['customer_name' => $name, 'customer_phone' => $phone, 'customer_email' => $email])->assertRedirect();
    $id = DB::table('tenant_luna.customers')->max('id');

    return is_int($id) ? $id : throw new LogicException('The customer was not added.');
}

/** Books one Haircut with Elena on the Tuesday, from the wizard, and answers whose booking it was made. */
function mergeBooked(string $at, string $name, string $email = '', ?int $customer = null): int
{
    postJson(tenantUrl('luna', '/admin/bookings'), [
        'customer_name' => $name, 'customer_email' => $email, 'customer_phone' => '', 'customer_id' => $customer,
        'items' => [['service_id' => LunaFixture::id('services', 'Haircut'), 'staff_id' => LunaFixture::id('staff', 'Elena Papadaki')]],
        'start' => LunaFixture::at('2026-11-03 '.$at)->format(DateTimeImmutable::RFC3339),
    ])->assertRedirect();
    $id = DB::table('tenant_luna.bookings')->orderByDesc('id')->value('customer_id');

    return is_int($id) ? $id : throw new LogicException('The booking has no customer.');
}

/** @return TestResponse<Response> */
function mergePost(int|string $customer, mixed $other, mixed $details = 'this'): TestResponse
{
    return postJson(tenantUrl('luna', '/admin/customers/'.$customer.'/merge'), ['other' => $other, 'details' => $details]);
}

function mergeRow(int $id): mixed
{
    return DB::table('tenant_luna.customers')->where('id', $id)->first(['name', 'phone', 'email', 'other_emails']);
}

it('brings the bookings, the notes, the tags and the birthday of both to the one that stays, and removes the other', function () {
    $stays = mergeCard('Marios Pappas', '690 000 4821');
    $goes = mergeCard('Marios P.', '', 'marios@example.com');
    mergeBooked('10:00', 'Marios Pappas', '', $stays);
    mergeBooked('11:00', 'Marios P.', '', $goes);
    $this->put(tenantUrl('luna', '/admin/customers/'.$stays.'/profile'), ['tags' => 'VIP', 'birthday' => null, 'language' => null])->assertRedirect();
    $this->put(tenantUrl('luna', '/admin/customers/'.$goes.'/profile'), ['tags' => 'vip, Color', 'birthday' => '1990-05-04', 'language' => 'el'])->assertRedirect();
    $this->post(tenantUrl('luna', '/admin/customers/'.$goes.'/notes'), ['body' => 'Likes it short'])->assertRedirect();
    seamTransport()->flush();

    mergePost($stays, $goes)->assertRedirect(tenantUrl('luna', '/admin/customers/'.$stays))->assertSessionHas('flash.message', __('admin/customers.flashes.merged'));

    $this->get(tenantUrl('luna', '/admin/customers/'.$stays))->assertInertia(fn (Assert $page) => $page
        ->where('customer.name', 'Marios Pappas')->where('customer.email', 'marios@example.com')->where('customer.phones.0', '690 000 4821')
        ->where('customer.bookings', 2)->where('customer.tags', ['VIP', 'Color'])->where('bookings.total', 2));
    $this->getJson(tenantUrl('luna', '/admin/customers/'.$goes))->assertNotFound();

    expect(DB::table('tenant_luna.customers')->count())->toBe(1)
        ->and(DB::table('tenant_luna.customer_notes')->where('customer_id', $stays)->orderBy('id')->pluck('body')->all())
        ->toBe(['Likes it short', __('admin/customers.merge.note', ['name' => 'Marios P.'])])
        ->and(DB::table('tenant_luna.customer_profiles')->get(['customer_id', 'birthday', 'language'])->all())
        ->toEqual([(object) ['customer_id' => $stays, 'birthday' => '1990-05-04', 'language' => 'el']])
        // The bookings ahead take the card's phone and email where they had none; who booked is as it was.
        ->and(DB::table('tenant_luna.bookings')->orderBy('id')->get(['customer_name', 'customer_email', 'customer_phone'])->all())
        ->toEqual([
            (object) ['customer_name' => 'Marios Pappas', 'customer_email' => 'marios@example.com', 'customer_phone' => '690 000 4821'],
            (object) ['customer_name' => 'Marios P.', 'customer_email' => 'marios@example.com', 'customer_phone' => '690 000 4821'],
        ])
        ->and(seamAddresses())->toBe([]);
});

it('keeps the details chosen, writes the others in a note, and still knows the address that gave way', function () {
    $stays = mergeCard('Ada', '690 000 4821', 'old@example.com');
    $goes = mergeCard('Ada North', '690 000 9999', 'new@example.com');

    mergePost($stays, $goes, 'other')->assertRedirect();

    expect(mergeRow($stays))->toEqual((object) ['name' => 'Ada North', 'phone' => '690 000 9999', 'email' => 'new@example.com', 'other_emails' => '{old@example.com}'])
        ->and(DB::table('tenant_luna.customer_notes')->value('body'))
        ->toBe(__('admin/customers.merge.note_with', ['name' => 'Ada North', 'details' => 'Ada, 690 000 4821, old@example.com']))
        // A booking under it lands on the one card, a search of it finds them, and a link by it opens their page.
        ->and(mergeBooked('10:00', 'Ada', 'OLD@example.com'))->toBe($stays)
        ->and(DB::table('tenant_luna.customers')->count())->toBe(1)
        ->and(app(CustomerRecords::class)->page(LunaFixture::tenant(), new CustomerFilter('old@example', searchIn: BookingPayload::SEARCHED))['customers'])->toHaveCount(1);

    $this->get(tenantUrl('luna', '/admin/customers/old@example.com'))->assertOk();
    $this->getJson(tenantUrl('luna', '/admin/api/customers?email=old@example.com'))->assertJsonPath('customers.0.id', $stays);

    $export = $this->get(tenantUrl('luna', '/admin/customers/'.$stays.'/export'))->assertOk()->streamedContent();
    expect(json_decode($export, true))->toHaveKey('customer.emails', ['new@example.com', 'OLD@example.com']);
});

it('keeps a block that either had, for every address of theirs', function (string $blocked) {
    $cards = ['stays' => mergeCard('Ada', '', 'one@example.com'), 'goes' => mergeCard('Ada', '', 'two@example.com')];
    $this->put(tenantUrl('luna', '/admin/customers/'.$cards[$blocked].'/block'), ['reason' => 'No shows'])->assertRedirect();

    mergePost($cards['stays'], $cards['goes'])->assertRedirect();

    $profiles = app(CustomerProfiles::class);
    expect($profiles->blocked(LunaFixture::tenant(), 'one@example.com'))->toBeTrue()
        ->and($profiles->blocked(LunaFixture::tenant(), 'TWO@example.com'))->toBeTrue()
        ->and($profiles->blocked(LunaFixture::tenant(), 'three@example.com'))->toBeFalse()
        ->and($profiles->one(LunaFixture::tenant(), $cards['stays'])->blockedReason)->toBe('No shows');
})->with(['stays', 'goes']);

it('keeps a block for the address a customer booked under when their email is changed', function () {
    $id = mergeBooked('10:00', 'Ada', 'one@example.com');
    $page = tenantUrl('luna', '/admin/customers/'.$id);
    $this->put($page.'/block', ['reason' => null])->assertRedirect();
    DB::table('tenant_luna.booking_items')->update(['start_utc' => '2026-10-01 08:00:00+00:00', 'end_utc' => '2026-10-01 08:45:00+00:00']);
    $this->put($page.'/contact', ['customer_name' => 'Ada', 'customer_email' => 'two@example.com', 'customer_phone' => ''])->assertRedirect();

    $profiles = app(CustomerProfiles::class);
    expect(DB::table('tenant_luna.bookings')->value('customer_email'))->toBe('one@example.com')
        ->and($profiles->blocked(LunaFixture::tenant(), 'one@example.com'))->toBeTrue()
        ->and($profiles->blocked(LunaFixture::tenant(), 'two@example.com'))->toBeTrue();
});

it('joins a third to the two, every address still theirs, and erases them whole', function () {
    $stays = mergeCard('Ada', '', 'one@example.com');
    mergePost($stays, mergeCard('Ada', '', 'two@example.com'))->assertRedirect();
    $last = mergeCard('Ada', '', 'three@example.com');
    mergePost($last, $stays)->assertRedirect();

    expect(mergeRow($last))->toEqual((object) ['name' => 'Ada', 'phone' => null, 'email' => 'three@example.com', 'other_emails' => '{one@example.com,two@example.com}']);

    $this->post(tenantUrl('luna', '/admin/customers/'.$last.'/erase'))->assertRedirect();
    expect(DB::table('tenant_luna.customers')->count())->toBe(0)->and(DB::table('tenant_luna.customer_notes')->count())->toBe(0);
});

it('leaves one that came from an import out of its undo once joined', function () {
    $row = ['line' => 2, 'name' => 'Ada', 'phone' => '', 'email' => '', 'note' => ''];
    $import = postJson(tenantUrl('luna', '/admin/customers/import'), ['file' => 'list.xlsx', 'rows' => [$row], 'consent' => true])->assertOk()->json('id');
    $imported = DB::table('tenant_luna.customers')->value('id');
    mergePost(is_int($imported) ? $imported : 0, mergeCard('Ada North', '690 000 4821'))->assertRedirect();

    $this->post(tenantUrl('luna', '/admin/customers/import/'.(is_int($import) ? $import : 0).'/undo'))->assertRedirect();
    expect(DB::table('tenant_luna.customers')->pluck('phone')->all())->toBe(['690 000 4821']);
});

it('refuses a card that is gone, its own or another business\'s with what to do, writing nothing', function () {
    $ada = mergeCard('Ada', '690 000 4821');
    DB::table('tenant_pier.customers')->insert(['id' => 900001, 'name' => 'Pier Only', 'kept_at' => '2026-11-01 09:00:00+00:00']);

    foreach ([$ada, 900001, 999999] as $other) {
        mergePost($ada, $other)->assertStatus(409)->assertJsonPath('code', 'customer_unknown')->assertJsonPath('data.detail', __('admin/customers.refusals.merge_gone'));
    }

    mergePost(999999, $ada)->assertNotFound();

    expect(DB::table('tenant_luna.customers')->count())->toBe(1)
        ->and(DB::table('tenant_luna.customer_notes')->count())->toBe(0)
        ->and(DB::table('tenant_pier.customers')->count())->toBe(1);
});

it('refuses a join that names no customer or no details in one sentence', function (mixed $other, mixed $details) {
    $ada = mergeCard('Ada');
    mergePost($ada, $other, $details)->assertStatus(400)->assertSee(__('admin/customers.validation.merge'), false);
})->with([[null, 'this'], ['x', 'this'], [1, 'both'], [[1], 'this'], [1, null], [99999999999999999999, 'this']]);

it('says of each customer offered whether they are blocked, and lists one with only a note', function () {
    $ada = mergeCard('Ada', '690 000 4821');
    $this->put(tenantUrl('luna', '/admin/customers/'.$ada.'/block'), ['reason' => null])->assertRedirect();
    $this->getJson(tenantUrl('luna', '/admin/api/customers?search=4821'))->assertJsonPath('customers.0.blocked', true);
    $this->getJson(tenantUrl('luna', '/admin/api/customers?phone=6900004821'))->assertJsonPath('customers.0.blocked', true);

    $noted = DB::table('tenant_luna.customers')->insertGetId(['name' => 'old@example.com', 'email' => 'old@example.com', 'created_at' => '2026-10-01 09:00:00+00:00']);
    DB::table('tenant_luna.customer_notes')->insert(['customer_id' => $noted, 'body' => 'Allergy', 'author_actor' => 'user:1', 'author_name' => 'Owner', 'created_at' => '2026-10-01 09:00:00+00:00']);
    $this->get(tenantUrl('luna', '/admin/customers'))->assertInertia(fn (Assert $page) => $page->where('customers.total', 2)->where('customers.rows.1.id', $noted));
    $this->get(tenantUrl('luna', '/admin/customers?search=old@example'))->assertInertia(fn (Assert $page) => $page->where('customers.total', 1)->where('customers.rows.0.id', $noted));
    expect($this->get(tenantUrl('luna', '/admin/customers/csv'))->assertOk()->streamedContent())->toContain('old@example.com');
});

it('refuses a name of spaces of any kind, naming the field refused', function (string $name) {
    postJson(tenantUrl('luna', '/admin/customers'), ['customer_name' => $name])->assertStatus(400)->assertJsonPath('data.field', 'customer_name');
    postJson(tenantUrl('luna', '/admin/customers'), ['customer_name' => 'Ada', 'customer_email' => 'koula@'])->assertStatus(400)->assertJsonPath('data.field', 'customer_email');
    expect(DB::table('tenant_luna.customers')->count())->toBe(0);
})->with(['  ', "\u{00A0}\u{2003}", "\u{200B}"]);

it('asks for manageBookings to join two customers', function () {
    $ada = mergeCard('Ada');
    $bob = mergeCard('Bob');
    $this->actingAs(User::query()->findOrFail(addTenantUser('elena@luna.example', 'staff', 'Elena Papadaki')));

    mergePost($ada, $bob)->assertForbidden();
    expect(DB::table('tenant_luna.customers')->count())->toBe(2);
});
