<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\TryoutPackage;
use App\Services\AttemptSnapshotService;
use App\Services\ExamReviewService;
use App\Services\QuestionMediaService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MasterParticipantResultController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly ExamReviewService $reviewService,
        private readonly AttemptSnapshotService $snapshotService,
        private readonly QuestionMediaService $mediaService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $packageId = $request->integer('package_id') ?: null;
        $passedFilter = (string) $request->query('passed', '');
        if (! in_array($passedFilter, ['1', '0'], true)) {
            $passedFilter = '';
        }
        $attemptScope = (string) $request->query('attempt_scope', 'all');
        if (! in_array($attemptScope, ['all', 'first'], true)) {
            $attemptScope = 'all';
        }

        $baseQuery = Attempt::query()
            ->finished()
            ->when($packageId !== null, fn ($q) => $q->where('package_id', $packageId))
            ->when($passedFilter !== '', fn ($q) => $q->where('passed', $passedFilter === '1'))
            ->when($attemptScope === 'first', fn ($q) => $q->where('number', 1))
            ->when($search !== '', function ($q) use ($search): void {
                $q->whereHas('user', function ($u) use ($search): void {
                    $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            });

        $statsRow = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_attempts, SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as passed_count, AVG(score_total) as avg_total')
            ->first();

        $attempts = $baseQuery
            ->with([
                'user:id,name,email',
                'package:id,name,slug,type',
            ])
            ->orderByDesc('finished_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $packages = TryoutPackage::query()
            ->where(function ($q): void {
                $q->where('status', TryoutPackage::STATUS_PUBLISHED)
                    ->orWhereHas('attempts', fn ($a) => $a->finished());
            })
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        return view('master.results.index', [
            'attempts' => $attempts,
            'packages' => $packages,
            'stats' => [
                'total' => (int) ($statsRow->total_attempts ?? 0),
                'passed' => (int) ($statsRow->passed_count ?? 0),
                'avg_total' => $statsRow && $statsRow->avg_total !== null
                    ? round((float) $statsRow->avg_total, 1)
                    : 0.0,
            ],
            'filters' => [
                'q' => $search,
                'package_id' => $packageId,
                'passed' => $passedFilter,
                'attempt_scope' => $attemptScope,
            ],
        ]);
    }

    public function report(Attempt $attempt): View
    {
        abort_unless($attempt->isFinished(), 404);

        $attempt->load(['user:id,name,email', 'package:id,name,slug,type']);

        $report = $this->reportService->buildForAttempt($attempt);
        $scoreTrend = $attempt->user
            ? $this->reportService->buildScoreTrend($attempt->user)
            : [
                TryoutPackage::TYPE_CPNS => [],
                TryoutPackage::TYPE_KEDINASAN => [],
            ];

        return view('master.results.report', [
            'attempt' => $attempt,
            'report' => $report,
            'scoreTrend' => $scoreTrend,
        ]);
    }

    public function review(Attempt $attempt): View
    {
        abort_unless($attempt->isFinished(), 404);

        $attempt->load(['user:id,name,email', 'package:id,name,slug,type']);

        $payload = $this->reviewService->buildForAttempt($attempt, 'master.results.media');

        return view('master.results.review', [
            'attempt' => $attempt,
            'pkgSnapshot' => $payload['pkgSnapshot'],
            'reviewItems' => $payload['reviewItems'],
            'tabCounts' => $payload['tabCounts'],
            'savedHistory' => $payload['savedHistory'],
        ]);
    }

    public function media(Attempt $attempt, int $position, string $slot): BinaryFileResponse
    {
        abort_unless($attempt->isFinished(), 404);

        $path = $this->snapshotService->resolveMediaPathFromSnapshot($attempt, $position, $slot);
        if (! $path || ! $this->mediaService->exists($path)) {
            abort(404);
        }

        return response()->file($this->mediaService->fullPath($path), [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
