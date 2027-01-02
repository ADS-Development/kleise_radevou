<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Billing\BillingNotConfigured;
use App\Billing\BillingProvider;
use App\Billing\BillingProviderFailed;
use App\Http\AdminLines;
use App\Http\AdminSession;
use App\Infrastructure\Db\Busy;
use App\OwnDomain\DomainNotSold;
use App\OwnDomain\DomainSubscriptions;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Buying the own-domain add-on and looking after its payment: each press leaves for a page of the
 * billing provider's and comes back to the Own domain screen. What a payment gives is
 * App\OwnDomain\DomainSubscriptions's, told by the provider's notification and never by the return.
 */
final readonly class OwnDomainBillingController
{
    public const string LOGGED = 'The billing provider could not open a page for the Own domain screen';

    private const string LINES = 'admin/domain.billing.refusals.';

    public function __construct(
        private CurrentTenant $current,
        private DomainSubscriptions $subscriptions,
        private LoggerInterface $log,
    ) {}

    public function buy(Request $request): Response
    {
        $tenant = $this->current->get();
        $email = $request->user('web')?->getAttribute('email');

        try {
            return Inertia::location($this->subscriptions->start($tenant, is_string($email) ? $email : '', AdminSession::at($request, OwnDomainController::PATH)));
        } catch (DomainNotSold $refused) {
            return $this->refused($request, $refused->reason);
        } catch (BillingProviderFailed|BillingNotConfigured|Busy $failed) {
            return $this->failed($request, $failed);
        }
    }

    public function portal(Request $request, BillingProvider $provider): Response
    {
        $customer = $this->subscriptions->of($this->current->get())?->customerId;

        if ($customer === null) {
            return $this->refused($request, 'nothing');
        }

        try {
            return Inertia::location($provider->openPortal($customer, AdminSession::at($request, OwnDomainController::PATH)));
        } catch (BillingProviderFailed|BillingNotConfigured $failed) {
            return $this->failed($request, $failed);
        }
    }

    private function failed(Request $request, BillingProviderFailed|BillingNotConfigured|Busy $failed): RedirectResponse
    {
        $this->log->warning(self::LOGGED, ['tenant' => $this->current->get()->slug, 'message' => $failed->getMessage()]);

        return $this->refused($request, 'failed');
    }

    private function refused(Request $request, string $line): RedirectResponse
    {
        $request->session()->flash('flash', ['kind' => 'error', 'message' => AdminLines::line(self::LINES.$line)]);

        return redirect()->to(AdminSession::at($request, OwnDomainController::PATH));
    }
}
