<?php

declare(strict_types=1);

namespace App\Http\Controllers\Console;

use App\Http\AdminSession;
use App\Http\AdminStrings;
use App\Http\ConsoleSession;
use App\Http\Middleware\HandleConsoleInertiaRequests;
use App\Http\Requests\LoginRequest;
use App\Platform\Operator;
use App\Site\Brand;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The console's door: the sign-in form on the console's host and the POST it makes, both public,
 * in the admin door's shape.
 *
 * The pair is looked for among the operators alone, on the console guard, so a tenant user's email
 * and password open nothing here. Every refusal is the same one sentence on the email field,
 * whichever half was wrong, and opens no session. A pair that matches opens none either: the
 * session is regenerated, keeps whose password was taken, and the visitor is sent on to the code,
 * SecondStepController, which opens it. No remember-me control and no password reset.
 */
final readonly class LoginController
{
    public const string REFUSED = 'That email and password do not match an operator.';

    /**
     * The console's own sentences, worded as the admin's door words its own today and kept apart
     * from them, so a change to the admin's does not reach the console unseen.
     */
    public const string TOO_MANY = 'Too many sign-in attempts from this address. Please wait a minute and try again.';

    public const string SIGNED_OUT = 'You have signed out.';

    public function __construct(
        private ConsoleSession $session,
    ) {}

    public function show(Request $request): InertiaResponse|RedirectResponse
    {
        if ($this->session->operator($request) !== null) {
            return redirect(AdminSession::at($request, ConsoleSession::HOME));
        }

        return Inertia::render('console/Login', ['refusal' => null]);
    }

    /**
     * Takes the password's half of the sign-in: no session is opened by it, and the code is asked
     * for next.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $guard = Auth::guard(ConsoleSession::GUARD);
        assert($guard instanceof SessionGuard);
        $operator = $guard->validate(['email' => $request->email(), 'password' => $request->password()]) ? $guard->getLastAttempted() : null;

        if (! $operator instanceof Operator) {
            throw ValidationException::withMessages(['email' => self::REFUSED]);
        }

        $this->session->await($request, $operator);

        return redirect(AdminSession::at($request, ConsoleSession::SECOND_STEP));
    }

    /**
     * The answer past the console's sign-in limit: the form again at 429 with the refusal worded,
     * as the admin's door answers past its own. The limiter answers before the console's adapter
     * has run, so the page carries the sentence and no shared prop but the brand, which the door
     * names itself by, and the strings its form reads, the shell's in English as the adapter
     * shares them.
     *
     * @param  array<string, string>  $headers
     */
    public static function tooMany(Request $request, array $headers): Response
    {
        Inertia::setRootView(HandleConsoleInertiaRequests::ROOT_VIEW);

        $response = Inertia::render('console/Login', [
            'refusal' => self::TOO_MANY,
            'brand' => app(Brand::class)->prop(),
            'strings' => HandleConsoleInertiaRequests::stringsOf(app(AdminStrings::class)),
        ])->toResponse($request)->setStatusCode(429);
        $response->headers->add($headers);

        return $response;
    }
}
