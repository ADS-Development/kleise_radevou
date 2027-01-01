<?php

use App\Application\Clock;
use App\Http\ConsoleSession;
use App\Http\Controllers\Console\SecondStepController;
use App\Platform\Operator;
use App\Platform\SecondStep;
use App\Platform\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ConsoleCode;
use Tests\Support\FixedClock;
use Tests\TestCase;

pest()->use(RefreshDatabase::class);

/*
 * The console's second sign-in step: the code after the password, setting an app up the first
 * time, and the recovery codes.
 */

beforeEach(function () {
    $this->withoutVite();
    app()->instance(Clock::class, FixedClock::at('2026-10-14 09:00'));
});

function typePassword(TestCase $test): void
{
    $test->post(consoleUrl('/login'), ['email' => 'pat@inbox.example', 'password' => 'operator password'])->assertRedirect(consoleUrl('/login/code'));
}

it('computes the codes the standard publishes', function (int $time, string $code) {
    expect(Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', intdiv($time, 30)))->toBe($code);
})->with([[59, '287082'], [1111111109, '081804'], [1234567890, '005924'], [20000000000, '353130']]);

it('opens no session on the password alone', function () {
    addOperator();
    typePassword($this);

    $this->assertGuest(ConsoleSession::GUARD);
    $this->get(consoleUrl('/'))->assertRedirect(consoleUrl('/login'));
    $this->get(consoleUrl('/login/code'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('console/SecondStep')->where('setup', null)->where('operator', null));
    expect(DB::table('platform_audit_log')->count())->toBe(0);
});

it('sends anyone who gave no password to the door, and a password given over ten minutes ago too', function () {
    addOperator();

    $this->get(consoleUrl('/login/code'))->assertRedirect(consoleUrl('/login'));
    $this->post(consoleUrl('/login/code'), ['code' => ConsoleCode::now()])->assertRedirect(consoleUrl('/login'));
    $this->assertGuest(ConsoleSession::GUARD);

    typePassword($this);
    app()->instance(Clock::class, FixedClock::at('2026-10-14 09:10'));
    Route::getRoutes()->getByName('console.login.code.attempt')?->flushController();
    $this->post(consoleUrl('/login/code'), ['code' => ConsoleCode::now()])->assertRedirect(consoleUrl('/login'));
    $this->assertGuest(ConsoleSession::GUARD);
});

it('takes the code a step either way, spaces and all, and no other', function (string $code, bool $taken) {
    $operator = addOperator();
    typePassword($this);
    $response = $this->post(consoleUrl('/login/code'), ['code' => $code]);

    if ($taken) {
        $response->assertRedirect(consoleUrl('/'));
        $this->assertAuthenticatedAs($operator, ConsoleSession::GUARD);
    } else {
        $response->assertSessionHasErrors('code');
        $this->assertGuest(ConsoleSession::GUARD);
    }
})->with([
    'now' => fn () => [ConsoleCode::now(), true],
    'with a space' => fn () => [substr(ConsoleCode::now(), 0, 3).' '.substr(ConsoleCode::now(), 3), true],
    'the last one' => fn () => [ConsoleCode::now(drift: -1), true],
    'an old one' => fn () => [ConsoleCode::now(drift: -3), false],
    'nothing' => [' ', false],
    'words' => ['hello', false],
]);

it('takes a code once', function () {
    addOperator();
    typePassword($this);
    $this->post(consoleUrl('/login/code'), ['code' => ConsoleCode::now()])->assertRedirect(consoleUrl('/'));
    $this->post(consoleUrl('/logout'));

    typePassword($this);
    $this->post(consoleUrl('/login/code'), ['code' => ConsoleCode::now()])->assertSessionHasErrors(['code' => SecondStepController::REFUSED]);
    $this->assertGuest(ConsoleSession::GUARD);
});

it('sets an app up at the first sign-in, shows ten recovery codes, and takes each of those once', function () {
    $operator = addOperator();
    app(SecondStep::class)->forget($operator);
    typePassword($this);

    $key = '';
    $this->get(consoleUrl('/login/code'))->assertOk()->assertInertia(function (Assert $page) use (&$key) {
        $page->component('console/SecondStep')->has('setup.qr')->where('setup.key', function (string $shown) use (&$key): bool {
            $key = str_replace(' ', '', $shown);

            return strlen($key) === 32;
        });
    });

    $this->post(consoleUrl('/login/code'), ['code' => 'wrong'])->assertSessionHasErrors('code');
    /** @var list<string> $codes */
    $codes = [];
    $this->post(consoleUrl('/login/code'), ['code' => ConsoleCode::now($key)])->assertOk()->assertInertia(function (Assert $page) use (&$codes) {
        $page->component('console/RecoveryCodes')->where('next', consoleUrl('/'))->where('codes', function (Collection $shown) use (&$codes): bool {
            $codes = array_values(array_filter($shown->all(), is_string(...)));

            return count($codes) === 10;
        });
    });
    $this->assertAuthenticatedAs($operator, ConsoleSession::GUARD);

    $row = (array) DB::table('operators')->sole();
    expect($row['totp_secret'])->not->toContain($key)
        ->and($row['recovery_codes'])->not->toContain($codes[0]);

    $this->post(consoleUrl('/logout'));
    typePassword($this);
    $this->post(consoleUrl('/login/code'), ['code' => strtolower($codes[0])])->assertRedirect(consoleUrl('/'));
    $this->post(consoleUrl('/logout'));
    typePassword($this);
    $this->post(consoleUrl('/login/code'), ['code' => $codes[0]])->assertSessionHasErrors('code');
});

it('answers 429 past ten codes for one operator, whatever address they come from', function () {
    addOperator();
    typePassword($this);

    foreach (range(1, 10) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.'.$i])->post(consoleUrl('/login/code'), ['code' => '000000'])->assertSessionHasErrors('code');
    }

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])->post(consoleUrl('/login/code'), ['code' => ConsoleCode::now()])
        ->assertStatus(429)
        ->assertInertia(fn (Assert $page) => $page->component('console/SecondStep')->where('refusal', SecondStepController::TOO_MANY));
    $this->assertGuest(ConsoleSession::GUARD);
});

it('forgets an app from the command line, for the operator named alone', function () {
    $operator = addOperator();

    expect(Artisan::call('console:reset-operator-second-step', ['--email' => 'nobody@inbox.example']))->toBe(2)
        ->and(app(SecondStep::class)->isSetUp($operator->refresh()))->toBeTrue()
        ->and(Artisan::call('console:reset-operator-second-step', ['--email' => 'pat@inbox.example']))->toBe(0)
        ->and(app(SecondStep::class)->isSetUp(Operator::query()->sole()))->toBeFalse();
});
