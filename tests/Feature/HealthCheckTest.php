<?php

use App\Application\Clock;
use App\Console\Commands\BeatCommand;
use App\Health\Heartbeats;
use App\Jobs\Beat;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FixedClock;
use Tests\Support\FixtureDay;

pest()->use(RefreshDatabase::class);

/*
 * The health check's three parts: the database, the scheduler and the queue's worker. It answers
 * up while all three are at work and down, naming the part, when one stops.
 */

/** The application's clock, that many seconds after the instant the beats were recorded at. */
function healthClockAt(int $seconds): void
{
    app()->instance(Clock::class, new FixedClock(FixtureDay::start()->modify(sprintf('+%d seconds', $seconds))));
}

beforeEach(function () {
    Cache::flush();
    healthClockAt(0);
});

it('answers down naming both parts before either was ever seen', function () {
    $this->get(centralUrl('/up'))->assertStatus(500)->assertExactJson(['status' => 'down', 'failing' => [Heartbeats::SCHEDULER, Heartbeats::QUEUE]]);
});

it('answers up once the minute\'s command ran and a worker ran its job', function () {
    expect(Artisan::call(BeatCommand::class))->toBe(0);

    $this->get(centralUrl('/up'))->assertOk()->assertExactJson(['status' => 'up']);
});

it('names the queue alone while the scheduler runs and no worker does, and logs nothing of it', function () {
    Exceptions::fake();
    Queue::fake();
    expect(Artisan::call(BeatCommand::class))->toBe(0);

    Queue::assertPushed(Beat::class, 1);
    $this->get(centralUrl('/up'))->assertStatus(500)->assertExactJson(['status' => 'down', 'failing' => [Heartbeats::QUEUE]]);
    Exceptions::assertNothingReported();
});

it('allows the quiet minutes and no second more', function () {
    beatOfHealth();

    healthClockAt(Heartbeats::QUIET_MINUTES * 60);
    $this->get(centralUrl('/up'))->assertOk();

    healthClockAt(Heartbeats::QUIET_MINUTES * 60 + 1);
    $this->get(centralUrl('/up'))->assertStatus(500)->assertJsonPath('failing', [Heartbeats::SCHEDULER, Heartbeats::QUEUE]);
});

it('answers down when the database does not answer, with nothing of the error', function () {
    config(['app.debug' => false]);
    Exceptions::fake();
    beatOfHealth();
    $settled = DB::connection()->getPdo();
    DB::connection()->setPdo(fn () => throw new PDOException('no connection to secret'))->setReadPdo(null);

    try {
        $response = $this->get(centralUrl('/up'));
    } finally {
        DB::connection()->setPdo($settled)->setReadPdo($settled);
    }

    $response->assertStatus(500)->assertExactJson(['status' => 'down']);
});

it('is scheduled every minute', function () {
    $due = collect(app(Schedule::class)->events())->filter(fn (Event $event): bool => str_contains((string) $event->command, 'health:beat'));

    expect($due)->toHaveCount(1)->and($due->first()?->expression)->toBe('* * * * *');
});
