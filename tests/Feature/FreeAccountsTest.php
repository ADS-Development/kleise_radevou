<?php

use App\Application\Clock;
use App\Tenancy\TenantProvisioner;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\FixedClock;

pest()->use(RefreshDatabase::class);

/*
 * While the plans are not sold every account is free: a signup opens with everything and no end, no
 * sweep freezes or closes an account over a payment, and tenant:free moves the accounts of before.
 */

beforeEach(function () {
    config(['billing.plans_sold' => false]);
    app()->instance(Clock::class, FixedClock::at('2026-10-01 09:00'));
});

/** @param  array<string, mixed>  $columns */
function accountIn(string $slug, array $columns): int
{
    $id = provisionTenant($slug)->tenant->id;
    DB::table('tenants')->where('id', $id)->update($columns);

    return $id;
}

/** @return array<array-key, mixed> */
function accountShape(string $slug): array
{
    return (array) DB::table('tenants')->where('slug', $slug)->select('status', 'subscription_state', 'entitlements', 'trial_ends_at', 'plan_ref', 'grace_ends_at')->sole();
}

const FREE_SHAPE = ['status' => 'active', 'subscription_state' => 'active', 'entitlements' => '{staff}', 'trial_ends_at' => null, 'plan_ref' => null, 'grace_ends_at' => null];

it('opens a signup\'s account free with every feature and no end', function () {
    $reserved = app(TenantProvisioner::class)->reserve(signupFor('acme'));
    app(TenantProvisioner::class)->provisionClaimedSignup($reserved->id, fn (Connection $db) => null);
    expect(accountShape('acme'))->toBe(FREE_SHAPE);
});

it('ends, freezes and closes nothing over a payment, whatever shape an account was left in', function () {
    accountIn('trial', ['subscription_state' => 'trial', 'trial_ends_at' => '2026-10-02 09:00+00']);
    accountIn('ended', ['subscription_state' => 'canceled', 'trial_ends_at' => '2026-06-01 09:00+00']);
    accountIn('former', ['subscription_state' => 'canceled', 'updated_at' => '2026-06-01 09:00+00']);
    accountIn('grace', ['subscription_state' => 'grace', 'grace_ends_at' => '2026-09-01 09:00+00']);
    $before = array_map(accountShape(...), ['trial', 'ended', 'former', 'grace']);
    app()->instance(Clock::class, FixedClock::at('2026-10-03 09:00'));

    foreach (['billing:lapse', 'trial:notify', 'retention:sweep'] as $command) {
        expect(Artisan::call($command))->toBe(0);
    }

    expect(array_map(accountShape(...), ['trial', 'ended', 'former', 'grace']))->toBe($before);
});

it('lists first and then moves the accounts of before, and leaves those that may still be charged', function () {
    accountIn('trial', ['subscription_state' => 'trial', 'trial_ends_at' => '2026-10-02 09:00+00']);
    $former = accountIn('former', ['subscription_state' => 'canceled', 'plan_ref' => 'price_staff_test']);
    $paying = accountIn('paying', ['subscription_state' => 'active', 'plan_ref' => 'price_floor_test']);
    $choosing = accountIn('choosing', ['subscription_state' => 'trial', 'trial_ends_at' => '2026-10-02 09:00+00']);
    accountIn('narrow', ['entitlements' => '{}']);
    accountIn('closing', ['subscription_state' => 'canceled', 'status' => 'closing', 'closing_at' => '2026-09-20 09:00+00']);
    accountIn('free', ['entitlements' => '{staff}']);
    DB::table('subscriptions')->insert([
        ['tenant_id' => $former, 'provider_customer_id' => 'cus_former', 'provider_subscription_id' => 'sub_former', 'status' => 'canceled'],
        ['tenant_id' => $paying, 'provider_customer_id' => 'cus_paying', 'provider_subscription_id' => 'sub_paying', 'status' => 'active'],
    ]);
    DB::table('subscriptions')->insert(['tenant_id' => $choosing, 'provider_customer_id' => 'cus_choosing', 'checkout_session_id' => 'cs_1', 'checkout_url' => 'https://pay.test', 'checkout_opened_at' => '2026-10-01 08:00+00']);
    $slugs = ['trial', 'former', 'paying', 'choosing', 'narrow', 'closing'];
    $before = array_map(accountShape(...), $slugs);

    Artisan::call('tenant:free');
    expect(Artisan::output())->toContain('3 would become free, 3 left')
        ->and(array_map(accountShape(...), $slugs))->toBe($before);

    Artisan::call('tenant:free', ['--apply' => true]);
    expect(Artisan::output())->toContain('3 made free, 3 left')->toContain('cus_former')
        ->and(accountShape('trial'))->toBe(FREE_SHAPE)
        ->and(accountShape('former'))->toBe(FREE_SHAPE)
        ->and(accountShape('narrow'))->toBe(FREE_SHAPE)
        ->and(array_map(accountShape(...), ['paying', 'choosing', 'closing']))->toBe([$before[2], $before[3], $before[5]])
        ->and(DB::table('subscriptions')->orderBy('provider_customer_id')->pluck('provider_customer_id')->all())->toBe(['cus_choosing', 'cus_paying']);

    // The checkout left open a day is gone.
    app()->instance(Clock::class, FixedClock::at('2026-10-02 09:00'));
    Artisan::call('tenant:free', ['--apply' => true]);
    expect(accountShape('choosing'))->toBe(FREE_SHAPE);
});

it('gives nothing away while the plans are sold', function () {
    config(['billing.plans_sold' => true]);
    accountIn('narrow', ['entitlements' => '{}']);
    expect(Artisan::call('tenant:free', ['--apply' => true]))->toBe(1)->and(accountShape('narrow')['entitlements'])->toBe('{}');
});
