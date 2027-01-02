<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\SubMaterial;

class ExamReviewService
{
    /**
     * Membangun payload review seluruh soal (benar, salah, ragu-ragu, kosong)
     * beserta jawaban peserta, waktu pengerjaan, kunci/poin TKP, pembahasan, dan KEY MASTER.
     *
     * @return array{
     *     pkgSnapshot: array<string, mixed>,
     *     reviewItems: list<array<string, mixed>>,
     *     tabCounts: array<string, array{all: int, wrong: int, doubt: int, empty: int}>,
     *     savedHistory: \Illuminate\Database\Eloquent\Collection<int, Attempt>
     * }
     */
    public function buildForAttempt(Attempt $attempt, string $mediaRouteName = 'exam.media.show'): array
    {
        $answersByQuestion = $attempt->answers()->get()->keyBy('question_id');

        $reviewItems = [];
        $tabCounts = [
            SubMaterial::SUBTEST_TWK => ['all' => 0, 'wrong' => 0, 'doubt' => 0, 'empty' => 0],
            SubMaterial::SUBTEST_TIU => ['all' => 0, 'wrong' => 0, 'doubt' => 0, 'empty' => 0],
            SubMaterial::SUBTEST_TKP => ['all' => 0, 'wrong' => 0, 'doubt' => 0, 'empty' => 0],
        ];

        foreach ($attempt->snapshotQuestions() as $q) {
            $position = (int) $q['position'];
            $questionId = (int) $q['question_id'];
            $subtest = (string) ($q['subtest'] ?? 'twk');
            $isTkp = $subtest === SubMaterial::SUBTEST_TKP;

            $ans = $answersByQuestion->get($questionId);
            $selected = $ans?->option ? strtoupper((string) $ans->option) : null;
            $isDoubt = (bool) ($ans?->is_doubt ?? false);
            $secondsSpent = (int) ($ans?->seconds_spent ?? 0);
            $isEmpty = $selected === null;

            $correctOption = isset($q['correct_option']) ? strtoupper((string) $q['correct_option']) : null;
            $earnedPoint = 0;

            $options = [];
            foreach ($q['options'] ?? [] as $opt) {
                $label = strtoupper((string) ($opt['label'] ?? ''));
                $tkpPoint = $isTkp && isset($opt['tkp_point']) ? (int) $opt['tkp_point'] : null;
                $isCorrectOpt = $isTkp ? ($tkpPoint === 5) : (bool) ($opt['is_correct'] ?? ($label === $correctOption));

                if ($selected !== null && $selected === $label) {
                    $earnedPoint = $isTkp ? (int) ($tkpPoint ?? 0) : ($isCorrectOpt ? 5 : 0);
                }

                $options[] = [
                    'label' => $label,
                    'body' => $opt['body'] ?? null,
                    'image_url' => ! empty($opt['image']) ? route($mediaRouteName, [$attempt, $position, 'option-'.$label]) : null,
                    'is_correct' => $isCorrectOpt,
                    'tkp_point' => $tkpPoint,
                    'point_label' => $tkpPoint !== null ? "Poin {$tkpPoint}" : null,
                    'is_selected' => $selected === $label,
                ];
            }

            // Untuk TKP, "salah" didefinisikan sebagai poin < 5.
            // Untuk TWK/TIU, "salah" adalah dijawab tidak sesuai kunci.
            $isWrong = $isTkp
                ? ($earnedPoint < 5)
                : (! $isEmpty && $selected !== $correctOption);

            $isCorrect = $isTkp
                ? ($earnedPoint === 5)
                : (! $isEmpty && $selected === $correctOption);

            if (isset($tabCounts[$subtest])) {
                $tabCounts[$subtest]['all']++;
                if ($isWrong) {
                    $tabCounts[$subtest]['wrong']++;
                }
                if ($isDoubt) {
                    $tabCounts[$subtest]['doubt']++;
                }
                if ($isEmpty) {
                    $tabCounts[$subtest]['empty']++;
                }
            }

            $rawKeyMaster = is_string($q['key_master'] ?? null) ? $q['key_master'] : null;
            $normalizedKeyMaster = ($rawKeyMaster !== null && trim(strip_tags($rawKeyMaster, '<img><svg><math>')) !== '')
                ? $rawKeyMaster
                : null;

            $reviewItems[] = [
                'position' => $position,
                'question_id' => $questionId,
                'subtest' => $subtest,
                'subtest_label' => SubMaterial::labelForSubtest($subtest),
                'sub_material_name' => (string) ($q['sub_material_name'] ?? ''),
                'is_tkp' => $isTkp,
                'body' => $q['body'] ?? null,
                'image_url' => ! empty($q['image']) ? route($mediaRouteName, [$attempt, $position, 'body']) : null,
                'explanation' => $q['explanation'] ?? null,
                'explanation_image_url' => ! empty($q['explanation_image']) ? route($mediaRouteName, [$attempt, $position, 'explanation']) : null,
                'key_master' => $normalizedKeyMaster,
                'correct_option' => $correctOption,
                'selected_option' => $selected,
                'earned_point' => $earnedPoint,
                'is_doubt' => $isDoubt,
                'is_empty' => $isEmpty,
                'is_wrong' => $isWrong,
                'is_correct' => $isCorrect,
                'seconds_spent' => $secondsSpent,
                'options' => $options,
            ];
        }

        $savedHistory = Attempt::query()
            ->where('user_id', $attempt->user_id)
            ->where('package_id', $attempt->package_id)
            ->finished()
            ->orderByDesc('number')
            ->get(['id', 'number', 'score_total', 'passed', 'finished_at']);

        return [
            'pkgSnapshot' => $attempt->snapshotPackage(),
            'reviewItems' => $reviewItems,
            'tabCounts' => $tabCounts,
            'savedHistory' => $savedHistory,
        ];
    }
}
