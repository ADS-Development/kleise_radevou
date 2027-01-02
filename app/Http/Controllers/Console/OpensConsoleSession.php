<?php

declare(strict_types=1);

namespace App\Http\Controllers\Console;

use App\Application\Clock;
use App\Http\AdminSession;
use App\Http\ConsoleSession;
use App\Notifications\OperatorSignedIn;
use App\Platform\Operator;
use App\Platform\PlatformAudit;
use App\Platform\PlatformAuditAction;
use App\Platform\PlatformAuditEntry;
use Illuminate\Database\DatabaseManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Opens the console's session once both steps of the sign-in are taken: signs the operator in on
 * the console guard, regenerates the session, records sign_in in the platform audit log, starts
 * the session's two timeouts at the clock's now beside the password's fingerprint, mails the
 * operator the sign-in notice, and answers where to land, the page the door turned the visitor
 * away from or the console's home.
 *
 * The row is written once the session is regenerated and before the timeouts start: a write that
 * failed leaves a session carrying no instant, which the operator check reads as run out, so no
 * console session is usable that the log does not show opening.
 */
final readonly class OpensConsoleSession
{
    public function __construct(
        private ConsoleSession $session,
        private Clock $clock,
        private OperatorSignedIn $notice,
        private DatabaseManager $db,
    ) {}

    public function open(Request $request, Operator $operator): string
    {
        $this->session->forgetAwaiting($request);
        Auth::guard(ConsoleSession::GUARD)->login($operator);
        $request->session()->regenerate();
        PlatformAudit::record($this->db->connection(), $operator->id, new PlatformAuditEntry(PlatformAuditAction::SignIn), null);
        $now = $this->clock->now();
        $this->session->open($request, $now, $operator);
        $this->notice->send($operator, $now, (string) $request->ip());
        $intended = $request->session()->pull('url.intended');

        return is_string($intended) ? $intended : AdminSession::at($request, ConsoleSession::HOME);
    }
}
