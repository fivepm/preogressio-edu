<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Services\ExamScoringService;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly ExamScoringService $scoringService,
    ) {}

    public function show(Request $request, Attempt $attempt): View|RedirectResponse
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        if ($attempt->isInProgress()) {
            if ($attempt->isPastGraceDeadline()) {
                $attempt = $this->scoringService->finalize($attempt);
            } else {
                return redirect()->route('exam.show', $attempt);
            }
        }

        $attempt->load('package.tryoutAkbar');
        $akbar = $attempt->package?->tryoutAkbar;
        if ($akbar !== null && ! $akbar->isResultsUnlocked()) {
            abort(403, 'Report Try Out Akbar baru dapat dibuka setelah jadwal selesai.');
        }

        // Report hanya berasal dari pengerjaan pertama (number = 1) tiap paket.
        if ($attempt->number !== 1) {
            $firstAttempt = Attempt::query()
                ->where('user_id', $request->user()->id)
                ->where('package_id', $attempt->package_id)
                ->where('number', 1)
                ->finished()
                ->first();

            if ($firstAttempt === null) {
                abort(404);
            }

            return redirect()->route('exam.report', $firstAttempt);
        }

        $report = $this->reportService->buildForAttempt($attempt);
        $scoreTrend = $this->reportService->buildScoreTrend($request->user());

        return view('exam.report', [
            'attempt' => $attempt,
            'report' => $report,
            'scoreTrend' => $scoreTrend,
        ]);
    }
}
