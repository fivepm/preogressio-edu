<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Services\PackageCompositionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterPackageReviewController extends Controller
{
    public function __construct(
        private readonly PackageCompositionService $compositionService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', '');
        if (! in_array($type, [TryoutPackage::TYPE_CPNS, TryoutPackage::TYPE_KEDINASAN], true)) {
            $type = '';
        }

        $packages = TryoutPackage::query()
            ->published()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->withCount('questions')
            ->orderByDesc('updated_at')
            ->orderBy('name')
            ->get();

        $summaries = [];
        foreach ($packages as $package) {
            $summaries[$package->id] = $this->compositionService->summary($package);
        }

        return view('master.packages.index', [
            'packages' => $packages,
            'summaries' => $summaries,
            'filters' => [
                'q' => $search,
                'type' => $type,
            ],
        ]);
    }

    public function show(TryoutPackage $package): View
    {
        abort_unless($package->isPublished(), 404);

        $questions = $package->questions()
            ->with(['subMaterial', 'options'])
            ->orderBy('package_question.position')
            ->get();

        $reviewItems = [];
        $subtestCounts = [
            SubMaterial::SUBTEST_TWK => 0,
            SubMaterial::SUBTEST_TIU => 0,
            SubMaterial::SUBTEST_TKP => 0,
        ];

        foreach ($questions as $index => $question) {
            $position = (int) ($question->pivot?->position ?? ($index + 1));
            $subtest = (string) ($question->subMaterial?->subtest ?? SubMaterial::SUBTEST_TWK);
            $isTkp = $subtest === SubMaterial::SUBTEST_TKP;

            if (isset($subtestCounts[$subtest])) {
                $subtestCounts[$subtest]++;
            }

            $sortedOptions = $question->options->sortBy('label')->values();
            $correctOption = $isTkp ? null : ($sortedOptions->firstWhere('is_correct', true)?->label);

            $options = [];
            foreach ($sortedOptions as $opt) {
                $options[] = [
                    'label' => $opt->label,
                    'body' => $opt->body,
                    'image_url' => $opt->image ? route('question.media.show', [$question, 'option-'.$opt->label]) : null,
                    'is_correct' => (bool) $opt->is_correct,
                    'tkp_point' => $opt->tkp_point,
                ];
            }

            $rawKeyMaster = is_string($question->key_master) ? $question->key_master : null;
            $hasKeyMaster = $rawKeyMaster !== null && trim(strip_tags($rawKeyMaster, '<img><svg><math>')) !== '';

            $reviewItems[] = [
                'index' => $index,
                'position' => $position,
                'subtest' => $subtest,
                'subtest_label' => strtoupper($subtest),
                'sub_material_name' => $question->subMaterial?->name ?? '',
                'is_tkp' => $isTkp,
                'body' => $question->body,
                'image_url' => $question->image ? route('question.media.show', [$question, 'body']) : null,
                'options' => $options,
                'correct_option' => $correctOption,
                'explanation' => $question->explanation,
                'explanation_image_url' => $question->explanation_image
                    ? route('question.media.show', [$question, 'explanation'])
                    : null,
                'key_master' => $hasKeyMaster ? $rawKeyMaster : null,
            ];
        }

        return view('master.packages.review', [
            'package' => $package,
            'reviewItems' => $reviewItems,
            'subtestCounts' => $subtestCounts,
        ]);
    }
}
