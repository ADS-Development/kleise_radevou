<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\OwnDomain\OwnDomains;
use App\OwnDomain\OwnDomainStatus;
use Illuminate\Console\Command;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The businesses' own domains, one after the other: each is checked and the removed ones are let go
 * at the provider. One that raises is logged and holds no other back.
 */
final class CheckDomainsCommand extends Command
{
    protected $signature = 'domains:check';

    protected $description = 'Check every business\'s own domain: open the page on the ones that became ready, send the visitors of the ones that stopped answering back to the subdomain, and let go the removed ones. Scheduled every five minutes.';

    public function handle(OwnDomains $domains, LoggerInterface $log): int
    {
        $live = 0;
        $due = $domains->open() ? $domains->due() : [];

        foreach ($due as $domain) {
            try {
                $live += $domains->check($domain)->status === OwnDomainStatus::Live ? 1 : 0;
            } catch (Throwable $error) {
                $log->error('An own domain could not be checked.', ['domain' => $domain->id, 'exception' => $error]);
            }
        }

        $this->info(sprintf('Checked %d own domains, %d live.', count($due), $live));
        $this->info(sprintf('Let go of %d.', $domains->open() ? $domains->release() : 0));

        return self::SUCCESS;
    }
}
