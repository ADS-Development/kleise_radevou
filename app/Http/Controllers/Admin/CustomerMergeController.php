<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Dto\CustomerRecord;
use App\Http\AdminSession;
use App\Http\CustomerPayload;
use App\Http\ErrorEnvelope;
use App\Http\Requests\CustomerMergeRequest;
use App\Http\Requests\StaffRequest;
use App\Infrastructure\Db\CustomerMerge;
use App\Infrastructure\Db\CustomerRecords;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use LogicException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * POST /admin/customers/{customer}/merge: another card of the same person joined to this one, under
 * manageBookings and outside the subscription gate, as the customer's other writes are. It lands
 * back on the page, which stays. A card that is not there any more, joined or erased from another
 * screen, and the card itself named as its own other, are refused with what to do, nothing written.
 */
final readonly class CustomerMergeController
{
    public const string MERGED = 'admin/customers.flashes.merged';

    public const string GONE = 'admin/customers.refusals.merge_gone';

    public const string NOTE = 'admin/customers.merge.note';

    public const string NOTE_WITH = 'admin/customers.merge.note_with';

    public function __construct(
        private CurrentTenant $current,
        private AdminSession $session,
        private CustomerRecords $customers,
        private CustomerMerge $cards,
    ) {}

    public function __invoke(CustomerMergeRequest $request, string $customer): RedirectResponse|JsonResponse
    {
        $tenant = $this->current->get();
        $id = ($this->customers->named($tenant, $customer) ?? throw new NotFoundHttpException)->id;
        $principal = $this->session->principal($request) ?? throw new LogicException('Two customers were joined without a principal; the route declares a permission.');

        if (! $this->cards->merge($tenant, $id, $request->other(), $request->keepsOther(), $principal->actor(), $principal->name, self::note(...))) {
            return (new ErrorEnvelope('customer_unknown', 409, StaffRequest::line(self::GONE)))->toResponse();
        }

        $request->session()->flash('flash', ['kind' => 'success', 'message' => StaffRequest::line(self::MERGED)]);

        return redirect()->to(AdminSession::at($request, CustomerPayload::url($id)));
    }

    /**
     * The note a join leaves, in the language of whoever joined them.
     *
     * @param  list<string>  $unshown
     */
    private static function note(CustomerRecord $gone, array $unshown): string
    {
        $line = __($unshown === [] ? self::NOTE : self::NOTE_WITH, ['name' => $gone->names[0], 'details' => implode(', ', $unshown)]);

        return is_string($line) ? $line : self::NOTE;
    }
}
