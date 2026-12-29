<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\SaveQuestionRequest;
use App\Models\Operator;
use App\Models\Question;
use App\Models\SubMaterial;
use App\Services\QuestionMediaService;
use App\Services\QuestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function __construct(
        private readonly QuestionService $questionService,
        private readonly QuestionMediaService $mediaService,
    ) {}

    public function uploadInlineMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image' => [
                'required',
                'file',
                'image',
                'mimes:'.implode(',', QuestionMediaService::ALLOWED_EXTENSIONS),
                'max:'.QuestionMediaService::MAX_KB,
            ],
        ], [
            'image.required' => 'Pilih file gambar yang akan disisipkan.',
            'image.image' => 'File harus berupa gambar (JPG, PNG, atau WEBP).',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $path = $this->mediaService->store($validated['image'], QuestionMediaService::INLINE_FOLDER);

        return response()->json([
            'url' => QuestionMediaService::inlineUrlForPath($path),
            'filename' => basename($path),
        ], 201);
    }

    public function index(Request $request): View
    {
        return $this->renderList($request, null);
    }

    public function bySubtest(Request $request, string $subtest): View
    {
        abort_unless(in_array($subtest, SubMaterial::SUBTESTS, true), 404);

        return $this->renderList($request, $subtest);
    }

    private function renderList(Request $request, ?string $lockedSubtest): View
    {
        $search = trim((string) $request->query('q', ''));
        $subtest = $lockedSubtest ?? (string) $request->query('subtest', '');
        $subMaterialId = $request->integer('sub_material_id') ?: null;
        $status = (string) $request->query('status', '');

        if (! in_array($subtest, SubMaterial::SUBTESTS, true)) {
            $subtest = '';
        }

        if (! in_array($status, Question::STATUSES, true)) {
            $status = '';
        }

        $query = Question::query()
            ->with(['subMaterial', 'options', 'packages:id,name,status'])
            ->withCount('packages')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('body', 'like', "%{$search}%")
                    ->orWhere('explanation', 'like', "%{$search}%")
                    ->orWhere('key_master', 'like', "%{$search}%")
                    ->orWhereHas('options', fn ($opt) => $opt->where('body', 'like', "%{$search}%"));
            });
        }

        if ($subtest !== '') {
            $query->whereHas('subMaterial', fn ($sm) => $sm->where('subtest', $subtest));
        }

        if ($subMaterialId !== null) {
            $query->where('sub_material_id', $subMaterialId);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $questions = $query->paginate(15)->withQueryString();
        $subMaterials = SubMaterial::query()
            ->when($lockedSubtest !== null, fn ($q) => $q->where('subtest', $lockedSubtest))
            ->orderByRaw("CASE subtest WHEN 'twk' THEN 1 WHEN 'tiu' THEN 2 WHEN 'tkp' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        $statusCounts = Question::query()
            ->when($lockedSubtest !== null, fn ($q) => $q->whereHas('subMaterial', fn ($sm) => $sm->where('subtest', $lockedSubtest)))
            ->whereIn('status', [Question::STATUS_DRAFT, Question::STATUS_ARCHIVED])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('operator.questions.index', [
            'questions' => $questions,
            'subMaterials' => $subMaterials,
            'lockedSubtest' => $lockedSubtest,
            'bulkCounts' => [
                'draft' => (int) ($statusCounts[Question::STATUS_DRAFT] ?? 0),
                'archived' => (int) ($statusCounts[Question::STATUS_ARCHIVED] ?? 0),
            ],
            'filters' => [
                'q' => $search,
                'subtest' => $subtest,
                'sub_material_id' => $subMaterialId,
                'status' => $status,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $subMaterials = SubMaterial::query()
            ->orderByRaw("CASE subtest WHEN 'twk' THEN 1 WHEN 'tiu' THEN 2 WHEN 'tkp' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        $defaultSubtest = (string) $request->query('subtest', '');
        if (! in_array($defaultSubtest, SubMaterial::SUBTESTS, true)) {
            $defaultSubtest = '';
        }

        return view('operator.questions.form', [
            'question' => null,
            'subMaterials' => $subMaterials,
            'defaultSubtest' => $defaultSubtest,
            'isLockedByPublishedPackage' => false,
        ]);
    }

    public function store(SaveQuestionRequest $request): RedirectResponse
    {
        /** @var Operator $operator */
        $operator = Auth::guard('operator')->user();

        $question = $this->questionService->create(
            data: $request->validated(),
            files: $request->mediaFiles(),
            operator: $operator,
        );

        return redirect()
            ->route('operator.questions.edit', $question)
            ->with('status', 'Soal berhasil disimpan.');
    }

    public function edit(Question $question): View
    {
        $question->load(['subMaterial', 'options', 'packages:id,name,status']);
        $subMaterials = SubMaterial::query()
            ->orderByRaw("CASE subtest WHEN 'twk' THEN 1 WHEN 'tiu' THEN 2 WHEN 'tkp' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        return view('operator.questions.form', [
            'question' => $question,
            'subMaterials' => $subMaterials,
            'isLockedByPublishedPackage' => $question->isInPublishedPackage(),
        ]);
    }

    public function update(SaveQuestionRequest $request, Question $question): RedirectResponse
    {
        /** @var Operator $operator */
        $operator = Auth::guard('operator')->user();

        $this->questionService->update(
            question: $question,
            data: $request->validated(),
            files: $request->mediaFiles(),
            operator: $operator,
        );

        return redirect()
            ->route('operator.questions.edit', $question)
            ->with('status', 'Perubahan soal berhasil disimpan.');
    }

    public function preview(Question $question): View
    {
        $question->load(['subMaterial', 'options']);

        return view('operator.questions.preview', [
            'question' => $question,
        ]);
    }

    public function markReady(Question $question): RedirectResponse
    {
        /** @var Operator $operator */
        $operator = Auth::guard('operator')->user();

        try {
            $this->questionService->markReady($question, $operator);
        } catch (ValidationException $e) {
            $messages = collect($e->errors())->flatten()->implode(' ');

            return redirect()
                ->back()
                ->with('error', $messages !== '' ? $messages : 'Soal belum memenuhi syarat untuk dijadikan Siap Dipakai.');
        }

        $subtest = $question->subMaterial?->subtest;
        $fallbackUrl = $subtest
            ? route('operator.questions.subtest', $subtest)
            : route('operator.questions.index');

        return redirect()
            ->back(fallback: $fallbackUrl)
            ->with('status', "Soal #{$question->id} berhasil diubah menjadi Siap Dipakai.");
    }

    public function bulkMarkReady(Request $request): RedirectResponse
    {
        /** @var Operator $operator */
        $operator = Auth::guard('operator')->user();

        $validated = $request->validate([
            'mode' => ['required', 'in:selected,by_status'],
            'question_ids' => ['required_if:mode,selected', 'array', 'min:1'],
            'question_ids.*' => ['integer'],
            'target_status' => ['required_if:mode,by_status', 'nullable', 'in:draft,archived,both'],
            'subtest' => ['nullable', 'in:twk,tiu,tkp'],
        ], [
            'question_ids.required_if' => 'Pilih minimal satu soal terlebih dahulu.',
            'question_ids.min' => 'Pilih minimal satu soal terlebih dahulu.',
            'target_status.required_if' => 'Pilih status soal yang ingin diubah.',
        ]);

        $subtest = (string) ($validated['subtest'] ?? '');
        $fallbackUrl = $subtest !== ''
            ? route('operator.questions.subtest', $subtest)
            : route('operator.questions.index');

        $query = Question::query()
            ->with(['subMaterial', 'options'])
            ->whereIn('status', [Question::STATUS_DRAFT, Question::STATUS_ARCHIVED]);

        if ($validated['mode'] === 'selected') {
            $ids = array_values(array_unique(array_map('intval', $validated['question_ids'] ?? [])));
            $query->whereIn('id', $ids);
        } else {
            $targetStatus = (string) $validated['target_status'];
            if ($targetStatus === Question::STATUS_DRAFT) {
                $query->where('status', Question::STATUS_DRAFT);
            } elseif ($targetStatus === Question::STATUS_ARCHIVED) {
                $query->where('status', Question::STATUS_ARCHIVED);
            }

            if ($subtest !== '') {
                $query->whereHas('subMaterial', fn ($sm) => $sm->where('subtest', $subtest));
            }
        }

        $questions = $query->get();

        if ($questions->isEmpty()) {
            return redirect()
                ->back(fallback: $fallbackUrl)
                ->with('error', 'Tidak ada soal berstatus Draft atau Diarsipkan yang sesuai pilihan.');
        }

        $result = $this->questionService->bulkMarkReady($questions, $operator);

        if ($result['updated'] === 0) {
            return redirect()
                ->back(fallback: $fallbackUrl)
                ->with('error', "Tidak ada soal yang berhasil diubah menjadi Siap Dipakai ({$result['skipped']} soal belum lengkap atau terkunci paket terbit).");
        }

        $message = "{$result['updated']} soal berhasil diubah menjadi Siap Dipakai.";
        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} soal dilewati karena isian belum lengkap atau terkunci paket terbit.";
        }

        return redirect()
            ->back(fallback: $fallbackUrl)
            ->with('status', $message);
    }

    public function archive(Question $question): RedirectResponse
    {
        /** @var Operator $operator */
        $operator = Auth::guard('operator')->user();

        try {
            $this->questionService->archive($question, $operator);
        } catch (ValidationException $e) {
            return redirect()
                ->back()
                ->with('error', collect($e->errors())->flatten()->first() ?: 'Soal tidak dapat diarsipkan.');
        }

        return redirect()
            ->route('operator.questions.index')
            ->with('status', "Soal #{$question->id} berhasil diarsipkan.");
    }

    public function destroy(Question $question): RedirectResponse
    {
        try {
            $id = $question->id;
            $this->questionService->delete($question);
        } catch (ValidationException $e) {
            return redirect()
                ->back()
                ->with('error', collect($e->errors())->flatten()->first() ?: 'Soal tidak dapat dihapus.');
        }

        return redirect()
            ->route('operator.questions.index')
            ->with('status', "Soal #{$id} berhasil dihapus.");
    }
}
