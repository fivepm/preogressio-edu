<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Question;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PackageCompositionService
{
    /**
     * @return array{
     *     counts: array{twk: int, tiu: int, tkp: int, total: int},
     *     required: array{twk: int, tiu: int, tkp: int, total: int},
     *     non_ready_count: int,
     *     position_valid: bool,
     *     can_publish: bool,
     *     reasons: list<string>
     * }
     */
    public function summary(TryoutPackage $package): array
    {
        $questions = $package->questions()
            ->with('subMaterial:id,subtest,name')
            ->get();

        $counts = [
            SubMaterial::SUBTEST_TWK => 0,
            SubMaterial::SUBTEST_TIU => 0,
            SubMaterial::SUBTEST_TKP => 0,
        ];

        $nonReadyCount = 0;
        $positionValid = true;

        foreach ($questions as $question) {
            $subtest = $question->subMaterial?->subtest;
            if (! $subtest || ! isset($counts[$subtest])) {
                $positionValid = false;
                continue;
            }

            $counts[$subtest]++;

            if ($question->status !== Question::STATUS_READY) {
                $nonReadyCount++;
            }

            $position = (int) $question->pivot->position;
            [$minPos, $maxPos] = SubMaterial::POSITION_RANGES[$subtest];
            if ($position < $minPos || $position > $maxPos) {
                $positionValid = false;
            }
        }

        $total = $counts['twk'] + $counts['tiu'] + $counts['tkp'];
        $required = [
            'twk' => SubMaterial::REQUIRED_COUNTS[SubMaterial::SUBTEST_TWK],
            'tiu' => SubMaterial::REQUIRED_COUNTS[SubMaterial::SUBTEST_TIU],
            'tkp' => SubMaterial::REQUIRED_COUNTS[SubMaterial::SUBTEST_TKP],
            'total' => 110,
        ];

        $reasons = [];
        if ($counts['twk'] !== $required['twk']) {
            $reasons[] = "Jumlah soal TWK harus tepat {$required['twk']} (saat ini {$counts['twk']}).";
        }
        if ($counts['tiu'] !== $required['tiu']) {
            $reasons[] = "Jumlah soal TIU harus tepat {$required['tiu']} (saat ini {$counts['tiu']}).";
        }
        if ($counts['tkp'] !== $required['tkp']) {
            $reasons[] = "Jumlah soal TKP harus tepat {$required['tkp']} (saat ini {$counts['tkp']}).";
        }
        if ($nonReadyCount > 0) {
            $reasons[] = "Masih ada {$nonReadyCount} soal di dalam paket yang statusnya bukan Siap Dipakai.";
        }
        if (! $positionValid) {
            $reasons[] = 'Urutan posisi soal tidak sesuai rentang (TWK 1-30, TIU 31-65, TKP 66-110).';
        }

        return [
            'counts' => [
                'twk' => $counts['twk'],
                'tiu' => $counts['tiu'],
                'tkp' => $counts['tkp'],
                'total' => $total,
            ],
            'required' => $required,
            'non_ready_count' => $nonReadyCount,
            'position_valid' => $positionValid,
            'can_publish' => $reasons === [],
            'reasons' => $reasons,
        ];
    }

    /**
     * @param  list<int>  $questionIds
     */
    public function attachQuestions(TryoutPackage $package, array $questionIds): int
    {
        $this->assertDraft($package);

        $ids = array_values(array_unique(array_map('intval', $questionIds)));
        if ($ids === []) {
            throw ValidationException::withMessages([
                'question_ids' => 'Pilih minimal satu soal untuk ditambahkan ke paket.',
            ]);
        }

        $questions = Question::query()
            ->with('subMaterial:id,subtest')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $added = 0;

        DB::transaction(function () use ($package, $ids, $questions, &$added): void {
            $existingIds = $package->questions()->pluck('questions.id')->all();
            $existingBySubtest = $this->positionsBySubtest($package);

            foreach ($ids as $id) {
                $question = $questions->get($id);
                if (! $question) {
                    throw ValidationException::withMessages([
                        'question_ids' => "Soal #{$id} tidak ditemukan.",
                    ]);
                }

                if ($question->status !== Question::STATUS_READY) {
                    throw ValidationException::withMessages([
                        'question_ids' => "Soal #{$id} belum berstatus Siap Dipakai.",
                    ]);
                }

                if ($package->isAkbarOnly()) {
                    $usedInOtherPackage = $question->packages()
                        ->where('tryout_packages.id', '!=', $package->id)
                        ->exists();

                    if ($usedInOtherPackage) {
                        throw ValidationException::withMessages([
                            'question_ids' => "Soal #{$id} sudah dipakai di paket lain sehingga tidak boleh dipakai di Try Out Akbar.",
                        ]);
                    }
                } else {
                    $usedInAkbarPackage = $question->packages()
                        ->where('tryout_packages.is_akbar_only', true)
                        ->exists();

                    if ($usedInAkbarPackage) {
                        throw ValidationException::withMessages([
                            'question_ids' => "Soal #{$id} sudah dipakai di Try Out Akbar sehingga tidak boleh dipakai di paket lain.",
                        ]);
                    }
                }

                if (in_array($id, $existingIds, true)) {
                    continue;
                }

                $subtest = $question->subMaterial?->subtest;
                if (! $subtest || ! isset(SubMaterial::POSITION_RANGES[$subtest])) {
                    throw ValidationException::withMessages([
                        'question_ids' => "Subtes soal #{$id} tidak valid.",
                    ]);
                }

                [$minPos, $maxPos] = SubMaterial::POSITION_RANGES[$subtest];
                $usedPositions = $existingBySubtest[$subtest] ?? [];

                $nextPos = null;
                for ($pos = $minPos; $pos <= $maxPos; $pos++) {
                    if (! in_array($pos, $usedPositions, true)) {
                        $nextPos = $pos;
                        break;
                    }
                }

                if ($nextPos === null) {
                    $label = SubMaterial::labelForSubtest($subtest);
                    $limit = SubMaterial::REQUIRED_COUNTS[$subtest];
                    throw ValidationException::withMessages([
                        'question_ids' => "Kuota soal {$label} pada paket ini sudah penuh ({$limit} soal).",
                    ]);
                }

                $package->questions()->attach($question->id, ['position' => $nextPos]);
                $existingIds[] = $question->id;
                $existingBySubtest[$subtest][] = $nextPos;
                $added++;
            }
        });

        if ($added > 0) {
            AuditLog::record(
                actorType: 'admin',
                actorIdentifier: (string) config('progressio.admin.username', 'admin'),
                action: 'package.questions_attached',
                targetType: 'tryout_package',
                targetId: $package->id,
                metadata: ['added_count' => $added],
            );
        }

        return $added;
    }

    /**
     * Pilih soal siap pakai secara acak per sub materi, dengan prioritas utama
     * soal yang belum pernah masuk ke paket mana pun lalu yang paling sedikit masuk ke paket.
     *
     * @param  array<int|string, int|string|null>  $countsBySubMaterial
     */
    public function attachRandomQuestionsBySubMaterial(
        TryoutPackage $package,
        string $subtest,
        array $countsBySubMaterial,
    ): int {
        $this->assertDraft($package);

        if (! isset(SubMaterial::POSITION_RANGES[$subtest])) {
            throw ValidationException::withMessages([
                'subtest' => 'Subtes tidak valid.',
            ]);
        }

        $requested = [];
        foreach ($countsBySubMaterial as $subMaterialId => $rawCount) {
            $count = (int) $rawCount;
            if ($count > 0) {
                $requested[(int) $subMaterialId] = $count;
            }
        }

        if ($requested === []) {
            throw ValidationException::withMessages([
                'counts' => 'Masukkan minimal 1 jumlah soal pada salah satu sub materi.',
            ]);
        }

        $existingCount = $package->questions()
            ->whereHas('subMaterial', fn ($q) => $q->where('subtest', $subtest))
            ->count();
        $required = SubMaterial::REQUIRED_COUNTS[$subtest];
        $remainingQuota = max(0, $required - $existingCount);
        $totalRequested = array_sum($requested);

        if ($totalRequested > $remainingQuota) {
            $label = SubMaterial::labelForSubtest($subtest);
            throw ValidationException::withMessages([
                'counts' => "Total soal yang diminta ({$totalRequested}) melebihi sisa kuota {$label} ({$remainingQuota} soal).",
            ]);
        }

        $subMaterials = SubMaterial::query()
            ->where('subtest', $subtest)
            ->whereIn('id', array_keys($requested))
            ->get()
            ->keyBy('id');

        foreach (array_keys($requested) as $subMaterialId) {
            if (! $subMaterials->has($subMaterialId)) {
                throw ValidationException::withMessages([
                    'counts' => 'Terdapat sub materi yang tidak sesuai dengan subtes aktif.',
                ]);
            }
        }

        $selectedIdsInPackage = $package->questions()->pluck('questions.id')->all();
        $pickedIds = [];

        foreach ($requested as $subMaterialId => $count) {
            $subMaterial = $subMaterials->get($subMaterialId);

            $candidates = Question::query()
                ->where('status', Question::STATUS_READY)
                ->where('sub_material_id', $subMaterialId)
                ->when($selectedIdsInPackage !== [], fn ($q) => $q->whereNotIn('id', $selectedIdsInPackage))
                ->when(
                    $package->isAkbarOnly(),
                    fn ($q) => $q->whereDoesntHave('packages', fn ($pq) => $pq->where('tryout_packages.id', '!=', $package->id)),
                    fn ($q) => $q->whereDoesntHave('packages', fn ($pq) => $pq->where('tryout_packages.is_akbar_only', true)),
                )
                ->withCount('packages')
                ->get(['id', 'sub_material_id']);

            if ($candidates->count() < $count) {
                throw ValidationException::withMessages([
                    'counts' => "Sub materi {$subMaterial->name} hanya memiliki {$candidates->count()} soal Siap Dipakai yang belum masuk paket ini (diminta {$count}).",
                ]);
            }

            $picked = $candidates
                ->groupBy('packages_count')
                ->sortKeys()
                ->flatMap(fn ($group) => $group->shuffle())
                ->take($count)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            array_push($pickedIds, ...$picked);
        }

        $added = $this->attachQuestions($package, $pickedIds);

        if ($added > 0) {
            AuditLog::record(
                actorType: 'admin',
                actorIdentifier: (string) config('progressio.admin.username', 'admin'),
                action: 'package.questions_random_attached',
                targetType: 'tryout_package',
                targetId: $package->id,
                metadata: [
                    'subtest' => $subtest,
                    'requested_by_sub_material' => $requested,
                    'added_count' => $added,
                ],
            );
        }

        return $added;
    }

    public function detachQuestion(TryoutPackage $package, Question $question): void
    {
        $this->assertDraft($package);

        $subtest = $question->subMaterial?->subtest;

        DB::transaction(function () use ($package, $question, $subtest): void {
            $package->questions()->detach($question->id);

            if ($subtest && isset(SubMaterial::POSITION_RANGES[$subtest])) {
                $remainingIds = $package->questions()
                    ->whereHas('subMaterial', fn ($q) => $q->where('subtest', $subtest))
                    ->orderBy('package_question.position')
                    ->pluck('questions.id')
                    ->all();

                $this->rewriteSubtestPositions($package, $subtest, $remainingIds);
            }
        });

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'package.question_detached',
            targetType: 'tryout_package',
            targetId: $package->id,
            metadata: ['question_id' => $question->id],
        );
    }

    /**
     * @param  list<int>  $orderedQuestionIds
     */
    public function reorderSubtest(TryoutPackage $package, string $subtest, array $orderedQuestionIds): void
    {
        $this->assertDraft($package);

        if (! isset(SubMaterial::POSITION_RANGES[$subtest])) {
            throw ValidationException::withMessages([
                'subtest' => 'Subtes tidak valid.',
            ]);
        }

        $ordered = array_values(array_unique(array_map('intval', $orderedQuestionIds)));

        $currentIds = $package->questions()
            ->whereHas('subMaterial', fn ($q) => $q->where('subtest', $subtest))
            ->orderBy('package_question.position')
            ->pluck('questions.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $sortedCurrent = $currentIds;
        $sortedOrdered = $ordered;
        sort($sortedCurrent);
        sort($sortedOrdered);

        if ($sortedCurrent !== $sortedOrdered) {
            throw ValidationException::withMessages([
                'question_ids' => 'Daftar urutan soal tidak cocok dengan soal yang ada di paket.',
            ]);
        }

        DB::transaction(function () use ($package, $subtest, $ordered): void {
            $this->rewriteSubtestPositions($package, $subtest, $ordered);
        });

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'package.questions_reordered',
            targetType: 'tryout_package',
            targetId: $package->id,
            metadata: ['subtest' => $subtest, 'count' => count($ordered)],
        );
    }

    public function moveQuestion(TryoutPackage $package, Question $question, string $direction): void
    {
        $this->assertDraft($package);

        $subtest = $question->subMaterial?->subtest;
        if (! $subtest || ! isset(SubMaterial::POSITION_RANGES[$subtest])) {
            return;
        }

        $ordered = $package->questions()
            ->whereHas('subMaterial', fn ($q) => $q->where('subtest', $subtest))
            ->orderBy('package_question.position')
            ->pluck('questions.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $index = array_search($question->id, $ordered, true);
        if ($index === false) {
            return;
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapIndex < 0 || $swapIndex >= count($ordered)) {
            return;
        }

        [$ordered[$index], $ordered[$swapIndex]] = [$ordered[$swapIndex], $ordered[$index]];

        $this->reorderSubtest($package, $subtest, $ordered);
    }

    public function publish(TryoutPackage $package): void
    {
        $summary = $this->summary($package);

        if (! $summary['can_publish']) {
            throw ValidationException::withMessages([
                'publish' => implode(' ', $summary['reasons']),
            ]);
        }

        $package->update([
            'status' => TryoutPackage::STATUS_PUBLISHED,
            'is_open_for_sale' => true,
        ]);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'package.published',
            targetType: 'tryout_package',
            targetId: $package->id,
            metadata: ['counts' => $summary['counts']],
        );
    }

    public function unpublish(TryoutPackage $package): void
    {
        $package->update([
            'status' => TryoutPackage::STATUS_DRAFT,
            'is_open_for_sale' => false,
        ]);

        AuditLog::record(
            actorType: 'admin',
            actorIdentifier: (string) config('progressio.admin.username', 'admin'),
            action: 'package.unpublished',
            targetType: 'tryout_package',
            targetId: $package->id,
            metadata: ['name' => $package->name],
        );
    }

    private function assertDraft(TryoutPackage $package): void
    {
        if ($package->isPublished()) {
            throw ValidationException::withMessages([
                'package' => 'Paket sudah terbit. Kembalikan paket ke draft terlebih dahulu sebelum mengubah susunan soal.',
            ]);
        }
    }

    /**
     * @return array<string, list<int>>
     */
    private function positionsBySubtest(TryoutPackage $package): array
    {
        $rows = $package->questions()
            ->with('subMaterial:id,subtest')
            ->get();

        $map = [
            SubMaterial::SUBTEST_TWK => [],
            SubMaterial::SUBTEST_TIU => [],
            SubMaterial::SUBTEST_TKP => [],
        ];

        foreach ($rows as $row) {
            $subtest = $row->subMaterial?->subtest;
            if ($subtest && isset($map[$subtest])) {
                $map[$subtest][] = (int) $row->pivot->position;
            }
        }

        return $map;
    }

    /**
     * @param  list<int>  $orderedIds
     */
    private function rewriteSubtestPositions(TryoutPackage $package, string $subtest, array $orderedIds): void
    {
        if ($orderedIds === []) {
            return;
        }

        [$minPos] = SubMaterial::POSITION_RANGES[$subtest];
        $now = now();

        // Hapus baris pivot subtes terkait lalu sisipkan ulang dengan posisi rapat
        // agar tidak bertabrakan dengan unique index (package_id, position).
        DB::table('package_question')
            ->where('package_id', $package->id)
            ->whereIn('question_id', $orderedIds)
            ->delete();

        $inserts = [];
        foreach ($orderedIds as $offset => $questionId) {
            $inserts[] = [
                'package_id' => $package->id,
                'question_id' => $questionId,
                'position' => $minPos + $offset,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('package_question')->insert($inserts);
    }
}
