<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Platform\FreedAccount;
use App\Platform\FreeShape;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Config;

/**
 * Moves every account of the time the plans were sold to the free one, for the day a deployment
 * stops selling them. Without --apply it says what would change and writes nothing. It refuses
 * while the plans are sold, where it would give away what is being sold.
 */
final class FreeTenantsCommand extends Command
{
    protected $signature = 'tenant:free {--apply : Write the changes; without it they are only listed}';

    protected $description = 'List every account that is not yet free with every feature and, with --apply, make it so.';

    public function handle(FreeShape $shape, #[Config('billing.plans_sold')] bool $plansSold): int
    {
        if ($plansSold) {
            $this->error('The plans are sold (BILLING_PLANS_SOLD). Nothing was changed.');

            return self::FAILURE;
        }

        $write = $this->option('apply') === true;
        $accounts = $shape->apply($write);
        $moved = array_filter($accounts, fn (FreedAccount $account): bool => $account->left === null);

        $this->table(['No.', 'Account', 'State before', 'Provider customer', 'Result'], array_map(fn (int $at, FreedAccount $account): array => [
            $at + 1,
            $account->slug,
            $account->state,
            $account->customer ?? '',
            $account->left === null ? ($write ? 'free' : 'would become free') : 'left: '.$account->left,
        ], array_keys($accounts), $accounts));
        $this->info(sprintf($write ? '%d made free, %d left.' : '%d would become free, %d left. Run again with --apply to write it.', count($moved), count($accounts) - count($moved)));

        return self::SUCCESS;
    }
}
