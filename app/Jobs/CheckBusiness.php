<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Application\Registry\BusinessRegistry;
use App\Tenancy\BusinessDetails;
use App\Tenancy\BusinessRecords;
use App\Tenancy\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Psr\Log\LoggerInterface;

/**
 * Asks the business registry about the tax number a business gave and writes what it says. Queued
 * by the click that confirms the owner's email, by the owner's save of another number, by an
 * operator asking again and by business:check once a day; it carries the tenant's id alone.
 *
 * It closes no door: the business is open before it runs and stays open whatever the answer, which
 * the console reads to flag one worth a look. With the registry off, or nothing left to ask, it
 * ends quietly. Where the registry did not answer the job tries again a few times over the next
 * hour, and after that the daily command finds the same row still waiting.
 */
final class CheckBusiness implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** Seconds before each further try. */
    private const array PAUSES = [60, 600, 3600];

    public function __construct(public readonly int $tenantId) {}

    public function handle(BusinessRegistry $registry, BusinessRecords $records, LoggerInterface $log): void
    {
        if (! $registry->on()) {
            return;
        }

        $tenant = JobTenant::find($this->tenantId, self::class, $log);
        $details = $tenant instanceof Tenant ? BusinessDetails::of($tenant) : null;

        if ($details === null || $details->taxId === null || ! $details->awaitsRegistry()) {
            return;
        }

        $answer = $registry->ask($details->taxId);

        if ($answer !== null) {
            $records->settle($this->tenantId, $details->taxId, $answer);

            return;
        }

        $pause = self::PAUSES[$this->attempts() - 1] ?? null;

        if ($pause !== null) {
            $this->release($pause);
        }
    }
}
