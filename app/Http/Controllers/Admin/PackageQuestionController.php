<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Services\PackageCompositionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PackageQuestionController extends Controller
{
    public function __construct(
        private readonly PackageCompositionService $compositionService,
    ) {}

    public function edit(Request $request, TryoutPackage $package): View
    {
        $activeSubtest = (string) $request->query('subtest', SubMaterial::SUBTEST_TWK);
        if (! in_array($activeSubtest, SubMaterial::SUBTESTS, true)) {
            $activeSubtest = SubMaterial::SUBTEST_TWK;
        }

        $subMaterialId = $request->integer('sub_material_id') ?: null;
        $search = trim((string) $request->query('q', ''));

        $summary = $this->compositionService->summary($package);

        $selectedQuestions = $package->questions()
            ->with(['subMaterial:id,subtest,name'])
            ->whereHas('subMaterial', fn ($q) => $q->where('subtest', $activeSubtest))
            ->orderBy('package_question.position')
            ->get();

        $selectedIds = $package->questions()->pluck('questions.id')->all();

        $availableQuery = Question::query()
            ->with(['subMaterial:id,subtest,name'])
            ->where('status', Question::STATUS_READY)
            ->whereHas('subMaterial', fn ($q) => $q->where('subtest', $activeSubtest))
            ->when($selectedIds !== [], fn ($q) => $q->whereNotIn('id', $selectedIds))
            ->when($subMaterialId !== null, fn ($q) => $q->where('sub_material_id', $subMaterialId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('body', 'like', "%{$search}%")
                        ->orWhere('key_master', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        $availableQuestions = $availableQuery->paginate(15)->withQueryString();

        $subMaterials = SubMaterial::query()
            ->where('subtest', $activeSubtest)
            ->orderBy('name')
            ->get();

        return view('admin.packages.questions', [
            'package' => $package,
            'summary' => $summary,
            'activeSubtest' => $activeSubtest,
            'selectedQuestions' => $selectedQuestions,
            'availableQuestions' => $availableQuestions,
            'subMaterials' => $subMaterials,
            'filters' => [
                'sub_material_id' => $subMaterialId,
                'q' => $search,
            ],
        ]);
    }

    public function attach(Request $request, TryoutPackage $package): RedirectResponse
    {
        $validated = $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer'],
            'subtest' => ['nullable', 'string'],
        ], [
            'question_ids.required' => 'Pilih minimal satu soal terlebih dahulu.',
        ]);

        $subtest = in_array($validated['subtest'] ?? '', SubMaterial::SUBTESTS, true)
            ? (string) $validated['subtest']
            : SubMaterial::SUBTEST_TWK;

        try {
            $added = $this->compositionService->attachQuestions($package, $validated['question_ids']);
        } catch (ValidationException $e) {
            return redirect()
                ->route('admin.packages.questions.edit', ['package' => $package, 'subtest' => $subtest])
                ->with('error', collect($e->errors())->flatten()->first() ?: 'Gagal menambahkan soal.');
        }

        return redirect()
            ->route('admin.packages.questions.edit', ['package' => $package, 'subtest' => $subtest])
            ->with('status', "{$added} soal berhasil ditambahkan ke paket.");
    }

    public function detach(Request $request, TryoutPackage $package, Question $question): RedirectResponse
    {
        $subtest = $question->subMaterial?->subtest ?: (string) $request->input('subtest', SubMaterial::SUBTEST_TWK);

        try {
            $this->compositionService->detachQuestion($package, $question);
        } catch (ValidationException $e) {
            return redirect()
                ->route('admin.packages.questions.edit', ['package' => $package, 'subtest' => $subtest])
                ->with('error', collect($e->errors())->flatten()->first() ?: 'Gagal mengeluarkan soal.');
        }

        return redirect()
            ->route('admin.packages.questions.edit', ['package' => $package, 'subtest' => $subtest])
            ->with('status', "Soal #{$question->id} dikeluarkan dari paket.");
    }

    public function reorder(Request $request, TryoutPackage $package): RedirectResponse
    {
        $subtest = (string) $request->input('subtest', SubMaterial::SUBTEST_TWK);

        try {
            if ($request->filled('move_question_id') && in_array($request->input('direction'), ['up', 'down'], true)) {
                $question = Question::query()->with('subMaterial')->findOrFail($request->integer('move_question_id'));
                $this->compositionService->moveQuestion($package, $question, (string) $request->input('direction'));
            } else {
                $validated = $request->validate([
                    'subtest' => ['required', 'in:twk,tiu,tkp'],
                    'question_ids' => ['required', 'array'],
                    'question_ids.*' => ['integer'],
                ]);
                $this->compositionService->reorderSubtest($package, $validated['subtest'], $validated['question_ids']);
            }
        } catch (ValidationException $e) {
            return redirect()
                ->route('admin.packages.questions.edit', ['package' => $package, 'subtest' => $subtest])
                ->with('error', collect($e->errors())->flatten()->first() ?: 'Gagal mengatur urutan soal.');
        }

        return redirect()
            ->route('admin.packages.questions.edit', ['package' => $package, 'subtest' => $subtest])
            ->with('status', 'Urutan soal berhasil diperbarui.');
    }

    public function publish(TryoutPackage $package): RedirectResponse
    {
        try {
            $this->compositionService->publish($package);
        } catch (ValidationException $e) {
            return redirect()
                ->back()
                ->with('error', collect($e->errors())->flatten()->first() ?: 'Paket belum memenuhi syarat terbit.');
        }

        return redirect()
            ->route('admin.packages.questions.edit', $package)
            ->with('status', "Paket {$package->name} berhasil diterbitkan.");
    }

    public function unpublish(TryoutPackage $package): RedirectResponse
    {
        $this->compositionService->unpublish($package);

        return redirect()
            ->route('admin.packages.questions.edit', $package)
            ->with('status', "Paket {$package->name} dikembalikan ke status draft. Hak akses peserta yang sudah ada tetap aman.");
    }
}
