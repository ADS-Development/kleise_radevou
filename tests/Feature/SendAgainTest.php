<?php

use App\Application\Clock;
use App\Application\Notification\Message;
use App\Application\Notification\MessageKey;
use App\Application\Notification\PlatformMessage;
use App\Application\Notification\PlatformMessageKind;
use App\Application\Notification\PlatformMessenger;
use App\Application\Notification\Recipient;
use App\Http\BookingTrail;
use App\Infrastructure\Db\BookingReader;
use App\Infrastructure\Notification\LaterTries;
use App\Jobs\SendAgain;
use App\Jobs\SendPlatformAgain;
use App\Retention\Erasure;
use App\Tenancy\Tenant;
use App\Tenancy\TenantStatus;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Tests\Support\FixedClock;
use Tests\Support\RefusingTransport;
use Tests\Support\SeamLog;
use Tests\TestCase;

pest()->use(DatabaseTruncation::class);

/*
 * What becomes of a message the mail server refused: it waits on the queue, is tried again, and
 * either leaves or is found lost. Over luna's real rows and the database queue, worked by a real
 * worker; the waits are skipped by making the waiting row due, never by sleeping.
 */

const RESEND_CUSTOMER = 'perpetua.vandersnoot@example.test';

/** A minute, five, fifteen, an hour and three: five tries. */
const RESEND_TRIES = 5;

beforeEach(function () {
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

/** Works everything due once. */
function resendWork(): void
{
    Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--tries' => 1, '--memory' => 0, '--no-interaction' => true]);
}

/** The next wait passed, without waiting it. */
function resendLater(): void
{
    DB::table('jobs')->update(['available_at' => time() - 1]);
    resendWork();
}

/**
 * A haircut booked and confirmed while the mail server refuses, so that the customer's
 * confirmation is the one message waiting to be tried again.
 *
 * @return array{uuid: string, token: string, works: TransportInterface}
 */
function resendRefused(TestCase $test): array
{
    seamSwitchOff(seamEveryKeyBut(MessageKey::Confirmed));
    $works = seamTransport();
    config()->set('queue.default', 'database');

    [$url, $body] = seamHold('Haircut');
    $held = seamHeld($test->postJson($url, $body));
    seamConfirm($test, $held['uuid'], $held['token']);

    seamMailer()->setSymfonyTransport(new RefusingTransport);
    resendWork();

    return [...$held, 'works' => $works];
}

/** @return list<int> */
function resendIds(string $uuid): array
{
    return array_values(DB::table('tenant_luna.bookings')->where('uuid', $uuid)->pluck('id')->map(fn (mixed $id): int => is_int($id) ? $id : 0)->all());
}

function resendLuna(): Tenant
{
    return Tenant::query()->where('slug', 'luna')->sole();
}

it('sends a refused message once the mail server is back, whole, and leaves nothing behind', function () {
    ['uuid' => $uuid, 'token' => $token, 'works' => $works] = resendRefused($this);

    $waiting = DB::table('jobs')->selectRaw('payload, available_at - created_at as wait')->sole();
    expect($waiting->wait)->toBe(60)
        // What waits names nobody and holds no link a reader of the table could open.
        ->and($waiting->payload)->toContain('SendAgain')->not->toContain(RESEND_CUSTOMER)->not->toContain($token);

    seamMailer()->setSymfonyTransport($works);
    resendLater();

    $mail = seamOnly();
    expect($mail->getTo()[0]->getAddress())->toBe(RESEND_CUSTOMER)
        ->and($mail->getTextBody())->toContain($uuid)->toContain($token)
        ->and($mail->getAttachments())->not->toBe([])
        ->and($mail->getReplyTo())->not->toBe([])
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});

it('waits longer before each try, and after the last leaves a failed job and one line, neither naming the customer', function () {
    ['uuid' => $uuid, 'token' => $token, 'works' => $works] = resendRefused($this);
    $log = new SeamLog;
    Log::swap($log);

    foreach ([300, 900, 3600, 10800] as $wait) {
        resendLater();
        $row = DB::table('jobs')->sole();
        expect($row->available_at)->toEqualWithDelta(time() + $wait, 5);
    }

    resendLater();

    $failed = DB::table('failed_jobs')->sole();
    $lost = array_values(array_filter($log->errors(), fn (array $line): bool => $line['message'] === SendAgain::LOST));

    expect(DB::table('jobs')->count())->toBe(0)
        ->and($lost)->toHaveCount(1)
        ->and($lost[0]['context'])->toBe(['tenant' => resendLuna()->id, 'key' => 'confirmed', 'booking' => $uuid])
        ->and($failed->exception)->toContain($uuid);

    foreach ([$failed->exception, $failed->payload, $log->text()] as $text) {
        expect($text)->not->toContain(RESEND_CUSTOMER)->not->toContain(substr($token, 0, 15));
    }

    // The booking's trail says so too, which is where the business reads it, by the message's key.
    $told = DB::table('tenant_luna.audit_log')->whereIn('booking_id', resendIds($uuid))->where('action', 'message_lost')->sole();
    expect($told->actor)->toBe('job:'.SendAgain::ACTOR)
        ->and($told->payload)->toBe('{"message_key": "confirmed"}')
        ->and(array_slice(app(BookingTrail::class)->of(resendLuna(), $uuid), -1)[0])->toMatchArray(['action' => 'message_lost', 'kind' => 'job', 'facts' => ['message_key' => 'confirmed']]);

    // And a person can still send it by hand.
    seamMailer()->setSymfonyTransport($works);
    Artisan::call('queue:retry', ['id' => [$failed->uuid]]);
    resendLater();
    expect(seamOnly()->getTo()[0]->getAddress())->toBe(RESEND_CUSTOMER);
});

it('ends quietly where the message stopped being worth sending', function (Closure $meanwhile) {
    ['uuid' => $uuid, 'works' => $works] = resendRefused($this);
    $meanwhile($uuid);

    seamMailer()->setSymfonyTransport($works);
    resendLater();

    expect(seamSent())->toBe([])
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
})->with([
    'the business switched it off' => [fn () => seamSwitchOff(seamEveryKeyBut())],
    'the business closed' => [fn () => DB::table('tenants')->where('slug', 'luna')->update(['status' => TenantStatus::Closed->value, 'slug' => null, 'closed_at' => now()])],
    'the customer was erased' => [fn (string $uuid) => app(Erasure::class)->bookings(resendLuna(), resendIds($uuid))],
]);

it('tries a reminder again only while the booking stands as it was reminded of', function (string $change, int $sent) {
    ['uuid' => $uuid] = resendRefused($this);
    DB::table('jobs')->delete();
    seamSwitchOff([]);
    $luna = resendLuna();
    $revision = app(BookingReader::class)->revision($luna, $uuid);
    $works = new ArrayTransport;
    seamMailer()->setSymfonyTransport($works);

    match ($change) {
        'cancelled' => DB::table('tenant_luna.bookings')->where('uuid', $uuid)->update(['status' => 'cancelled']),
        'started' => app()->instance(Clock::class, FixedClock::at('2026-11-20 06:00:00')),
        'moved' => $revision--,
        default => null,
    };

    dispatch(new SendAgain($luna->id, new Message(MessageKey::Reminder, new Recipient(RESEND_CUSTOMER), 'Tomorrow', 'See you.', $uuid), $revision));
    resendLater();

    expect($works->messages())->toHaveCount($sent)->and(DB::table('failed_jobs')->count())->toBe(0);
})->with([['none', 1], ['cancelled', 0], ['started', 0], ['moved', 0]]);

it('gives the one-time link up within its own quarter of an hour', function () {
    $job = new SendAgain(1, new Message(MessageKey::MyBookingsLink, new Recipient(RESEND_CUSTOMER), 'Your link', 'Open it.', null));

    expect(array_sum($job->waits()))->toBeLessThan(15 * 60)
        ->and($job->tries)->toBe(count($job->waits()))
        ->and($job->backoff())->toHaveCount($job->tries - 1);
});

it('tells the business only of a message its customer missed, and never throws where the line cannot be written', function () {
    $uuid = resendRefused($this)['uuid'];
    $lose = fn (MessageKey $key, ?string $booking) => (new SendAgain(resendLuna()->id, new Message($key, new Recipient(RESEND_CUSTOMER), 'Subject', 'Body.', $booking)))->failed(null);
    $told = fn (): int => DB::table('tenant_luna.audit_log')->where('action', 'message_lost')->count();

    $lose(MessageKey::NewBooking, $uuid);
    $lose(MessageKey::MyBookingsLink, null);
    $lose(MessageKey::Reminder, '00000000-0000-4000-8000-000000000000');
    expect($told())->toBe(0);

    $lose(MessageKey::Reminder, $uuid);
    expect($told())->toBe(1);
});

it('tries the platform\'s own messages again too, and finds the lost ones', function () {
    config()->set('queue.default', 'database');
    $works = seamTransport();
    seamMailer()->setSymfonyTransport(new RefusingTransport);
    $send = fn () => app(PlatformMessenger::class)->send(PlatformMessageKind::Welcome, null, fn (): PlatformMessage => new PlatformMessage(PlatformMessageKind::Welcome, null, RESEND_CUSTOMER, 'Perpetua', 'Welcome', 'Hello.', html: '<p>Hello.</p>'));

    $send();
    expect(DB::table('jobs')->sole()->payload)->toContain('SendPlatformAgain')->not->toContain(RESEND_CUSTOMER);

    seamMailer()->setSymfonyTransport($works);
    resendLater();
    expect(seamOnly()->getHtmlBody())->toBe('<p>Hello.</p>');

    seamTransport()->flush();
    seamMailer()->setSymfonyTransport(new RefusingTransport);
    $send();
    $log = new SeamLog;
    Log::swap($log);

    for ($try = 1; $try <= RESEND_TRIES; $try++) {
        resendLater();
    }

    expect(DB::table('failed_jobs')->count())->toBe(1)
        ->and(array_column($log->errors(), 'message'))->toContain(SendPlatformAgain::LOST)
        ->and($log->text())->not->toContain(RESEND_CUSTOMER);
});

it('never throws where the queue is not there either, and says so in one more line that names nobody', function () {
    $log = new SeamLog;
    $bus = $this->createStub(Dispatcher::class);
    $bus->method('dispatch')->willThrowException(new RuntimeException('no queue for '.RESEND_CUSTOMER));
    $later = new LaterTries($bus, $log, app(BookingReader::class), 'database');

    $later->message(resendLuna(), new Message(MessageKey::MyBookingsLink, new Recipient(RESEND_CUSTOMER), 'Your link', 'Open it.', null));
    $later->platformMessage(new PlatformMessage(PlatformMessageKind::Welcome, null, RESEND_CUSTOMER, 'Perpetua', 'Welcome', 'Hello.'));

    expect(array_column($log->errors(), 'message'))->toBe(array_fill(0, 2, 'A message could not be queued to be tried again'))
        ->and($log->text())->not->toContain(RESEND_CUSTOMER);
});
