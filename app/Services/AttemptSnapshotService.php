<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\AttemptMediaReference;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use Illuminate\Validation\ValidationException;

class AttemptSnapshotService
{
    public const SNAPSHOT_VERSION = 1;

    /**
     * @return array<string, mixed>
     */
    public function buildForPackage(TryoutPackage $package): array
    {
        $questions = $package->questions()
            ->with(['subMaterial:id,subtest,name', 'options'])
            ->get();

        $counts = [
            SubMaterial::SUBTEST_TWK => 0,
            SubMaterial::SUBTEST_TIU => 0,
            SubMaterial::SUBTEST_TKP => 0,
        ];

        $snapshotQuestions = [];

        foreach ($questions as $question) {
            $subtest = $question->subMaterial?->subtest;
            if (! $subtest || ! isset($counts[$subtest])) {
                throw ValidationException::withMessages([
                    'package' => 'Paket belum siap dikerjakan karena terdapat soal dengan subtes tidak valid.',
                ]);
            }

            if ($question->status !== Question::STATUS_READY) {
                throw ValidationException::withMessages([
                    'package' => 'Paket belum siap dikerjakan karena masih ada soal yang belum berstatus Siap Dipakai.',
                ]);
            }

            $counts[$subtest]++;

            $optionsByLabel = $question->options->keyBy('label');
            $snapshotOptions = [];
            $correctOption = null;

            foreach (QuestionOption::LABELS as $label) {
                $opt = $optionsByLabel->get($label);
                $isCorrect = $subtest !== SubMaterial::SUBTEST_TKP && (bool) ($opt?->is_correct ?? false);
                if ($isCorrect) {
                    $correctOption = $label;
                }

                $snapshotOptions[] = [
                    'label' => $label,
                    'body' => $opt?->body,
                    'image' => $opt?->image,
                    'is_correct' => $isCorrect,
                    'tkp_point' => $subtest === SubMaterial::SUBTEST_TKP ? ($opt?->tkp_point !== null ? (int) $opt->tkp_point : null) : null,
                ];
            }

            $snapshotQuestions[] = [
                'position' => (int) $question->pivot->position,
                'question_id' => (int) $question->id,
                'subtest' => $subtest,
                'sub_material_id' => (int) $question->sub_material_id,
                'sub_material_name' => (string) ($question->subMaterial?->name ?? ''),
                'body' => $question->body,
                'image' => $question->image,
                'explanation' => $question->explanation,
                'key_master' => $question->key_master,
                'explanation_image' => $question->explanation_image,
                'correct_option' => $correctOption,
                'options' => $snapshotOptions,
            ];
        }

        if (
            $counts[SubMaterial::SUBTEST_TWK] !== SubMaterial::REQUIRED_COUNTS[SubMaterial::SUBTEST_TWK]
            || $counts[SubMaterial::SUBTEST_TIU] !== SubMaterial::REQUIRED_COUNTS[SubMaterial::SUBTEST_TIU]
            || $counts[SubMaterial::SUBTEST_TKP] !== SubMaterial::REQUIRED_COUNTS[SubMaterial::SUBTEST_TKP]
        ) {
            throw ValidationException::withMessages([
                'package' => 'Paket belum lengkap 110 soal (30 TWK, 35 TIU, 45 TKP) sehingga belum dapat dikerjakan.',
            ]);
        }

        usort($snapshotQuestions, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        $defaults = TryoutPackage::defaultPassingGrades((string) $package->type);

        return [
            'version' => self::SNAPSHOT_VERSION,
            'package' => [
                'id' => (int) $package->id,
                'name' => (string) $package->name,
                'slug' => (string) $package->slug,
                'type' => (string) $package->type,
                'duration_minutes' => (int) config('progressio.exam.duration_minutes', 100),
                'passing_twk' => (int) ($package->passing_twk ?? $defaults['passing_twk']),
                'passing_tiu' => (int) ($package->passing_tiu ?? $defaults['passing_tiu']),
                'passing_tkp' => (int) ($package->passing_tkp ?? $defaults['passing_tkp']),
            ],
            'questions' => $snapshotQuestions,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return list<string>
     */
    public function extractMediaPaths(array $snapshot): array
    {
        $paths = [];
        $questions = is_array($snapshot['questions'] ?? null) ? $snapshot['questions'] : [];

        foreach ($questions as $question) {
            if (! empty($question['image']) && is_string($question['image'])) {
                $paths[] = $question['image'];
            }
            if (! empty($question['explanation_image']) && is_string($question['explanation_image'])) {
                $paths[] = $question['explanation_image'];
            }
            foreach (['body', 'explanation', 'key_master'] as $htmlField) {
                if (! empty($question[$htmlField]) && is_string($question[$htmlField])) {
                    foreach (QuestionMediaService::extractInlinePaths($question[$htmlField]) as $inlinePath) {
                        $paths[] = $inlinePath;
                    }
                }
            }

            $options = is_array($question['options'] ?? null) ? $question['options'] : [];
            foreach ($options as $option) {
                if (! empty($option['image']) && is_string($option['image'])) {
                    $paths[] = $option['image'];
                }
                if (! empty($option['body']) && is_string($option['body'])) {
                    foreach (QuestionMediaService::extractInlinePaths($option['body']) as $inlinePath) {
                        $paths[] = $inlinePath;
                    }
                }
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function syncMediaReferences(Attempt $attempt, array $snapshot): void
    {
        $paths = $this->extractMediaPaths($snapshot);
        if ($paths === []) {
            return;
        }

        $now = now();
        $rows = array_map(
            static fn (string $path): array => [
                'attempt_id' => $attempt->id,
                'path' => $path,
                'created_at' => $now,
            ],
            $paths
        );

        AttemptMediaReference::query()->insertOrIgnore($rows);
    }

    /**
     * Proyeksi soal aman untuk dikirim ke browser saat ujian berlangsung.
     * Sengaja tidak menyertakan kunci jawaban, poin TKP, pembahasan, maupun KEY MASTER.
     *
     * @return list<array<string, mixed>>
     */
    public function publicExamQuestions(Attempt $attempt, callable $mediaUrlResolver): array
    {
        $result = [];

        foreach ($attempt->snapshotQuestions() as $question) {
            $position = (int) $question['position'];
            $safeOptions = [];

            foreach ($question['options'] ?? [] as $option) {
                $label = (string) $option['label'];
                $safeOptions[] = [
                    'label' => $label,
                    'body' => $option['body'] ?? null,
                    'image_url' => ! empty($option['image']) ? $mediaUrlResolver($position, 'option-'.$label) : null,
                ];
            }

            $result[] = [
                'position' => $position,
                'question_id' => (int) $question['question_id'],
                'subtest' => (string) $question['subtest'],
                'sub_material_name' => (string) ($question['sub_material_name'] ?? ''),
                'body' => $question['body'] ?? null,
                'image_url' => ! empty($question['image']) ? $mediaUrlResolver($position, 'body') : null,
                'options' => $safeOptions,
            ];
        }

        return $result;
    }

    public function resolveMediaPathFromSnapshot(Attempt $attempt, int $position, string $slot): ?string
    {
        $question = $attempt->snapshotQuestionByPosition($position);
        if (! $question) {
            return null;
        }

        if ($slot === 'body') {
            return is_string($question['image'] ?? null) ? $question['image'] : null;
        }

        if ($slot === 'explanation') {
            return is_string($question['explanation_image'] ?? null) ? $question['explanation_image'] : null;
        }

        if (str_starts_with($slot, 'option-')) {
            $label = strtoupper(substr($slot, 7));
            foreach ($question['options'] ?? [] as $option) {
                if (($option['label'] ?? '') === $label) {
                    return is_string($option['image'] ?? null) ? $option['image'] : null;
                }
            }
        }

        return null;
    }
}
