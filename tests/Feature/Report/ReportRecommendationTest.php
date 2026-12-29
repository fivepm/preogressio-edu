<?php

namespace Tests\Feature\Report;

use App\Services\ReportRecommendationService;
use Tests\TestCase;

class ReportRecommendationTest extends TestCase
{
    public function test_failed_subtests_are_priority_1_and_sorted_by_largest_deficit_first(): void
    {
        $service = app(ReportRecommendationService::class);

        $reportData = $this->baseSafeReport();
        $reportData['subtests']['twk']['score'] = 55;
        $reportData['subtests']['twk']['passing'] = 65;
        $reportData['subtests']['twk']['delta'] = -10;
        $reportData['subtests']['twk']['passed'] = false;

        $reportData['subtests']['tiu']['score'] = 50;
        $reportData['subtests']['tiu']['passing'] = 80;
        $reportData['subtests']['tiu']['delta'] = -30;
        $reportData['subtests']['tiu']['passed'] = false;

        $reportData['subtests']['tkp']['score'] = 150;
        $reportData['subtests']['tkp']['passing'] = 166;
        $reportData['subtests']['tkp']['delta'] = -16;
        $reportData['subtests']['tkp']['passed'] = false;

        $recs = $service->generate($reportData);

        $subtestRecs = array_values(array_filter($recs, fn ($r) => $r['code'] === 'subtest_below_passing'));
        $this->assertCount(3, $subtestRecs);
        $this->assertSame(['tiu', 'tkp', 'twk'], array_map(fn ($r) => $r['meta']['subtest'], $subtestRecs));
        $this->assertSame([30, 16, 10], array_map(fn ($r) => $r['meta']['deficit'], $subtestRecs));
        $this->assertSame([1, 1, 1], array_map(fn ($r) => $r['priority'], $subtestRecs));
    }

    public function test_weak_sub_materials_trigger_practice_recommendations_for_twk_tiu_and_tkp(): void
    {
        $service = app(ReportRecommendationService::class);

        $reportData = $this->baseSafeReport();
        $reportData['sub_materials']['twk'] = [
            [
                'subtest' => 'twk',
                'subtest_label' => 'TWK',
                'name' => 'Integritas',
                'is_tkp' => false,
                'total_questions' => 6,
                'accuracy' => 50.0,
                'avg_point' => null,
            ],
            [
                'subtest' => 'twk',
                'subtest_label' => 'TWK',
                'name' => 'Nasionalisme',
                'is_tkp' => false,
                'total_questions' => 6,
                'accuracy' => 83.3,
                'avg_point' => null,
            ],
        ];
        $reportData['sub_materials']['tkp'] = [
            [
                'subtest' => 'tkp',
                'subtest_label' => 'TKP',
                'name' => 'Anti Radikalisme',
                'is_tkp' => true,
                'total_questions' => 8,
                'accuracy' => null,
                'avg_point' => 3.25,
            ],
        ];

        $recs = $service->generate($reportData);
        $codes = array_column($recs, 'code');

        $this->assertContains('weak_sub_material_twk_tiu', $codes);
        $this->assertContains('weak_sub_material_tkp', $codes);
        $this->assertNotContains('all_good', $codes);

        $twkRec = collect($recs)->firstWhere('code', 'weak_sub_material_twk_tiu');
        $this->assertStringContainsString('Integritas', $twkRec['description']);
        $this->assertStringNotContainsString('Nasionalisme', $twkRec['description']);

        $tkpRec = collect($recs)->firstWhere('code', 'weak_sub_material_tkp');
        $this->assertStringContainsString('Anti Radikalisme', $tkpRec['description']);
    }

    public function test_many_slow_questions_recommend_key_master_and_many_empty_recommend_time_management(): void
    {
        $service = app(ReportRecommendationService::class);

        $reportData = $this->baseSafeReport();
        $reportData['summary']['empty'] = 7;
        $reportData['timing']['slow_question_count'] = 6;
        $reportData['timing']['per_question'] = [
            ['position' => 12, 'seconds_spent' => 145, 'is_slow' => true],
            ['position' => 35, 'seconds_spent' => 120, 'is_slow' => true],
            ['position' => 41, 'seconds_spent' => 115, 'is_slow' => true],
            ['position' => 50, 'seconds_spent' => 105, 'is_slow' => true],
            ['position' => 62, 'seconds_spent' => 98, 'is_slow' => true],
            ['position' => 70, 'seconds_spent' => 92, 'is_slow' => true],
        ];

        $recs = $service->generate($reportData);
        $codes = array_column($recs, 'code');

        $this->assertContains('many_slow_questions', $codes);
        $this->assertContains('many_empty_questions', $codes);

        $slowRec = collect($recs)->firstWhere('code', 'many_slow_questions');
        $this->assertStringContainsString('KEY MASTER', $slowRec['description']);
        $this->assertSame([12, 35, 41, 50, 62], $slowRec['meta']['positions']);

        $emptyRec = collect($recs)->firstWhere('code', 'many_empty_questions');
        $this->assertStringContainsString('7 soal kosong', $emptyRec['title']);
    }

    public function test_all_safe_metrics_return_try_next_package_recommendation_and_respects_config_thresholds(): void
    {
        $service = app(ReportRecommendationService::class);
        $reportData = $this->baseSafeReport();

        $recs = $service->generate($reportData);
        $this->assertCount(1, $recs);
        $this->assertSame('all_good', $recs[0]['code']);
        $this->assertStringContainsString('paket berikutnya', $recs[0]['title']);

        // Ubah batas di config agar akurasi 75% dianggap rendah
        config()->set('progressio.report.low_accuracy_threshold_percent', 80.0);
        $recsStrict = $service->generate($reportData);
        $this->assertSame('weak_sub_material_twk_tiu', $recsStrict[0]['code']);
    }

    /**
     * @return array<string, mixed>
     */
    private function baseSafeReport(): array
    {
        return [
            'summary' => [
                'score_total' => 430,
                'passed' => true,
                'empty' => 0,
            ],
            'subtests' => [
                'twk' => [
                    'key' => 'twk',
                    'label' => 'TWK',
                    'name' => 'Tes Wawasan Kebangsaan',
                    'score' => 110,
                    'passing' => 65,
                    'delta' => 45,
                    'passed' => true,
                ],
                'tiu' => [
                    'key' => 'tiu',
                    'label' => 'TIU',
                    'name' => 'Tes Intelegensi Umum',
                    'score' => 125,
                    'passing' => 80,
                    'delta' => 45,
                    'passed' => true,
                ],
                'tkp' => [
                    'key' => 'tkp',
                    'label' => 'TKP',
                    'name' => 'Tes Karakteristik Pribadi',
                    'score' => 195,
                    'passing' => 166,
                    'delta' => 29,
                    'passed' => true,
                ],
            ],
            'sub_materials' => [
                'twk' => [
                    [
                        'subtest' => 'twk',
                        'subtest_label' => 'TWK',
                        'name' => 'Nasionalisme',
                        'is_tkp' => false,
                        'total_questions' => 6,
                        'accuracy' => 75.0,
                        'avg_point' => null,
                    ],
                ],
                'tiu' => [
                    [
                        'subtest' => 'tiu',
                        'subtest_label' => 'TIU',
                        'name' => 'Numerik',
                        'is_tkp' => false,
                        'total_questions' => 10,
                        'accuracy' => 80.0,
                        'avg_point' => null,
                    ],
                ],
                'tkp' => [
                    [
                        'subtest' => 'tkp',
                        'subtest_label' => 'TKP',
                        'name' => 'Pelayanan Publik',
                        'is_tkp' => true,
                        'total_questions' => 8,
                        'accuracy' => null,
                        'avg_point' => 4.25,
                    ],
                ],
            ],
            'timing' => [
                'slow_question_count' => 1,
                'per_question' => [
                    ['position' => 1, 'seconds_spent' => 95, 'is_slow' => true],
                ],
            ],
        ];
    }
}
