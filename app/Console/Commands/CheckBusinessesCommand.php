<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Registry\BusinessRegistry;
use App\Jobs\CheckBusiness;
use App\Tenancy\BusinessRecords;
use Illuminate\Console\Command;

/**
 * Queues the registry's check for the open businesses it has not answered about yet: the ones that
 * signed up while it was down, and every one from before the server held its codes. A day takes
 * LIMIT of them at most, oldest first, so switching the registry on does not spend the month's
 * questions in a night.
 */
final class CheckBusinessesCommand extends Command
{
    public const int LIMIT = 50;

    public const string OFF = 'The business registry has no codes, so nothing was queued.';

    public const string QUEUED = 'Queued the registry check for %d %s.';

    protected $signature = 'business:check {--limit='.self::LIMIT.' : How many businesses at most}';

    protected $description = 'Queue the business registry\'s check for the open businesses it has not answered about yet. Safe to run twice.';

    public function handle(BusinessRegistry $registry, BusinessRecords $records): int
    {
        if (! $registry->on()) {
            $this->info(self::OFF);

            return self::SUCCESS;
        }

        $ids = $records->awaiting(max(1, (int) $this->option('limit')));

        foreach ($ids as $id) {
            CheckBusiness::dispatch($id);
        }

        $this->info(sprintf(self::QUEUED, count($ids), count($ids) === 1 ? 'business' : 'businesses'));

        return self::SUCCESS;
    }
}
