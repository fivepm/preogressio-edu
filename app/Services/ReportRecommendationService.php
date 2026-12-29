<?php

namespace App\Services;

class ReportRecommendationService
{
    /**
     * Menghasilkan daftar rekomendasi belajar berbasis aturan dari hasil perhitungan ReportService.
     *
     * @param  array<string, mixed>  $reportData
     * @return list<array<string, mixed>>
     */
    public function generate(array $reportData): array
    {
        $lowAccuracyThreshold = (float) config('progressio.report.low_accuracy_threshold_percent', 60.0);
        $lowTkpAvgThreshold = (float) config('progressio.report.low_tkp_avg_threshold', 3.5);
        $manySlowThreshold = (int) config('progressio.report.many_slow_questions_threshold', 5);
        $manyEmptyThreshold = (int) config('progressio.report.many_empty_questions_threshold', 5);
        $slowQuestionSeconds = (int) config('progressio.report.slow_question_seconds', 90);
        $targetSeconds = (int) config('progressio.report.target_seconds_per_question', 54);

        $recommendations = [];

        // Prioritas 1: Subtes di bawah ambang batas, diurutkan dari selisih (defisit) terbesar.
        $failedSubtests = [];
        foreach ($reportData['subtests'] ?? [] as $subKey => $sub) {
            if (! ($sub['passed'] ?? true)) {
                $failedSubtests[] = $sub;
            }
        }

        usort($failedSubtests, static function (array $a, array $b): int {
            // delta negatif: yang paling kecil (-30) punya defisit lebih besar daripada (-5)
            return ((int) $a['delta']) <=> ((int) $b['delta']);
        });

        foreach ($failedSubtests as $sub) {
            $deficit = abs((int) $sub['delta']);
            $recommendations[] = [
                'code' => 'subtest_below_passing',
                'priority' => 1,
                'severity' => 'critical',
                'badge' => 'Prioritas 1',
                'title' => sprintf('Fokus kejar ambang batas %s (kurang %d poin)', $sub['label'], $deficit),
                'description' => sprintf(
                    'Skor %s (%s) saat ini %d dari ambang batas %d. Prioritaskan latihan intensif dan pelajari ulang pembahasan %s hingga melampaui batas lulus.',
                    $sub['label'],
                    $sub['name'],
                    (int) $sub['score'],
                    (int) $sub['passing'],
                    $sub['label']
                ),
                'meta' => [
                    'subtest' => $sub['key'],
                    'label' => $sub['label'],
                    'score' => (int) $sub['score'],
                    'passing' => (int) $sub['passing'],
                    'deficit' => $deficit,
                ],
            ];
        }

        // Prioritas 2: Sub materi TWK/TIU akurasi < 60% atau TKP rata-rata poin < 3,5.
        $weakTwkTiu = [];
        $weakTkp = [];

        foreach ($reportData['sub_materials'] ?? [] as $subKey => $materials) {
            foreach ($materials as $mat) {
                if (($mat['total_questions'] ?? 0) <= 0) {
                    continue;
                }

                if ($mat['is_tkp'] ?? false) {
                    $avgPoint = (float) ($mat['avg_point'] ?? 0.0);
                    if ($avgPoint < $lowTkpAvgThreshold) {
                        $weakTkp[] = $mat;
                    }
                } else {
                    $accuracy = (float) ($mat['accuracy'] ?? 0.0);
                    if ($accuracy < $lowAccuracyThreshold) {
                        $weakTwkTiu[] = $mat;
                    }
                }
            }
        }

        usort($weakTwkTiu, static fn (array $a, array $b): int => ((float) $a['accuracy']) <=> ((float) $b['accuracy']));
        usort($weakTkp, static fn (array $a, array $b): int => ((float) $a['avg_point']) <=> ((float) $b['avg_point']));

        if ($weakTwkTiu !== []) {
            $labels = array_map(
                static fn (array $m): string => sprintf('%s (%s, %.1f%%)', $m['name'], $m['subtest_label'], (float) $m['accuracy']),
                $weakTwkTiu
            );
            $recommendations[] = [
                'code' => 'weak_sub_material_twk_tiu',
                'priority' => 2,
                'severity' => 'warning',
                'badge' => 'Latihan Sub Materi',
                'title' => sprintf('Perkuat %d sub materi TWK/TIU dengan akurasi di bawah %.0f%%', count($weakTwkTiu), $lowAccuracyThreshold),
                'description' => sprintf(
                    'Sub materi yang perlu dilatih lebih rutin: %s. Kerjakan ulang soal bertipe sama dan catat pola kesalahanmu.',
                    implode(', ', $labels)
                ),
                'meta' => [
                    'items' => array_map(static fn (array $m): array => [
                        'subtest' => $m['subtest'],
                        'subtest_label' => $m['subtest_label'],
                        'name' => $m['name'],
                        'accuracy' => (float) $m['accuracy'],
                    ], $weakTwkTiu),
                ],
            ];
        }

        if ($weakTkp !== []) {
            $labels = array_map(
                static fn (array $m): string => sprintf('%s (rata-rata %s/5)', $m['name'], number_format((float) $m['avg_point'], 2, ',', '.')),
                $weakTkp
            );
            $recommendations[] = [
                'code' => 'weak_sub_material_tkp',
                'priority' => 2,
                'severity' => 'warning',
                'badge' => 'Latihan TKP',
                'title' => sprintf(
                    'Tingkatkan %d sub materi TKP dengan rata-rata poin di bawah %s',
                    count($weakTkp),
                    number_format($lowTkpAvgThreshold, 1, ',', '.')
                ),
                'description' => sprintf(
                    'Fokuskan latihan pada sub materi TKP berikut: %s. Pelajari kata kunci opsi poin 5 agar pilihanmu semakin konsisten.',
                    implode(', ', $labels)
                ),
                'meta' => [
                    'items' => array_map(static fn (array $m): array => [
                        'subtest' => $m['subtest'],
                        'subtest_label' => $m['subtest_label'],
                        'name' => $m['name'],
                        'avg_point' => (float) $m['avg_point'],
                    ], $weakTkp),
                ],
            ];
        }

        // Prioritas 3: Banyak soal lambat (> 90 detik) -> sarankan membaca KEY MASTER soal terkait.
        $slowCount = (int) ($reportData['timing']['slow_question_count'] ?? 0);
        if ($slowCount >= $manySlowThreshold) {
            $slowQuestions = array_values(array_filter(
                $reportData['timing']['per_question'] ?? [],
                static fn (array $q): bool => (bool) ($q['is_slow'] ?? false)
            ));
            usort($slowQuestions, static function (array $a, array $b): int {
                $cmp = ((int) $b['seconds_spent']) <=> ((int) $a['seconds_spent']);

                return $cmp !== 0 ? $cmp : ((int) $a['position'] <=> (int) $b['position']);
            });
            $topSlow = array_slice($slowQuestions, 0, 5);
            $positions = array_map(static fn (array $q): int => (int) $q['position'], $topSlow);
            $positionLabels = array_map(static fn (int $p): string => '#'.$p, $positions);

            $recommendations[] = [
                'code' => 'many_slow_questions',
                'priority' => 3,
                'severity' => 'warning',
                'badge' => 'KEY MASTER',
                'title' => sprintf('Terdapat %d soal lambat (lebih dari %d detik)', $slowCount, $slowQuestionSeconds),
                'description' => sprintf(
                    'Baca bagian KEY MASTER pada pembahasan soal terlama (%s) untuk mempelajari langkah penyelesaian cepat. Target ideal pengerjaan adalah sekitar %d detik per soal.',
                    implode(', ', $positionLabels),
                    $targetSeconds
                ),
                'meta' => [
                    'slow_count' => $slowCount,
                    'positions' => $positions,
                ],
            ];
        }

        // Prioritas 4: Banyak soal kosong -> saran manajemen waktu.
        $emptyCount = (int) ($reportData['summary']['empty'] ?? 0);
        if ($emptyCount >= $manyEmptyThreshold) {
            $recommendations[] = [
                'code' => 'many_empty_questions',
                'priority' => 4,
                'severity' => 'warning',
                'badge' => 'Manajemen Waktu',
                'title' => sprintf('Masih ada %d soal kosong yang belum dijawab', $emptyCount),
                'description' => sprintf(
                    'Tidak ada pengurangan nilai untuk jawaban salah di SKD. Terapkan batas waktu sekitar %d detik per soal, tandai Ragu-ragu pada soal sulit untuk dilewati dulu, lalu pastikan semua soal terisi sebelum waktu habis.',
                    $targetSeconds
                ),
                'meta' => [
                    'empty_count' => $emptyCount,
                ],
            ];
        }

        // Jika semua aman: sarankan mencoba paket berikutnya.
        if ($recommendations === []) {
            $recommendations[] = [
                'code' => 'all_good',
                'priority' => 5,
                'severity' => 'success',
                'badge' => 'Target Tercapai',
                'title' => 'Performa keseluruhan sudah aman, lanjutkan ke paket berikutnya',
                'description' => 'Ketiga ambang batas terpenuhi, seluruh sub materi berada di atas batas aman, serta ritme waktu pengerjaan terjaga. Coba paket try out berikutnya untuk menjaga konsistensi dan menguji variasi soal baru.',
                'meta' => [],
            ];
        }

        return $recommendations;
    }
}
