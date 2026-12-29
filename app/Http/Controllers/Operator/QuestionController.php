<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\SaveQuestionRequest;
use App\Models\Operator;
use App\Models\Question;
use App\Models\SubMaterial;
use App\Services\QuestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function __construct(
        private readonly QuestionService $questionService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $subtest = (string) $request->query('subtest', '');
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
            ->orderByRaw("CASE subtest WHEN 'twk' THEN 1 WHEN 'tiu' THEN 2 WHEN 'tkp' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        return view('operator.questions.index', [
            'questions' => $questions,
            'subMaterials' => $subMaterials,
            'filters' => [
                'q' => $search,
                'subtest' => $subtest,
                'sub_material_id' => $subMaterialId,
                'status' => $status,
            ],
        ]);
    }

    public function create(): View
    {
        $subMaterials = SubMaterial::query()
            ->orderByRaw("CASE subtest WHEN 'twk' THEN 1 WHEN 'tiu' THEN 2 WHEN 'tkp' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        return view('operator.questions.form', [
            'question' => null,
            'subMaterials' => $subMaterials,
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
