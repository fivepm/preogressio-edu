<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Services\PackageCompositionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackagePdfExportController extends Controller
{
    public function __construct(
        private readonly PackageCompositionService $compositionService,
    ) {}

    public function index(): View
    {
        $packages = TryoutPackage::query()
            ->published()
            ->withCount('questions')
            ->orderByDesc('updated_at')
            ->orderBy('name')
            ->get();

        $summaries = [];
        foreach ($packages as $package) {
            $summaries[$package->id] = $this->compositionService->summary($package);
        }

        return view('admin.exports.index', [
            'packages' => $packages,
            'summaries' => $summaries,
        ]);
    }

    public function show(Request $request, TryoutPackage $package): View
    {
        abort_unless($package->isPublished(), 404);

        $mode = (string) $request->query('mode', 'questions');
        if (! in_array($mode, ['questions', 'with_explanation'], true)) {
            $mode = 'questions';
        }

        $withExplanation = $mode === 'with_explanation';
        $autoPrint = $request->boolean('autoprint', false);

        $rawSubtests = $request->query('subtests');
        if (is_string($rawSubtests)) {
            $rawSubtests = explode(',', $rawSubtests);
        }
        $selectedSubtests = is_array($rawSubtests)
            ? array_values(array_intersect(SubMaterial::SUBTESTS, array_map('strtolower', array_map('strval', $rawSubtests))))
            : [];
        if ($selectedSubtests === []) {
            $selectedSubtests = SubMaterial::SUBTESTS;
        }

        $questions = $package->questions()
            ->with(['subMaterial', 'options'])
            ->orderBy('package_question.position')
            ->get();

        $sectionLabels = [
            SubMaterial::SUBTEST_TWK => 'Tes Wawasan Kebangsaan (TWK)',
            SubMaterial::SUBTEST_TIU => 'Tes Intelegensia Umum (TIU)',
            SubMaterial::SUBTEST_TKP => 'Tes Karakteristik Pribadi (TKP)',
        ];

        $sections = [];
        $totalQuestions = 0;
        foreach ($selectedSubtests as $subtestKey) {
            $items = $questions
                ->filter(fn ($q) => $q->subMaterial?->subtest === $subtestKey)
                ->values();

            if ($items->isNotEmpty()) {
                $sections[] = [
                    'key' => $subtestKey,
                    'label' => $sectionLabels[$subtestKey] ?? strtoupper($subtestKey),
                    'questions' => $items,
                ];
                $totalQuestions += $items->count();
            }
        }

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'package.exported_pdf',
            targetType: 'tryout_package',
            targetId: $package->id,
            metadata: [
                'name' => $package->name,
                'mode' => $mode,
                'subtests' => $selectedSubtests,
                'questions_count' => $totalQuestions,
            ],
        );

        return view('admin.exports.print', [
            'package' => $package,
            'sections' => $sections,
            'selectedSubtests' => $selectedSubtests,
            'totalQuestions' => $totalQuestions,
            'mode' => $mode,
            'withExplanation' => $withExplanation,
            'autoPrint' => $autoPrint,
            'exportedAt' => now()->timezone(config('progressio.display_timezone', 'Asia/Jakarta')),
        ]);
    }
}
