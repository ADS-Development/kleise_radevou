<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\AdminSession;
use App\Http\Requests\ForgotPasswordRequest;
use App\Platform\PasswordLinks;
use App\Site\Demo;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The forgotten password, asked for from the sign-in page: GET /admin/forgot-password renders one
 * address field outside the shell, and its POST mails the user of that address the set-password
 * link, SetPasswordController's, at the lifetime a requested link has.
 *
 * Every address is answered alike: the same redirect back to the page, which then says to look in
 * the mailbox. The read, the mint and the mail run after the response has been sent, so the answer
 * takes as long for an address nobody signs in with as for one somebody does. On the demo nothing
 * is minted and nothing is sent, and the answer is the same.
 */
final readonly class ForgotPasswordController
{
    public const string PATH = AdminSession::PREFIX.'/forgot-password';

    /** The session's one-request mark that the form was sent. */
    public const string SENT = 'forgot_password.sent';

    /** The limit's refusal, a key of lang/{en,el}/admin/shell.php. */
    public const string TOO_MANY = 'admin/shell.refusals.too_many_links';

    public function __construct(
        private CurrentTenant $current,
        private PasswordLinks $links,
        private Demo $demo,
    ) {}

    public function show(Request $request): InertiaResponse
    {
        return Inertia::render('auth/ForgotPassword', ['refusal' => null, 'sent' => $request->session()->get(self::SENT) === true]);
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $tenant = $this->current->get();
        $email = $request->email();
        $links = $this->links;

        if (! $this->demo->is($tenant)) {
            defer(fn () => $links->request($tenant, $email));
        }

        $request->session()->flash(self::SENT, true);

        return redirect(AdminSession::at($request, self::PATH));
    }

    /**
     * The answer past the limit: the form again at 429 with the refusal worded, as the sign-in's.
     *
     * @param  array<string, string>  $headers
     */
    public static function tooMany(Request $request, array $headers): Response
    {
        return LoginController::limited($request, $headers, 'auth/ForgotPassword', self::TOO_MANY);
    }
}
