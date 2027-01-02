<?php

use App\Application\Clock;
use App\Application\Notification\PlatformMessage;
use App\Application\Notification\PlatformMessenger;
use App\Domain\Enum\BookingSource;
use App\Http\ConsoleSession;
use App\Http\HoldSource;
use App\Http\Middleware\ServeOwnDomain;
use App\OwnDomain\CloudflareHostnames;
use App\OwnDomain\DomainProblem;
use App\OwnDomain\DomainProof;
use App\OwnDomain\DomainRecord;
use App\OwnDomain\DomainRefused;
use App\OwnDomain\HostName;
use App\OwnDomain\OwnDomain;
use App\OwnDomain\OwnDomains;
use App\OwnDomain\OwnDomainStatus;
use App\Tenancy\Slug;
use App\Tenancy\Tenant;
use App\Tenancy\TenantUrls;
use App\Tenancy\VisitedOrigin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request as Asked;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\FixedClock;
use Tests\Support\RecordingPlatformMessages;

pest()->use(RefreshDatabase::class);

/*
 * A business's own domain: what the owner may type, the way a domain goes live, stops and comes
 * back, whose visitors see which address, and what the Worker's headers may say. The provider is
 * Cloudflare's adapter over a faked client, so what is asked of it is read whole.
 */

beforeEach(function () {
    $this->withoutVite();
    config([
        'own_domains.provider' => 'cloudflare',
        'own_domains.cloudflare' => ['zone' => 'zone-1', 'token' => 'token-1'],
        'own_domains.worker_secret' => str_repeat('s', 40),
    ]);
    app()->instance(Clock::class, FixedClock::at('2026-10-15 09:00'));
    $this->tenant = provisionTenant('oldowl')->tenant;
    DB::update('update tenants set own_domain_since = now() where id = ?', [$this->tenant->id]);
});

/** The tenant's domain as a row written straight in. */
function ownDomain(Tenant $tenant, string $status = 'live', string $host = 'www.oldowl.gr'): void
{
    DB::insert('insert into own_domains (tenant_id, host, status, provider_ref) values (?, ?, ?, ?)', [$tenant->id, $host, $status, 'ref-1']);
}

/**
 * The kinds of the platform's messages sent from here on, read by calling the answer, for the one
 * owner this gives the tenant.
 *
 * @return Closure(): list<string>
 */
function spiedPlatformMails(Tenant $tenant): Closure
{
    DB::table('users')->where('tenant_id', $tenant->id)->delete();
    DB::insert("insert into users (tenant_id, name, email, password, role) values (?, 'Ana', 'ana@oldowl.example', 'x', 'owner')", [$tenant->id]);
    $sent = new RecordingPlatformMessages;
    app()->instance(PlatformMessenger::class, $sent);

    return fn (): array => array_map(fn (PlatformMessage $message): string => $message->kind->value, $sent->sent);
}

/**
 * Cloudflare and the domain as the fake answers them: the hostname's two statuses, whether the
 * domain opens our page, and the business its DNS record names, where it has one.
 */
function outside(string $status = 'active', string $certificate = 'active', bool $opens = true, ?string $names = 'oldowl'): void
{
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(function (Asked $asked) use ($status, $certificate, $opens, $names) {
        if (str_starts_with($asked->url(), DomainRecord::RESOLVER)) {
            parse_str((string) parse_url($asked->url(), PHP_URL_QUERY), $query);
            $answer = ['name' => $query['name'], 'type' => 5, 'data' => $names === null ? '' : recordOf($names).'.'];

            return Http::response($names === null ? ['Status' => 3] : ['Status' => 0, 'Answer' => [$answer]]);
        }

        if (! str_starts_with($asked->url(), CloudflareHostnames::API)) {
            $host = (string) parse_url($asked->url(), PHP_URL_HOST);

            return $opens ? Http::response(app(DomainProof::class)->word(HostName::stored($host))) : throw new ConnectionException('No such host.');
        }

        return match (true) {
            $asked->method() === 'GET' && str_contains($asked->url(), '?') => Http::response(['result' => []]),
            $asked->method() === 'POST' => Http::response(['result' => ['id' => 'ref-1']], 201),
            default => Http::response(['result' => ['id' => 'ref-1', 'status' => $status, 'ssl' => ['status' => $certificate]]]),
        };
    });
}

/** The value a business is given for its DNS record. */
function recordOf(string $slug): string
{
    $key = DB::table('tenants')->where('slug', $slug)->value('own_domain_key');

    return 'connect-'.(is_string($key) ? $key : throw new LogicException('The tenant has no key.')).'.'.app(TenantUrls::class)->centralHost();
}

function domains(): OwnDomains
{
    return app(OwnDomains::class);
}

/** The domain the tenant holds, which the case knows is there. */
function heldDomain(Tenant $tenant): OwnDomain
{
    return domains()->of($tenant) ?? throw new LogicException('The tenant holds no domain.');
}

function typedHost(string $words): ?string
{
    return HostName::typed($words, app(TenantUrls::class), false)?->value;
}

it('reads what an owner types as the host to connect', function (string $words, ?string $host) {
    config(['app.url' => 'https://kleise.test']);
    expect(typedHost($words))->toBe($host);
})->with([
    ['oldowl.gr', 'www.oldowl.gr'],
    ['  https://OldOwl.gr/book?x=1 ', 'www.oldowl.gr'],
    ['www.oldowl.gr.', 'www.oldowl.gr'],
    ['book.oldowl.gr', 'book.oldowl.gr'],
    ['oldowl.com.gr', 'www.oldowl.com.gr'],
    ["\u{03BA}\u{03BF}\u{03C5}\u{03C1}\u{03B5}\u{03AF}\u{03BF}.gr", 'www.xn--kxaloucj1a.gr'],
    ['oldowl', null],
    ['com.gr', null],
    ['10.0.0.1', null],
    ['old owl.gr', null],
    ['me@oldowl.gr', null],
    ['-old.gr', null],
    ['shop.kleise.test', null],
    ['kleise.test', null],
    ['www.kleise.test', null],
    ['oldowl.localhost', null],
    ['', null],
]);

it('names the DNS record and the bought domain of a host', function (string $host, string $label, string $domain) {
    expect(HostName::stored($host)->label())->toBe($label)->and(HostName::stored($host)->domain())->toBe($domain);
})->with([
    ['www.oldowl.gr', 'www', 'oldowl.gr'],
    ['www.oldowl.com.gr', 'www', 'oldowl.com.gr'],
    ['my.book.oldowl.co.uk', 'my.book', 'oldowl.co.uk'],
]);

it('goes live once the certificate is there and the domain opens our page, and tells the owners once', function () {
    $mails = spiedPlatformMails($this->tenant);
    outside('pending', 'pending_validation', false);
    $domain = domains()->connect($this->tenant, HostName::stored('www.oldowl.gr'));
    expect($domain->status)->toBe(OwnDomainStatus::Pending)->and($domain->problem)->toBe(DomainProblem::Record);

    outside('active', 'pending_validation', false);
    expect(domains()->check($domain)->problem)->toBe(DomainProblem::Certificate);

    outside('active', 'active', false);
    expect(domains()->check($domain)->problem)->toBe(DomainProblem::Unreachable);

    outside();
    $domain = domains()->check($domain);
    domains()->check($domain);
    expect($domain->status)->toBe(OwnDomainStatus::Live)->and($domain->problem)->toBeNull()->and($mails())->toBe(['domain_ready']);
});

it('stops after three misses in a row, tells the owners once, and comes back by itself', function () {
    $mails = spiedPlatformMails($this->tenant);
    ownDomain($this->tenant);
    outside('moved', 'active', false);
    domains()->check(heldDomain($this->tenant));
    domains()->check(heldDomain($this->tenant));
    expect(heldDomain($this->tenant)->status)->toBe(OwnDomainStatus::Live);
    domains()->check(heldDomain($this->tenant));
    domains()->check(heldDomain($this->tenant));
    expect(heldDomain($this->tenant)->status)->toBe(OwnDomainStatus::Failing)->and($mails())->toBe(['domain_stopped']);

    outside();
    expect(domains()->check(heldDomain($this->tenant))->status)->toBe(OwnDomainStatus::Live)->and($mails())->toBe(['domain_stopped', 'domain_ready']);
});

it('registers again a hostname the provider has forgotten', function () {
    ownDomain($this->tenant, 'pending');
    Http::fake([
        DomainRecord::RESOLVER.'*' => Http::response(['Status' => 0, 'Answer' => [['name' => 'www.oldowl.gr', 'type' => 5, 'data' => recordOf('oldowl')]]]),
        CloudflareHostnames::API.'/*' => Http::response([], 404),
    ]);
    expect(domains()->check(heldDomain($this->tenant))->problem)->toBe(DomainProblem::Unknown)->and(heldDomain($this->tenant)->providerRef)->toBeNull();

    outside();
    expect(domains()->check(heldDomain($this->tenant))->providerRef)->toBe('ref-1');
});

it('asks Cloudflare to start over where it gave up or the owner presses', function () {
    ownDomain($this->tenant, 'pending');
    outside('pending', 'pending_validation', false);
    domains()->check(heldDomain($this->tenant));
    Http::assertNotSent(fn (Asked $asked) => $asked->method() === 'PATCH');
    domains()->check(heldDomain($this->tenant), again: true);
    Http::assertSent(fn (Asked $asked) => $asked->method() === 'PATCH' && $asked['ssl'] === ['method' => 'http', 'type' => 'dv', 'settings' => ['min_tls_version' => '1.2']]);
});

it('refuses a domain it cannot connect', function () {
    outside();
    $refused = function (Tenant $tenant, string $host): ?string {
        try {
            domains()->connect($tenant, HostName::stored($host));
        } catch (DomainRefused $refused) {
            return $refused->reason;
        }

        return null;
    };
    $other = provisionTenant('pier')->tenant;
    expect($refused($other, 'www.pier.gr'))->toBe('not_bought');
    DB::update('update tenants set own_domain_since = now() where id = ?', [$other->id]);
    ownDomain($this->tenant);
    expect($refused($other, 'www.oldowl.gr'))->toBe('taken')
        ->and($refused($this->tenant, 'www.second.gr'))->toBe('holds_one');
    config(['own_domains.provider' => '']);
    expect($refused($other, 'www.pier.gr'))->toBe('closed');
});

it('lets a domain nobody opened in a week, or a removed one, be connected by another business', function () {
    $other = provisionTenant('pier')->tenant;
    DB::update('update tenants set own_domain_since = now() where id = ?', [$other->id]);
    ownDomain($this->tenant, 'pending');
    DB::update("update own_domains set created_at = '2026-10-01 09:00+00'");
    outside(names: 'pier');
    expect(domains()->connect($other, HostName::stored('www.oldowl.gr'))->tenantId)->toBe($other->id);
    domains()->remove($other);
    outside();
    expect(domains()->connect($this->tenant, HostName::stored('www.oldowl.gr'))->tenantId)->toBe($this->tenant->id);
});

it('connects a domain to the business its record names', function () {
    $other = provisionTenant('pier')->tenant;
    DB::update('update tenants set own_domain_since = now() where id = ?', [$other->id]);
    ownDomain($this->tenant);
    domains()->remove($this->tenant);
    expect(recordOf('pier'))->not->toBe(recordOf('oldowl'));

    outside();
    $claim = domains()->connect($other, HostName::stored('www.oldowl.gr'));
    expect($claim->status)->toBe(OwnDomainStatus::Pending)->and($claim->problem)->toBe(DomainProblem::Record)->and($claim->providerRef)->toBeNull();
    Http::assertNotSent(fn (Asked $asked) => str_starts_with($asked->url(), CloudflareHostnames::API));
    $this->get('http://www.oldowl.gr:8000/')->assertNotFound();
    $this->get('http://www.oldowl.gr:8000'.DomainProof::PATH)->assertNotFound();
    expect(domains()->check($claim, again: true)->status)->toBe(OwnDomainStatus::Pending);

    outside(names: 'pier');
    expect(domains()->check($claim)->status)->toBe(OwnDomainStatus::Live);
    $this->get(tenantUrl('pier', '/'))->assertRedirect('http://www.oldowl.gr:8000/');
});

it('connects the same business again over the record it already has', function () {
    ownDomain($this->tenant);
    domains()->remove($this->tenant);
    outside();
    expect(domains()->connect($this->tenant, HostName::stored('www.oldowl.gr'))->status)->toBe(OwnDomainStatus::Live);
});

it('takes no answer of the resolver but the host\'s own record for it', function (array $answer, int $status, DomainProblem $problem) {
    ownDomain($this->tenant, 'pending');
    Http::preventStrayRequests();
    Http::fake([DomainRecord::RESOLVER.'*' => Http::response($answer, $status)]);
    expect(domains()->check(heldDomain($this->tenant))->problem)->toBe($problem);
})->with([
    'no such name' => [['Status' => 3], 200, DomainProblem::Record],
    'a name without a record' => [['Status' => 0], 200, DomainProblem::Record],
    'the platform\'s shared name' => [['Status' => 0, 'Answer' => [['name' => 'www.oldowl.gr.', 'type' => 5, 'data' => 'connect.kleise.test.']]], 200, DomainProblem::Record],
    'the resolver failing' => [['Status' => 2], 200, DomainProblem::Unknown],
    'the resolver away' => [[], 503, DomainProblem::Unknown],
]);

it('lets a removed domain go at the provider and then forgets it', function () {
    ownDomain($this->tenant);
    domains()->remove($this->tenant);
    expect(domains()->of($this->tenant))->toBeNull();
    Http::fake([CloudflareHostnames::API.'/*' => Http::sequence()->push([], 500)->push(['result' => ['id' => 'ref-1']])]);
    expect(Artisan::call('domains:check'))->toBe(0)->and(DB::table('own_domains')->count())->toBe(1);
    expect(Artisan::call('domains:check'))->toBe(0)->and(DB::table('own_domains')->count())->toBe(0);
});

it('checks the paid domains alone, and a long wait once an hour', function () {
    ownDomain($this->tenant);
    expect(domains()->due())->toHaveCount(1);
    DB::update("update own_domains set status = 'pending', created_at = '2026-10-01 09:00+00', checked_at = '2026-10-15 08:40+00'");
    expect(domains()->due())->toBe([]);
    DB::update("update own_domains set checked_at = '2026-10-15 08:00+00'");
    expect(domains()->due())->toHaveCount(1);
    DB::update('update tenants set own_domain_since = null');
    expect(domains()->due())->toBe([]);
});

it('shows the booking page on the domain, and every address on it is the domain\'s', function () {
    ownDomain($this->tenant);
    $page = $this->get('http://www.oldowl.gr:8000/')->assertOk()->getContent();
    expect($page)->toContain('http://www.oldowl.gr:8000/embed.js')
        ->toContain('<link rel="canonical" href="http://www.oldowl.gr:8000/"')
        ->not->toContain(tenantUrl('oldowl', ''));
    $this->get('http://www.oldowl.gr:8000/en')->assertOk();
    $this->get('http://www.oldowl.gr:8000/embed.js')->assertOk();
    $this->get('http://www.oldowl.gr:8000/api/v1/config')->assertOk();
    $this->get('http://www.oldowl.gr:8000/my-bookings')->assertOk()->assertDontSee(tenantUrl('oldowl', ''));
});

it('keeps a redirect between a customer\'s pages on the domain', function () {
    ownDomain($this->tenant);
    $this->post('http://www.oldowl.gr:8000/el/my-bookings/link', ['email' => 'ana@example.com'])->assertRedirect('http://www.oldowl.gr:8000/el/my-bookings');
});

it('words an unknown address of the domain with a way home on the domain', function () {
    ownDomain($this->tenant);
    $this->get('http://www.oldowl.gr:8000/nothing')->assertNotFound()->assertSee('http://www.oldowl.gr:8000/', false)->assertDontSee(tenantUrl('oldowl', ''), false);
});

it('sends the admin and the signed links of the emails to the subdomain', function (string $path) {
    ownDomain($this->tenant);
    $this->get('http://www.oldowl.gr:8000'.$path)->assertRedirect(tenantUrl('oldowl', $path));
    $this->post('http://www.oldowl.gr:8000'.$path)->assertNotFound();
})->with(['/admin', '/admin/login', '/en/decide/x/approve?signature=1', '/el/pay/x/link?signature=1', '/probe']);

it('sends the subdomain\'s public pages to a live domain and nothing else', function () {
    ownDomain($this->tenant);
    $this->get(tenantUrl('oldowl', '/el?service=3'))->assertRedirect('http://www.oldowl.gr:8000/el?service=3')->assertHeader('Cache-Control', 'no-store, private');
    $this->get(tenantUrl('oldowl', '/terms'))->assertRedirect('http://www.oldowl.gr:8000/terms');
    $this->get(tenantUrl('oldowl', '/embed.js'))->assertOk();
    $this->get(tenantUrl('oldowl', '/my-bookings'))->assertOk();
    $this->get(tenantUrl('oldowl', '/admin/login'))->assertOk();
});

it('falls back to the subdomain while the domain does not serve', function (string $change) {
    ownDomain($this->tenant);
    DB::statement($change);
    $this->get(tenantUrl('oldowl', '/'))->assertOk();
    $this->get('http://www.oldowl.gr:8000/en?x=1')->assertRedirect(tenantUrl('oldowl', '/en?x=1'));
})->with([
    'the add-on off' => 'update tenants set own_domain_since = null',
    'no subscription' => "update tenants set subscription_state = 'canceled'",
    'waiting' => "update own_domains set status = 'pending'",
    'removed' => 'update own_domains set removed_at = now()',
]);

it('shows the page on a domain that stopped while the subdomain keeps its own visitors', function () {
    ownDomain($this->tenant, 'failing');
    $this->get('http://www.oldowl.gr:8000/')->assertOk();
    $this->get(tenantUrl('oldowl', '/'))->assertOk();
});

it('answers the proof on a domain still waiting, and a 404 on a host it does not know', function () {
    ownDomain($this->tenant, 'pending');
    $this->get('http://www.oldowl.gr:8000'.DomainProof::PATH)->assertOk()->assertSee(app(DomainProof::class)->word(HostName::stored('www.oldowl.gr')));
    $this->get('http://www.unknown.gr:8000/')->assertNotFound();
});

it('believes the Worker\'s headers beside the secret alone', function () {
    ownDomain($this->tenant);
    $carried = fn (string $secret) => $this->withHeaders([ServeOwnDomain::SECRET => $secret, ServeOwnDomain::HOST => 'www.oldowl.gr', ServeOwnDomain::VISITOR => '203.0.113.9'])->get(tenantUrl('connect', '/embed.js'));
    $carried(str_repeat('s', 40))->assertOk()->assertHeader('CDN-Cache-Control', 'no-store');
    expect(request()->ip())->toBe('203.0.113.9');
    $carried('wrong')->assertNotFound();
    config(['own_domains.worker_secret' => 'short']);
    $carried('short')->assertNotFound();
});

it('counts a booking made on the domain as the page\'s own', function () {
    ownDomain($this->tenant);
    $request = Request::create('http://www.oldowl.gr:8000/api/v1/holds', 'POST');
    $request->headers->set('Origin', 'http://www.oldowl.gr:8000');
    VisitedOrigin::put($request, 'http://www.oldowl.gr:8000');
    $origin = app(TenantUrls::class)->forVisitor($request)->origin(Slug::of('oldowl'));
    expect(HoldSource::of($request, $origin))->toBe(BookingSource::Hosted);
});

it('switches the add-on from the console with an audit row, once per change', function () {
    DB::update('update tenants set own_domain_since = null');
    $operator = addOperator();
    $switch = fn (bool $on) => $this->actingAs($operator, ConsoleSession::GUARD)->withSession(freshConsoleSession())->post(consoleUrl('/tenants/oldowl/own-domain'), ['on' => $on])->assertRedirect(consoleUrl('/tenants/oldowl'));
    $switch(true);
    $switch(true);
    expect(domains()->bought($this->tenant))->toBeTrue();
    $switch(false);
    expect(domains()->bought($this->tenant))->toBeFalse()
        ->and(DB::table('platform_audit_log')->where('action', 'own_domain_changed')->count())->toBe(2);
});
