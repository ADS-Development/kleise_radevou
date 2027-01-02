<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Platform\Operator;
use App\Platform\SecondStep;
use Illuminate\Console\Command;

/**
 * Forgets an operator's authenticator app and recovery codes, for one who lost both: their next
 * sign-in, with the password they have, sets a new app up. Sessions already open stay open.
 */
final class ResetOperatorSecondStepCommand extends Command
{
    protected $signature = 'console:reset-operator-second-step
        {--email= : The operator\'s email, their sign-in at the console}';

    protected $description = 'Forget an operator\'s authenticator app, so the next sign-in sets a new one up.';

    public function handle(SecondStep $second): int
    {
        $email = $this->option('email');
        $operator = is_string($email) ? Operator::query()->where('email', $email)->first() : null;

        if ($operator === null) {
            $this->error(SetOperatorPasswordCommand::UNKNOWN);

            return self::INVALID;
        }

        $second->forget($operator);
        $this->info(sprintf('The next sign-in of %s sets a new authenticator app up.', $operator->email));

        return self::SUCCESS;
    }
}
