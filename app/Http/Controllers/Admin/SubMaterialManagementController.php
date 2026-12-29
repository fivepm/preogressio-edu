<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SubMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubMaterialManagementController extends Controller
{
    public function index(Request $request): View
    {
        $subtest = trim((string) $request->query('subtest', ''));
        if ($subtest !== '' && ! in_array($subtest, SubMaterial::SUBTESTS, true)) {
            $subtest = '';
        }

        $search = trim((string) $request->query('q', ''));

        $subMaterials = SubMaterial::query()
            ->withCount('questions')
            ->when($subtest !== '', fn ($q) => $q->where('subtest', $subtest))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderByRaw("CASE subtest WHEN 'twk' THEN 1 WHEN 'tiu' THEN 2 WHEN 'tkp' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        $countsBySubtest = SubMaterial::query()
            ->selectRaw('subtest, COUNT(*) as total')
            ->groupBy('subtest')
            ->pluck('total', 'subtest')
            ->all();

        return view('admin.sub-materials.index', [
            'subMaterials' => $subMaterials,
            'countsBySubtest' => [
                'all' => array_sum($countsBySubtest),
                'twk' => (int) ($countsBySubtest['twk'] ?? 0),
                'tiu' => (int) ($countsBySubtest['tiu'] ?? 0),
                'tkp' => (int) ($countsBySubtest['tkp'] ?? 0),
            ],
            'filters' => [
                'subtest' => $subtest,
                'q' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'subtest' => strtolower(trim((string) $request->input('subtest'))),
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'subtest' => ['required', Rule::in(SubMaterial::SUBTESTS)],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('sub_materials', 'name')->where(fn ($q) => $q->where('subtest', $request->input('subtest'))),
            ],
        ], [
            'subtest.required' => 'Subtes wajib dipilih.',
            'subtest.in' => 'Subtes harus TWK, TIU, atau TKP.',
            'name.required' => 'Nama sub materi wajib diisi.',
            'name.max' => 'Nama sub materi maksimal 100 karakter.',
            'name.unique' => 'Nama sub materi tersebut sudah ada pada subtes yang dipilih.',
        ]);

        $subMaterial = SubMaterial::query()->create($validated);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'sub_material.created',
            targetType: 'sub_material',
            targetId: $subMaterial->id,
            metadata: [
                'subtest' => $subMaterial->subtest,
                'name' => $subMaterial->name,
            ],
        );

        return redirect()
            ->route('admin.sub-materials.index', ['subtest' => $subMaterial->subtest])
            ->with('status', "Sub materi {$subMaterial->name} ({$subMaterial->subtestLabel()}) berhasil ditambahkan.");
    }

    public function update(Request $request, SubMaterial $subMaterial): RedirectResponse
    {
        $hasQuestions = $subMaterial->questions()->exists();
        $targetSubtest = $hasQuestions
            ? $subMaterial->subtest
            : strtolower(trim((string) $request->input('subtest', $subMaterial->subtest)));

        $request->merge([
            'subtest' => $targetSubtest,
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'subtest' => ['required', Rule::in(SubMaterial::SUBTESTS)],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('sub_materials', 'name')
                    ->where(fn ($q) => $q->where('subtest', $targetSubtest))
                    ->ignore($subMaterial->id),
            ],
        ], [
            'subtest.required' => 'Subtes wajib dipilih.',
            'subtest.in' => 'Subtes harus TWK, TIU, atau TKP.',
            'name.required' => 'Nama sub materi wajib diisi.',
            'name.max' => 'Nama sub materi maksimal 100 karakter.',
            'name.unique' => 'Nama sub materi tersebut sudah ada pada subtes yang dipilih.',
        ]);

        $before = $subMaterial->only(['subtest', 'name']);

        $subMaterial->update([
            'subtest' => $targetSubtest,
            'name' => $validated['name'],
        ]);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'sub_material.updated',
            targetType: 'sub_material',
            targetId: $subMaterial->id,
            metadata: [
                'before' => $before,
                'after' => $subMaterial->only(['subtest', 'name']),
            ],
        );

        return redirect()
            ->route('admin.sub-materials.index', ['subtest' => $subMaterial->subtest])
            ->with('status', "Sub materi {$subMaterial->name} berhasil diperbarui.");
    }

    public function destroy(SubMaterial $subMaterial): RedirectResponse
    {
        $questionsCount = $subMaterial->questions()->count();
        if ($questionsCount > 0) {
            return redirect()
                ->route('admin.sub-materials.index', ['subtest' => $subMaterial->subtest])
                ->with('error', "Sub materi {$subMaterial->name} tidak dapat dihapus karena masih digunakan oleh {$questionsCount} soal.");
        }

        $name = $subMaterial->name;
        $subtest = $subMaterial->subtest;
        $id = $subMaterial->id;
        $subMaterial->delete();

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'sub_material.deleted',
            targetType: 'sub_material',
            targetId: $id,
            metadata: [
                'subtest' => $subtest,
                'name' => $name,
            ],
        );

        return redirect()
            ->route('admin.sub-materials.index', ['subtest' => $subtest])
            ->with('status', "Sub materi {$name} berhasil dihapus.");
    }
}
