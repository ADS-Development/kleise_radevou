<?php

declare(strict_types=1);

namespace App\Http\Controllers\Console;

use App\Application\Registry\BusinessRegistry;
use App\Http\ConsoleSession;
use App\Http\CsvDownload;
use App\Http\Requests\ConsoleMessagesRequest;
use App\Http\Requests\RelevantActivityRequest;
use App\Jobs\CheckBusiness;
use App\Platform\BusinessReview;
use App\Platform\RelevantActivities;
use App\Platform\TenantLookup;
use App\Tenancy\MarketingList;
use App\Tenancy\Tenant;
use App\Tenancy\TenantUrls;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The console's Businesses screen and its writes, each under operator: the businesses worth a
 * look with the reason, twenty-five a page, the activities the platform is for, and the owners
 * who asked for its news, as a count and a file.
 *
 * A business is let be from the list, and the registry asked again about it from its own page,
 * each answering a redirect to where the press was made, built here and never from the Referer. A
 * slug or an id that names nothing answers the console's 404. The file of the news' readers
 * carries each owner's own link that stops it, for the mailing to print.
 */
final readonly class BusinessesController
{
    public const string PATH = '/businesses';

    public const string LET_BE = 'The business is off the list.';

    public const string ALREADY_LET_BE = 'That business is already off the list.';

    public const string ASKED = 'The registry will be asked again. The answer shows here in a few minutes.';

    public const string NOT_ASKED = 'This business has no Greek tax number to ask about.';

    public const string REGISTRY_OFF = 'The registry is off: the server has no codes for it yet.';

    public const string ADDED = 'The activity is on the list.';

    public const string ALREADY_ADDED = 'That code is already on the list.';

    public const string REMOVED = 'The activity is off the list.';

    public function __construct(
        private BusinessReview $review,
        private RelevantActivities $activities,
        private MarketingList $marketing,
        private BusinessRegistry $registry,
        private TenantLookup $tenants,
        private ConsoleSession $session,
        private TenantUrls $urls,
        private NotFoundController $notFound,
    ) {}

    public function index(ConsoleMessagesRequest $request): InertiaResponse
    {
        $page = $request->page();

        return Inertia::render('console/Businesses', [
            'registry_on' => $this->registry->on(),
            'businesses' => function () use ($page): array {
                return [...$this->review->page($page), 'page' => $page, 'page_size' => BusinessReview::PAGE_SIZE];
            },
            'missing' => fn (): int => $this->review->missing(),
            'activities' => fn (): array => $this->activities->all(),
            'subscribers' => fn (): int => $this->marketing->count(),
        ]);
    }

    public function letBe(Request $request, string $slug): Response
    {
        $tenant = $this->tenants->bySlug($slug);

        if (! $tenant instanceof Tenant) {
            return ($this->notFound)($request);
        }

        return $this->answer($request, $this->review->letBe($tenant, $this->operator($request)), self::LET_BE, self::ALREADY_LET_BE, self::PATH);
    }

    public function ask(Request $request, string $slug): Response
    {
        $tenant = $this->tenants->bySlug($slug);

        if (! $tenant instanceof Tenant) {
            return ($this->notFound)($request);
        }

        $asked = $this->registry->on() && $this->review->askAgain($tenant, $this->operator($request));

        if ($asked) {
            CheckBusiness::dispatch($tenant->id);
        }

        return $this->answer($request, $asked, self::ASKED, $this->registry->on() ? self::NOT_ASKED : self::REGISTRY_OFF, '/tenants/'.$tenant->slug);
    }

    public function add(RelevantActivityRequest $request): Response
    {
        $added = $this->activities->add($request->string('code')->toString(), $request->string('label')->trim()->toString(), $this->operator($request));

        return $this->answer($request, $added, self::ADDED, self::ALREADY_ADDED, self::PATH);
    }

    public function remove(Request $request, string $id): Response
    {
        $activityId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($activityId === false || $this->activities->remove($activityId, $this->operator($request)) === null) {
            return ($this->notFound)($request);
        }

        return $this->answer($request, true, self::REMOVED, self::REMOVED, self::PATH);
    }

    public function news(): Response
    {
        $rows = [['Email', 'Name', 'Business', 'Language', 'Unsubscribe link']];

        foreach ($this->marketing->all() as $owner) {
            $rows[] = [$owner['email'], $owner['name'], $owner['business'], $owner['language'], $owner['stop']];
        }

        return CsvDownload::of($rows, 'news-readers.csv');
    }

    private function answer(Request $request, bool $done, string $success, string $refusal, string $path): Response
    {
        $request->session()->flash('flash', ['kind' => $done ? 'success' : 'error', 'message' => $done ? $success : $refusal]);

        return redirect()->to($this->urls->console($path));
    }

    private function operator(Request $request): int
    {
        return ($this->session->operator($request) ?? throw new LogicException('A console write ran without an operator; its route declares no operator.'))->id;
    }
}
