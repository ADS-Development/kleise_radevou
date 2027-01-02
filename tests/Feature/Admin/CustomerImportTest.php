<?php

use App\Application\Clock;
use App\Import\SheetReader;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FixedClock;
use Tests\Support\LunaFixture;
use Tests\Support\Workbook;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

/*
 * Customers brought in from a file, over luna's real rows: the file read, its rows checked with
 * nothing saved, the customers written with each duplicate the one the business chose, an import
 * taken back, and no business seeing or touching another's.
 *
 * Not wrapped in a transaction: a write here runs its own.
 */

pest()->use(DatabaseTruncation::class);

beforeEach(function () {
    $this->withoutVite();
    dropDemoSchemas();
    seedDemo();
    app()->instance(Clock::class, FixedClock::at('2026-11-02 06:00:00'));
    seamTransport()->flush();
});

afterEach(function () {
    dropDemoSchemas();
    DB::table('users')->delete();
    DB::table('tenants')->delete();
});

function importOwner(string $slug = 'luna'): User
{
    return User::query()->where('email', 'owner@'.$slug.'.example')->sole();
}

/**
 * One of the import's JSON writes as luna's owner.
 *
 * @param  array<string, mixed>  $body
 * @return TestResponse<Response>
 */
function importPost(string $path, array $body, string $slug = 'luna'): TestResponse
{
    actingAs(importOwner($slug));

    return postJson(tenantUrl($slug, '/admin/customers/import'.$path), $body);
}

/**
 * @return array<string, mixed>
 */
function importRow(int $line, string $name, string $phone = '', string $email = '', string $note = ''): array
{
    return ['line' => $line, 'name' => $name, 'phone' => $phone, 'email' => $email, 'note' => $note];
}

/**
 * Writes the rows and answers the import's id.
 *
 * @param  list<array<string, mixed>>  $rows
 */
function importWritten(array $rows): int
{
    $id = importPost('', ['file' => 'pelates.xlsx', 'rows' => $rows, 'consent' => true])->assertOk()->json('id');

    return is_int($id) ? $id : throw new LogicException('The import answered no id.');
}

/** Adds a customer by hand and answers their id. */
function importKnown(string $name, string $phone = '', string $email = ''): int
{
    actingAs(importOwner());
    postJson(tenantUrl('luna', '/admin/customers'), ['customer_name' => $name, 'customer_phone' => $phone, 'customer_email' => $email])->assertRedirect();
    $id = DB::table('tenant_luna.customers')->max('id');

    return is_int($id) ? $id : throw new LogicException('The customer was not added.');
}

function importId(string $name): int
{
    $id = DB::table('tenant_luna.customers')->where('name', $name)->value('id');

    return is_int($id) ? $id : throw new LogicException($name.' is not one of luna\'s customers.');
}

it('reads an Excel file into rows and columns and saves nothing', function () {
    $path = Workbook::file([1 => ['A' => "\u{039F}\u{03BD}\u{03BF}\u{03BC}\u{03B1}\u{03C4}\u{03B5}\u{03C0}\u{03CE}\u{03BD}\u{03C5}\u{03BC}\u{03BF}", 'B' => "\u{039A}\u{03B9}\u{03BD}\u{03B7}\u{03C4}\u{03CC}"], 2 => ['A' => "\u{039C}\u{03AC}\u{03C1}\u{03B9}\u{03BF}\u{03C2} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}\u{03C2}", 'B' => 6900004821]]);

    $this->actingAs(importOwner())->post(tenantUrl('luna', '/admin/customers/import/read'), ['file' => new UploadedFile($path, 'pelates-2026.xlsx', null, null, true)], ['Accept' => 'application/json'])
        ->assertOk()->assertExactJson([
            'name' => 'pelates-2026.xlsx', 'titles' => 1, 'columns' => ['name', 'phone'],
            'rows' => [['line' => 1, 'cells' => ["\u{039F}\u{03BD}\u{03BF}\u{03BC}\u{03B1}\u{03C4}\u{03B5}\u{03C0}\u{03CE}\u{03BD}\u{03C5}\u{03BC}\u{03BF}", "\u{039A}\u{03B9}\u{03BD}\u{03B7}\u{03C4}\u{03CC}"]], ['line' => 2, 'cells' => ["\u{039C}\u{03AC}\u{03C1}\u{03B9}\u{03BF}\u{03C2} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}\u{03C2}", '6900004821']]],
        ]);

    expect(DB::table('tenant_luna.customers')->count())->toBe(0);
});

it('refuses a file it cannot read, one too large and none, each in a sentence', function () {
    $send = fn (?UploadedFile $file) => $this->actingAs(importOwner())->post(tenantUrl('luna', '/admin/customers/import/read'), $file === null ? [] : ['file' => $file], ['Accept' => 'application/json'])->assertStatus(400)->json('data.detail');

    expect($send(UploadedFile::fake()->createWithContent('old.xls', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")))->toBe(__('admin/customers.import.refusals.old_excel'))
        ->and($send(UploadedFile::fake()->create('big.csv', 5121)))->toBe(__('admin/customers.import.refusals.size'))
        ->and($send(null))->toBe(__('admin/customers.import.refusals.missing'));
});

it('finds the mistakes and the possible duplicates of 500 customers, and writes the rest whole', function () {
    $eleni = importKnown("\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}", '690 000 4821', 'eleni@example.com');
    $rows = array_map(fn (int $at): array => importRow($at, 'Customer '.$at, sprintf('69%08d', $at), $at % 2 === 0 ? 'c'.$at.'@example.com' : ''), range(2, 501));
    $rows[10] = importRow(12, "\u{03B5}\u{03BB}\u{03B5}\u{03BD}\u{03B7} \u{03C0}\u{03B1}\u{03C0}\u{03C0}\u{03B1}", '+30 6900004821');
    $rows[20] = importRow(22, "\u{039C}\u{03AC}\u{03C1}\u{03B9}\u{03BF}\u{03C2} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}\u{03C2}", '00306900004821');
    $rows[30] = importRow(32, 'Somebody', '', 'ELENI@example.com');
    $rows[40] = importRow(42, 'Customer 3 child', '6900000003');
    $rows[50] = importRow(52, '', '6900000052');
    $rows[60] = importRow(62, 'Short phone', '69000048');
    $rows[70] = importRow(72, 'Bad email', '', 'nobody@');

    $answer = importPost('/check', ['rows' => $rows])->assertOk();

    expect($answer->json('errors'))->toBe([['line' => 52, 'field' => 'name', 'code' => 'name_missing'], ['line' => 62, 'field' => 'phone', 'code' => 'phone'], ['line' => 72, 'field' => 'email', 'code' => 'email']])
        ->and($answer->json('duplicates'))->toBe([
            ['line' => 12, 'customer' => $eleni, 'other_line' => null, 'name' => "\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}", 'by' => 'phone', 'same' => true],
            ['line' => 22, 'customer' => $eleni, 'other_line' => null, 'name' => "\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}", 'by' => 'phone', 'same' => false],
            ['line' => 32, 'customer' => $eleni, 'other_line' => null, 'name' => "\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}", 'by' => 'email', 'same' => true],
            ['line' => 42, 'customer' => null, 'other_line' => 3, 'name' => 'Customer 3', 'by' => 'phone', 'same' => false],
        ])
        ->and($answer->json('ready'))->toBe(493)
        ->and(DB::table('tenant_luna.customers')->count())->toBe(1);

    unset($rows[50], $rows[60], $rows[70]);
    $rows[10]['customer'] = $eleni;
    importPost('', ['file' => 'pelates.xlsx', 'rows' => array_values($rows), 'consent' => true])->assertOk()->assertJson(['added' => 496, 'matched' => 1]);

    expect(DB::table('tenant_luna.customers')->count())->toBe(497)
        ->and(DB::table('tenant_luna.customers')->where('phone_tail', '6900004821')->count())->toBe(2)
        ->and(DB::table('tenant_luna.customers')->whereNull('kept_at')->count())->toBe(0)
        ->and(seamAddresses())->toBe([]);

    $this->get(tenantUrl('luna', '/admin/customers?search=0500'))->assertInertia(fn (Assert $page) => $page->where('customers.total', 1)->where('customers.rows.0.name', 'Customer 500'));
});

it('fills what the chosen customer lacks, changes nothing they have, and keeps the note once', function () {
    $marios = importKnown("\u{039C}\u{03AC}\u{03C1}\u{03B9}\u{03BF}\u{03C2}", '690 000 4821');
    $rows = [[...importRow(2, 'Marios P.', '2100000000', 'marios@example.com', "\u{0391}\u{03BB}\u{03BB}\u{03B5}\u{03C1}\u{03B3}\u{03AF}\u{03B1} \u{03C3}\u{03C4}\u{03B7}\u{03BD} \u{03B1}\u{03BC}\u{03BC}\u{03C9}\u{03BD}\u{03AF}\u{03B1}"), 'customer' => $marios]];

    importWritten($rows);
    importWritten($rows);

    expect(DB::table('tenant_luna.customers')->get(['name', 'phone', 'email'])->all())->toEqual([(object) ['name' => "\u{039C}\u{03AC}\u{03C1}\u{03B9}\u{03BF}\u{03C2}", 'phone' => '690 000 4821', 'email' => 'marios@example.com']])
        ->and(DB::table('tenant_luna.customer_notes')->pluck('body')->all())->toBe(["\u{0391}\u{03BB}\u{03BB}\u{03B5}\u{03C1}\u{03B3}\u{03AF}\u{03B1} \u{03C3}\u{03C4}\u{03B7}\u{03BD} \u{03B1}\u{03BC}\u{03BC}\u{03C9}\u{03BD}\u{03AF}\u{03B1}"]);
});

it('writes two rows said to be one customer as one, counted once', function () {
    importWritten([importRow(2, 'Anna', '6900004821', '', 'First'), [...importRow(9, 'Anna R.', '', 'anna@example.com', 'Second'), 'same_line' => 2]]);

    expect(DB::table('tenant_luna.customers')->get(['name', 'phone', 'email'])->all())->toEqual([(object) ['name' => 'Anna', 'phone' => '6900004821', 'email' => 'anna@example.com']])
        ->and(DB::table('tenant_luna.customer_notes')->orderBy('id')->pluck('body')->all())->toBe(['First', 'Second'])
        ->and(DB::table('tenant_luna.customer_imports')->first(['added', 'matched']))->toEqual((object) ['added' => 1, 'matched' => 0]);
});

it('writes nothing without the consent, with a mistake left in, or with a choice that is not one', function (array $body, int $status) {
    /** @var array<string, mixed> $body */
    importPost('', $body)->assertStatus($status);
    expect(DB::table('tenant_luna.customers')->count())->toBe(0)->and(DB::table('tenant_luna.customer_imports')->count())->toBe(0);
})->with([
    'no consent' => [['rows' => [['line' => 2, 'name' => 'Anna']]], 400],
    'no rows' => [['rows' => [], 'consent' => true], 400],
    'a mistake' => [['rows' => [['line' => 2, 'name' => 'Anna'], ['line' => 3, 'name' => '']], 'consent' => true], 400],
    'a later row' => [['rows' => [['line' => 2, 'name' => 'Anna', 'same_line' => 3], ['line' => 3, 'name' => 'Nikos']], 'consent' => true], 400],
    'a row not there' => [['rows' => [['line' => 4, 'name' => 'Anna', 'same_line' => 2]], 'consent' => true], 400],
    'a customer not there' => [['rows' => [['line' => 2, 'name' => 'Nikos'], ['line' => 3, 'name' => 'Anna', 'customer' => 999]], 'consent' => true], 409],
    'too many' => [fn () => ['rows' => array_map(fn (int $line): array => ['line' => $line, 'name' => 'Anna'], range(1, SheetReader::ROWS + 1)), 'consent' => true], 400],
]);

it('takes an import back, all but those used since', function () {
    $known = importKnown('Known', '690 000 4821');
    $import = importWritten([importRow(2, 'Gone', '', '', 'With a note'), importRow(3, 'Booked', '', 'booked@example.com'), importRow(4, 'Edited'), importRow(5, 'Noted'), [...importRow(6, 'Known', '', 'known@example.com'), 'customer' => $known]]);

    $this->get(tenantUrl('luna', '/admin/customers/import'))->assertInertia(fn (Assert $page) => $page->component('CustomerImport')
        ->has('recent', 1)->where('recent.0.file', 'pelates.xlsx')->where('recent.0.added', 4)->where('recent.0.matched', 1)->where('recent.0.until', '2026-11-09T06:00:00+00:00'));

    app()->instance(Clock::class, FixedClock::at('2026-11-02 07:00:00'));
    $this->postJson(tenantUrl('luna', '/admin/bookings'), [
        'customer_name' => 'Booked', 'customer_email' => '', 'customer_phone' => '', 'customer_id' => importId('Booked'), 'start' => LunaFixture::at('2026-11-03 10:00')->format(DateTimeImmutable::RFC3339),
        'items' => [['service_id' => LunaFixture::id('services', 'Haircut'), 'staff_id' => LunaFixture::id('staff', 'Elena Papadaki')]],
    ])->assertRedirect();
    $this->put(tenantUrl('luna', '/admin/customers/'.importId('Edited').'/contact'), ['customer_name' => 'Edited', 'customer_email' => '', 'customer_phone' => '2100000000'])->assertRedirect();
    $this->post(tenantUrl('luna', '/admin/customers/'.importId('Noted').'/notes'), ['body' => 'Called'])->assertRedirect();

    $this->post(tenantUrl('luna', '/admin/customers/import/'.$import.'/undo'))->assertRedirect(tenantUrl('luna', '/admin/customers'))
        ->assertSessionHas('flash.message', __('admin/customers.flashes.import_undone_kept'));

    expect(DB::table('tenant_luna.customers')->orderBy('name')->pluck('name')->all())->toBe(['Booked', 'Edited', 'Known', 'Noted'])
        ->and(DB::table('tenant_luna.customer_notes')->pluck('body')->all())->toBe(['Called']);

    $this->postJson(tenantUrl('luna', '/admin/customers/import/'.$import.'/undo'))->assertStatus(409);
});

it('takes an import back for seven days and no longer', function () {
    $import = importWritten([importRow(2, 'Anna')]);
    app()->instance(Clock::class, FixedClock::at('2026-11-09 06:00:00'));
    $this->post(tenantUrl('luna', '/admin/customers/import/'.$import.'/undo'))->assertStatus(409);
    $this->get(tenantUrl('luna', '/admin/customers/import'))->assertInertia(fn (Assert $page) => $page->has('recent', 0));

    expect(DB::table('tenant_luna.customers')->count())->toBe(1);
});

it('keeps each business to its own customers and imports', function () {
    $luna = importKnown("\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7}", '690 000 4821', 'eleni@example.com');
    $import = importWritten([importRow(2, 'Anna')]);

    importPost('/check', ['rows' => [importRow(2, "\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7}", '690 000 4821', 'eleni@example.com')]], 'pier')->assertOk()->assertJson(['ready' => 1, 'duplicates' => []]);
    importPost('', ['file' => 'x.csv', 'rows' => [[...importRow(2, "\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7}"), 'customer' => $luna]], 'consent' => true], 'pier')->assertStatus(409);
    importPost('/'.$import.'/undo', [], 'pier')->assertStatus(409);

    expect(DB::table('tenant_pier.customers')->count())->toBe(0)->and(DB::table('tenant_luna.customers')->count())->toBe(2);
});
