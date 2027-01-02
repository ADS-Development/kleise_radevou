<?php

use App\Application\Clock;
use App\Http\Controllers\Admin\ForgotPasswordController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Requests\ForgotPasswordRequest;
use App\Models\User;
use App\Platform\PasswordLinks;
use App\Providers\AppServiceProvider;
use App\Site\SiteLanguage;
use App\Tenancy\Role;
use App\Tenancy\Team;
use App\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Email;
use Tests\Support\FixedClock;
use Tests\TestCase;

pest()->use(RefreshDatabase::class);

/*
 * The forgotten password: the sign-in page's own way to a set-password link. Its POST answers every
 * address alike and mails the tenant's user of that address, and nobody else, a link that works
 * once inside an hour, which SetPasswordTest's page then sets. The mail goes out after the response
 * has been sent, which the test client runs at the end of the request.
 */

beforeEach(function () {
    $this->withoutVite();
    app()->instance(Clock::class, FixedClock::at('2026-10-14 09:00'));
    provisionTenant('luna', ['name' => 'Luna Hair Studio', 'ownerEmail' => 'owner@luna.example', 'ownerPassword' => 'the old password']);
    provisionTenant('pier', ['name' => 'Pier Physiotherapy', 'ownerEmail' => 'owner@pier.example', 'ownerPassword' => 'pier old password']);
    DB::table('users')->update(['email_verified_at' => '2026-10-01 09:00:00+00']);
});

/**
 * @return TestResponse<Response>
 */
function forgotPost(TestCase $test, mixed $email, string $slug = 'luna'): TestResponse
{
    return $test->post(tenantUrl($slug, '/admin/forgot-password'), ['email' => $email]);
}

/**
 * Every mail sent since the last read.
 *
 * @return list<Email>
 */
function forgotMails(): array
{
    $transport = Mail::mailer()->getSymfonyTransport();
    assert($transport instanceof ArrayTransport);
    $mails = [];

    /** @var SentMessage $sent */
    foreach ($transport->messages()->all() as $sent) {
        $message = $sent->getOriginalMessage();
        assert($message instanceof Email);
        $mails[] = $message;
    }

    $transport->flush();

    return $mails;
}

/**
 * The link's token in a mail's text.
 */
function forgotToken(Email $mail, string $slug = 'luna'): string
{
    $body = $mail->getTextBody();
    assert(is_string($body));

    return preg_match('~'.preg_quote(tenantUrl($slug, '/admin/set-password/'), '~').'([0-9a-f]{64})~', $body, $found) === 1 ? $found[1] : throw new LogicException('No link in the mail.');
}

it('renders the form for a visitor, with nothing sent yet', function () {
    $this->get(tenantUrl('luna', '/admin/forgot-password'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/ForgotPassword')->where('refusal', null)->where('sent', false));
});

it('mails the user a link that sets a new password once, the old one working until then', function () {
    forgotMails();
    forgotPost($this, 'Owner@Luna.example')->assertRedirect(tenantUrl('luna', '/admin/forgot-password'));
    $this->get(tenantUrl('luna', '/admin/forgot-password'))->assertInertia(fn (Assert $page) => $page->where('sent', true));
    $this->get(tenantUrl('luna', '/admin/forgot-password'))->assertInertia(fn (Assert $page) => $page->where('sent', false));

    $mails = forgotMails();
    expect($mails)->toHaveCount(1)
        ->and($mails[0]->getTo()[0]->getAddress())->toBe('owner@luna.example')
        ->and($mails[0]->getTextBody())->toContain(mailChoice('mail.set_password.window', 1));

    $token = forgotToken($mails[0]);
    $this->post(tenantUrl('luna', '/admin/login'), ['email' => 'owner@luna.example', 'password' => 'the old password'])->assertRedirect(tenantUrl('luna', '/admin'));
    $this->post(tenantUrl('luna', '/admin/logout'));
    $this->post(tenantUrl('luna', '/admin/set-password/'.$token), ['password' => 'a brand new password'])->assertRedirect(tenantUrl('luna', '/admin/login'));
    $this->post(tenantUrl('luna', '/admin/login'), ['email' => 'owner@luna.example', 'password' => 'the old password'])->assertSessionHasErrors('email');
    $this->post(tenantUrl('luna', '/admin/login'), ['email' => 'owner@luna.example', 'password' => 'a brand new password'])->assertRedirect(tenantUrl('luna', '/admin'));
});

it('lapses after an hour, and a newer link replaces the one before it', function () {
    forgotMails();
    forgotPost($this, 'owner@luna.example');
    forgotPost($this, 'owner@luna.example');
    [$first, $second] = forgotMails();
    $links = app(PasswordLinks::class);
    $luna = Tenant::query()->where('slug', 'luna')->sole();

    expect($links->live($luna, forgotToken($first)))->toBeFalse()
        ->and($links->live($luna, forgotToken($second)))->toBeTrue();

    app()->instance(Clock::class, FixedClock::at('2026-10-14 10:01'));
    expect(app(PasswordLinks::class)->live($luna, forgotToken($second)))->toBeFalse();
});

it('gives the same answer for an address with no account here, and changes and sends nothing for {case}', function (string $email) {
    forgotMails();
    $before = DB::table('users')->orderBy('id')->get()->toArray();
    $known = forgotPost($this, 'owner@luna.example');
    forgotMails();
    DB::table('users')->update(['password_link_hash' => null, 'password_link_expires_at' => null]);

    $answer = forgotPost($this, $email);

    expect($answer->getStatusCode())->toBe($known->getStatusCode())
        ->and($answer->getContent())->toBe($known->getContent())
        ->and($answer->headers->get('Location'))->toBe($known->headers->get('Location'))
        ->and(forgotMails())->toBe([])
        ->and(DB::table('users')->whereNotNull('password_link_hash')->count())->toBe(0)
        ->and(DB::table('users')->count())->toBe(count($before));
})->with([
    'nobody\'s address' => ['nobody@luna.example'],
    'another business\'s user' => ['owner@pier.example'],
]);

it('refuses what is no address on the field, for {case}', function (mixed $email) {
    forgotMails();
    forgotPost($this, $email)->assertSessionHasErrors(['email' => adminLine(ForgotPasswordRequest::INVALID)]);
    expect(forgotMails())->toBe([]);
})->with(['nothing' => [''], 'a word' => ['owner'], 'a list' => [['owner@luna.example']]]);

it('sends somebody invited, who has no password yet, the message for a first one', function () {
    app(Team::class)->invite(Tenant::query()->where('slug', 'luna')->sole(), 'Nikos', 'nikos@luna.example', Role::Manager);
    forgotMails();
    forgotPost($this, 'nikos@luna.example');

    expect(forgotMails()[0]->getTextBody())->toContain(mailChoice('mail.set_password.window_first', 1));
});

it('writes the mail in the user\'s own language', function () {
    User::query()->where('email', 'owner@luna.example')->update(['locale' => 'el']);
    forgotMails();
    forgotPost($this, 'owner@luna.example');

    expect(forgotMails()[0]->getTextBody())->toContain(mailChoice('mail.set_password.window', 1, SiteLanguage::Greek));
});

it('sends five links an hour to one mailbox, whoever asks, and then answers the form at 429, a user\'s address and nobody\'s alike', function (string $email) {
    for ($sent = 0; $sent < AppServiceProvider::FORGOT_PASSWORD_REQUESTS_PER_HOUR; $sent++) {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.'.$sent]);
        forgotPost($this, $email)->assertRedirect();
    }

    forgotMails();
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.99']);
    forgotPost($this, $email)->assertStatus(429)
        ->assertInertia(fn (Assert $page) => $page->component('auth/ForgotPassword')->where('refusal', adminLine(ForgotPasswordController::TOO_MANY)));
    expect(forgotMails())->toBe([]);
    forgotPost($this, 'somebody.else@luna.example')->assertRedirect();
})->with(['a user' => ['owner@luna.example'], 'nobody' => ['nobody@luna.example']]);

it('counts the sign-ins for one account wherever they come from, leaving another account its own count', function () {
    for ($sent = 0; $sent < AppServiceProvider::LOGIN_REQUESTS_PER_ACCOUNT; $sent++) {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.'.$sent]);
        $this->post(tenantUrl('luna', '/admin/login'), ['email' => 'owner@luna.example', 'password' => 'not it'])->assertSessionHasErrors('email');
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.99']);
    $this->post(tenantUrl('luna', '/admin/login'), ['email' => 'OWNER@luna.example', 'password' => 'the old password'])->assertStatus(429)
        ->assertInertia(fn (Assert $page) => $page->component('auth/Login')->where('refusal', adminLine(LoginController::TOO_MANY)));
    $this->post(tenantUrl('pier', '/admin/login'), ['email' => 'owner@pier.example', 'password' => 'pier old password'])->assertRedirect(tenantUrl('pier', '/admin'));
});
