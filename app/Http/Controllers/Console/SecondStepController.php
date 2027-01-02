<?php

declare(strict_types=1);

namespace App\Http\Controllers\Console;

use App\Http\AdminSession;
use App\Http\AdminStrings;
use App\Http\ConsoleSession;
use App\Http\Middleware\HandleConsoleInertiaRequests;
use App\Infrastructure\Qr\QrSvg;
use App\Platform\Operator;
use App\Platform\SecondStep;
use App\Platform\Totp;
use App\Site\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The console's second sign-in step, between the password and the session: the code an
 * authenticator app shows, or a recovery code. An operator with no app yet sets one up here first,
 * by the QR code or the key under it, and is shown their recovery codes once, in the answer to the
 * code that proved the app works; nothing keeps them to be shown again.
 *
 * Both routes are public, as the door is, and answer only the browser whose password was just
 * taken: ConsoleSession::awaiting() names its operator for ten minutes, and anyone else is sent to
 * the door. No console session exists until the code is taken.
 */
final readonly class SecondStepController
{
    public const string REFUSED = 'That code is not right. Use the newest code your app shows.';

    public const string MISSING = 'Type the code from your authenticator app.';

    public const string TOO_MANY = 'Too many codes tried. Please wait a few minutes and try again.';

    public function __construct(
        private ConsoleSession $session,
        private SecondStep $second,
        private OpensConsoleSession $opens,
        private Brand $brand,
    ) {}

    public function show(Request $request): InertiaResponse|RedirectResponse
    {
        $operator = $this->session->awaiting($request);

        if ($operator === null) {
            return redirect(AdminSession::at($request, ConsoleSession::LOGIN));
        }

        return Inertia::render('console/SecondStep', ['refusal' => null, 'setup' => $this->setup($request, $operator)]);
    }

    public function store(Request $request): InertiaResponse|RedirectResponse
    {
        $operator = $this->session->awaiting($request);

        if ($operator === null) {
            return redirect(AdminSession::at($request, ConsoleSession::LOGIN));
        }

        $typed = $request->input('code');

        if (! is_string($typed) || trim($typed) === '') {
            throw ValidationException::withMessages(['code' => self::MISSING]);
        }

        if ($this->second->isSetUp($operator)) {
            if (! $this->second->takes($operator, $typed)) {
                throw ValidationException::withMessages(['code' => self::REFUSED]);
            }

            return redirect($this->opens->open($request, $operator));
        }

        $codes = $this->second->setUp($operator, $this->session->offeredSecret($request), $typed);

        if ($codes === null) {
            throw ValidationException::withMessages(['code' => self::REFUSED]);
        }

        return Inertia::render('console/RecoveryCodes', ['codes' => $codes, 'next' => $this->opens->open($request, $operator)]);
    }

    /**
     * What an app needs to be set up, or null for an operator who has one.
     *
     * @return array{qr: string, key: string}|null
     */
    private function setup(Request $request, Operator $operator): ?array
    {
        if ($this->second->isSetUp($operator)) {
            return null;
        }

        $secret = $this->session->offeredSecret($request);
        $uri = Totp::uri($secret, $this->brand->prop()['name'].' console', $operator->email);

        return ['qr' => 'data:image/svg+xml;base64,'.base64_encode(QrSvg::of($uri)), 'key' => implode(' ', str_split($secret, 4))];
    }

    /**
     * The answer past the code's limit: the form at 429, without the setup, as the door answers
     * past its own.
     *
     * @param  array<string, string>  $headers
     */
    public static function tooMany(Request $request, array $headers): Response
    {
        Inertia::setRootView(HandleConsoleInertiaRequests::ROOT_VIEW);

        $response = Inertia::render('console/SecondStep', [
            'refusal' => self::TOO_MANY,
            'setup' => null,
            'brand' => app(Brand::class)->prop(),
            'strings' => HandleConsoleInertiaRequests::stringsOf(app(AdminStrings::class)),
        ])->toResponse($request)->setStatusCode(429);
        $response->headers->add($headers);

        return $response;
    }
}
