<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\AdminSession;
use App\Http\AdminStrings;
use App\Http\BookingPayload;
use App\Http\ErrorEnvelope;
use App\Http\Requests\CustomerFileRequest;
use App\Http\Requests\StaffRequest;
use App\Import\ColumnGuess;
use App\Import\ImportCheck;
use App\Import\ImportRow;
use App\Import\SheetReader;
use App\Import\SheetUnreadable;
use App\Infrastructure\Db\CustomerImports;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

/**
 * Customers brought in from an Excel or a CSV file, under manageBookings as the list is and
 * outside the subscription gate, as a customer added by hand is.
 *
 * The screen holds the file's rows itself until the last press, so nothing of a file is kept
 * anywhere before the business has looked at it. read answers the file as rows with what each
 * column seems to be; check answers, of the rows the screen made of them, what is wrong with each
 * and who may be a customer the business already has; store checks them once more and writes them
 * in one transaction, each a customer of its own or the one the business chose, and never joins
 * two by itself. Nobody is sent anything.
 *
 * store asks for the word that the customers know the business keeps their details. undo takes an
 * import back within CustomerImports::UNDO. The three answer JSON over the session, never cached,
 * and refuse with the envelope and a sentence to show.
 */
final readonly class CustomerImportController
{
    public const string UNDONE = 'admin/customers.flashes.import_undone';

    public const string UNDONE_KEPT = 'admin/customers.flashes.import_undone_kept';

    /** Rows that are not as the last check left them: the screen asks for the check again. */
    public const string STALE = 'admin/customers.import.refusals.stale';

    public const string CONSENT = 'admin/customers.import.refusals.consent';

    public const string UNDO_GONE = 'admin/customers.import.refusals.undo_gone';

    private const int FILE_NAME_MAX = 200;

    public function __construct(
        private CurrentTenant $current,
        private AdminSession $session,
        private ImportCheck $check,
        private CustomerImports $imports,
    ) {}

    public function index(): Response
    {
        $tenant = $this->current->get();
        AdminStrings::need(request(), CustomerController::SECTION);

        return Inertia::render('CustomerImport', [
            'most' => SheetReader::ROWS,
            'recent' => array_map(fn (array $import): array => [
                ...$import,
                'created_at' => BookingPayload::instant($import['created_at']),
                'until' => BookingPayload::instant($import['until']),
            ], $this->imports->undoable($tenant)),
        ]);
    }

    public function read(CustomerFileRequest $request): JsonResponse
    {
        $file = $request->sheet();

        try {
            $rows = SheetReader::rows($file->getPathname());
        } catch (SheetUnreadable $unreadable) {
            return self::refused($unreadable->key);
        }

        return self::answer([
            'name' => self::named($file->getClientOriginalName()),
            ...ColumnGuess::of($rows),
            'rows' => array_map(fn (int $line, array $cells): array => ['line' => $line, 'cells' => $cells], array_keys($rows), $rows),
        ]);
    }

    public function check(Request $request): JsonResponse
    {
        $rows = ImportRow::all($request->input('rows'), SheetReader::ROWS);

        if ($rows === null) {
            return self::refused(self::STALE);
        }

        $errors = [];
        $good = [];

        foreach ($rows as $row) {
            $error = ImportCheck::error($row);

            if ($error === null) {
                $good[] = $row;
            } else {
                $errors[] = ['line' => $row->line, ...$error];
            }
        }

        $duplicates = $this->check->duplicates($this->current->get(), $good);

        return self::answer([
            'ready' => count($good) - count($duplicates),
            'errors' => $errors,
            'duplicates' => array_map(fn (int $line, array $found): array => ['line' => $line, ...$found], array_keys($duplicates), $duplicates),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $sent = $request->input('rows');
        $rows = ImportRow::all($sent, SheetReader::ROWS);

        if ($request->input('consent') !== true) {
            return self::refused(self::CONSENT);
        }

        if ($rows === null || $rows === [] || array_any($rows, fn (ImportRow $row): bool => ImportCheck::error($row) !== null)) {
            return self::refused(self::STALE);
        }

        usort($rows, fn (ImportRow $one, ImportRow $two): int => $one->line <=> $two->line);
        $choices = self::choices($sent);

        if ($choices === null) {
            return self::refused(self::STALE);
        }

        $principal = $this->session->principal($request) ?? throw new LogicException('An import was written without a principal; its route declares a permission.');
        $name = $request->input('file');
        $written = $this->imports->write($this->current->get(), self::named(is_string($name) ? $name : ''), $rows, $choices['customers'], $choices['lines'], $principal->actor(), $principal->name);

        if ($written === null) {
            return self::refused(self::STALE, 409);
        }

        $until = null;

        foreach ($this->imports->undoable($this->current->get()) as $import) {
            $until ??= $import['id'] === $written['id'] ? BookingPayload::instant($import['until']) : null;
        }

        return self::answer([...$written, 'until' => $until]);
    }

    public function undo(Request $request, string $import): RedirectResponse|JsonResponse
    {
        $undone = $this->imports->undo($this->current->get(), (int) $import);

        if ($undone === null) {
            return self::refused(self::UNDO_GONE, 409);
        }

        $request->session()->flash('flash', ['kind' => 'success', 'message' => StaffRequest::line($undone['kept'] === 0 ? self::UNDONE : self::UNDONE_KEPT)]);

        return redirect()->to(AdminSession::at($request, AdminSession::PREFIX.'/customers'));
    }

    /**
     * Who the business said each row is: a customer it has, or an earlier row of the file; null
     * where a choice is neither.
     *
     * @return ?array{customers: array<int, int>, lines: array<int, int>}
     */
    private static function choices(mixed $rows): ?array
    {
        $customers = [];
        $lines = [];
        $all = is_array($rows) ? array_column($rows, 'line') : [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $line = is_array($row) && is_int($row['line'] ?? null) ? $row['line'] : null;
            $customer = is_array($row) ? $row['customer'] ?? null : null;
            $same = is_array($row) ? $row['same_line'] ?? null : null;

            if ($line === null || ($customer !== null && (! is_int($customer) || $customer < 1)) || ($same !== null && (! is_int($same) || $same >= $line || ! in_array($same, $all, true)))) {
                return null;
            }

            if ($customer !== null) {
                $customers[$line] = $customer;
            } elseif ($same !== null) {
                $lines[$line] = $same;
            }
        }

        return ['customers' => $customers, 'lines' => $lines];
    }

    private static function named(string $name): string
    {
        $tidy = trim(preg_replace('/[\p{C}]+/u', '', mb_scrub($name)) ?? '');

        return mb_substr($tidy, 0, self::FILE_NAME_MAX);
    }

    private static function refused(string $key, int $status = 400): JsonResponse
    {
        return (new ErrorEnvelope($status === 409 ? 'conflict' : 'invalid_request', $status, StaffRequest::line($key)))->toResponse();
    }

    /** @param  array<string, mixed>  $answer */
    private static function answer(array $answer): JsonResponse
    {
        $response = new JsonResponse($answer);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
