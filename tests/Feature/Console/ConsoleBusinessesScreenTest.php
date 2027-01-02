<?php

use App\Application\Clock;
use App\Application\Registry\BusinessRegistry;
use App\Application\Registry\RegistryAnswer;
use App\Http\ConsoleSession;
use App\Http\Controllers\Console\BusinessesController;
use App\Jobs\CheckBusiness;
use App\Platform\BusinessReview;
use App\Platform\Operator;
use App\Tenancy\BusinessRecords;
use App\Tenancy\MarketingConsent;
use App\Tenancy\MarketingList;
use App\Tenancy\TaxNumber;
use App\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FakeBusinessRegistry;
use Tests\Support\FixedClock;
use Tests\TestCase;

pest()->use(RefreshDatabase::class);

/*
 * The console's Businesses screen: which businesses are worth a look and for which reasons, worked
 * out from the row, the list of activities and the other businesses; letting one be, asking the
 * registry again, editing the list, each with its audit row; and the file of the news' readers.
 */

beforeEach(function () {
    $this->withoutVite();
    app()->instance(Clock::class, FixedClock::at('2026-10-20 09:00'));
});

/** A central row alone, its business's number and the registry's answer written as the app writes them. */
function reviewRow(string $slug, ?string $number, ?RegistryAnswer $answer = null, string $status = 'active'): Tenant
{
    DB::table('tenants')->insert(['slug' => $slug, 'name' => 'Shop '.$slug, 'schema_name' => 'tenant_'.$slug, 'timezone' => 'Europe/Athens', 'currency' => 'EUR', 'status' => $status]);
    $tenant = Tenant::query()->where('slug', $slug)->sole();

    if ($number !== null) {
        $read = TaxNumber::tryFrom($number) ?? throw new LogicException('A test number that is none.');
        app(BusinessRecords::class)->save($tenant, $read, []);

        if ($answer !== null) {
            app(BusinessRecords::class)->settle($tenant->id, $read->number, $answer);
        }
    }

    return $tenant;
}

/** @return array<string, list<string>> */
function reviewReasons(): array
{
    $reasons = [];

    foreach (app(BusinessReview::class)->page(1)['rows'] as $row) {
        $reasons[$row['slug']] = $row['reasons'];
    }

    ksort($reasons);

    return $reasons;
}

/**
 * @param  array<string, string>  $body
 * @return TestResponse<Response>
 */
function businessesPost(TestCase $test, string $path, array $body = []): TestResponse
{
    return $test->actingAs(addOperator(), ConsoleSession::GUARD)->withSession(freshConsoleSession())->post(consoleUrl($path), $body);
}

/** @return TestResponse<Response> */
function businessesGet(TestCase $test, string $path, ?Operator $operator = null): TestResponse
{
    return $test->actingAs($operator ?? addOperator(), ConsoleSession::GUARD)->withSession(freshConsoleSession())->get(consoleUrl($path));
}

it('lists a business for each reason it gives and no other business', function () {
    reviewRow('hair', '094014201', FakeBusinessRegistry::salon());
    reviewRow('waiting', '000000050');
    reviewRow('unknown', '000000128', new RegistryAnswer(null));
    reviewRow('stopped', '000000190', FakeBusinessRegistry::salon(active: false));
    reviewRow('butcher', '000000269', FakeBusinessRegistry::salon(['47220000']));
    reviewRow('cyprus', '10259033P');
    reviewRow('first', '000000337', FakeBusinessRegistry::salon());
    reviewRow('second', '000000337', FakeBusinessRegistry::salon());
    $worn = reviewRow('worn', '000000405');
    DB::table('business_details')->where('tenant_id', $worn->id)->update(['lookups' => BusinessRecords::LOOKUPS_MAX]);
    reviewRow('nothing', null);

    expect(reviewReasons())->toBe([
        'butcher' => ['activity'], 'cyprus' => ['abroad'], 'first' => ['shared'], 'second' => ['shared'],
        'stopped' => ['inactive'], 'unknown' => ['not_found'], 'worn' => ['unanswered'],
    ])->and(app(BusinessReview::class)->missing())->toBe(1)
        ->and(array_map(fn (int $page): int => count(app(BusinessReview::class)->page($page)['rows']), [1, 2]))->toBe([7, 0]);
});

it('takes a business off the list when its activity joins the list of relevant ones, and records it', function () {
    reviewRow('butcher', '000000269', FakeBusinessRegistry::salon(['47220000', '10110000']));
    expect(reviewReasons())->toBe(['butcher' => ['activity']]);

    businessesPost($this, '/businesses/activities', ['code' => '47.22', 'label' => ' Butchers '])->assertRedirect(consoleUrl('/businesses'))->assertSessionHas('flash.message', BusinessesController::ADDED);

    expect(reviewReasons())->toBe([])
        ->and(DB::table('relevant_activities')->where('code', '4722')->value('label'))->toBe('Butchers')
        ->and(DB::table('platform_audit_log')->where('action', 'activity_added')->value('payload'))->toBe('{"activity": "4722"}');
});

it('says a code is already listed, refuses one that is none, and removes one', function () {
    businessesPost($this, '/businesses/activities', ['code' => '9621', 'label' => 'Hair'])->assertSessionHas('flash.message', BusinessesController::ALREADY_ADDED);
    $this->post(consoleUrl('/businesses/activities'), ['code' => '9', 'label' => ''])->assertSessionHasErrors(['code', 'label']);

    $id = DB::table('relevant_activities')->where('code', '9621')->value('id');
    assert(is_int($id));
    $this->post(consoleUrl('/businesses/activities/'.$id.'/remove'))->assertSessionHas('flash.message', BusinessesController::REMOVED);
    $this->post(consoleUrl('/businesses/activities/'.$id.'/remove'))->assertNotFound();

    expect(DB::table('platform_audit_log')->where('action', 'activity_removed')->count())->toBe(1)
        ->and(DB::table('platform_audit_log')->where('action', 'activity_added')->count())->toBe(0);
});

it('lets a business be once, with one audit row, until its number changes', function () {
    $tenant = reviewRow('unknown', '000000128', new RegistryAnswer(null));
    businessesPost($this, '/businesses/unknown/review')->assertRedirect(consoleUrl('/businesses'))->assertSessionHas('flash.message', BusinessesController::LET_BE);
    $this->post(consoleUrl('/businesses/unknown/review'))->assertSessionHas('flash.message', BusinessesController::ALREADY_LET_BE);
    $this->post(consoleUrl('/businesses/nobody/review'))->assertNotFound();

    expect(reviewReasons())->toBe([])
        ->and(app(BusinessReview::class)->reasons($tenant))->toBe(['not_found'])
        ->and(DB::table('platform_audit_log')->where('action', 'business_reviewed')->where('tenant_id', $tenant->id)->count())->toBe(1);

    app(BusinessRecords::class)->save($tenant, TaxNumber::tryFrom('10259033P') ?? throw new LogicException, []);
    expect(reviewReasons())->toBe(['unknown' => ['abroad']]);
});

it('asks the registry again from the business\'s own page, and not while it is off or where there is no Greek number', function () {
    Queue::fake([CheckBusiness::class]);
    $registry = new FakeBusinessRegistry(null);
    app()->instance(BusinessRegistry::class, $registry);
    $tenant = reviewRow('unknown', '000000128', new RegistryAnswer(null));
    reviewRow('cyprus', '10259033P');

    businessesPost($this, '/tenants/unknown/business-check')->assertRedirect(consoleUrl('/tenants/unknown'))->assertSessionHas('flash.message', BusinessesController::ASKED);
    Queue::assertPushed(CheckBusiness::class, 1);
    expect(DB::table('business_details')->where('tenant_id', $tenant->id)->value('lookup_state'))->toBeNull();

    $this->post(consoleUrl('/tenants/cyprus/business-check'))->assertSessionHas('flash.message', BusinessesController::NOT_ASKED);
    $registry->on = false;
    $this->post(consoleUrl('/tenants/unknown/business-check'))->assertSessionHas('flash.message', BusinessesController::REGISTRY_OFF);
    Queue::assertPushed(CheckBusiness::class, 1);

    expect(DB::table('platform_audit_log')->where('action', 'business_rechecked')->count())->toBe(1);
});

it('renders the screen and the business\'s card on its own page', function () {
    seedDemo();
    DB::table('business_details')->delete();
    $luna = Tenant::query()->where('slug', 'luna')->sole();
    app(BusinessRecords::class)->save($luna, TaxNumber::tryFrom('10259033P') ?? throw new LogicException, []);

    businessesGet($this, '/businesses')->assertOk()->assertInertia(fn (Assert $page) => $page->component('console/Businesses')
        ->where('registry_on', false)->where('businesses.total', 1)->where('businesses.rows.0.tax_id', 'CY10259033P')->where('missing', 1)->where('subscribers', 0)->has('activities', 16)->etc());
    $this->get(consoleUrl('/tenants/luna'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('business.tax_id', 'CY10259033P')->where('business.reasons', ['abroad'])->where('business.askable', false)->etc());
});

it('downloads the owners who asked for news, each with a working link of their own that stops them', function () {
    seedDemo();
    $owner = tenantUserId();
    DB::table('users')->where('id', $owner)->update(['email_verified_at' => '2026-10-01 09:00+00']);
    app(MarketingList::class)->join($owner, new MarketingConsent);

    $file = businessesGet($this, '/businesses/news.csv')->assertOk()->streamedContent();
    $lines = explode("\n", trim($file));

    expect($lines)->toHaveCount(2)->and($lines[1])->toStartWith('owner@luna.example,')->and(preg_match('~http\S+signature=\w+~', $lines[1], $link))->toBe(1);
    $this->post($link[0] ?? '')->assertOk();
    expect(app(MarketingList::class)->count())->toBe(0);
});
