<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LocalSampleQuestionsSeeder extends Seeder
{
    public const SAMPLE_PACKAGE_SLUG = 'try-out-skd-contoh-lokal';

    public function run(): void
    {
        if (! app()->isLocal()) {
            $this->command?->warn('LocalSampleQuestionsSeeder hanya boleh dijalankan pada environment local.');

            return;
        }

        $this->call(SubMaterialSeeder::class);

        DB::transaction(function (): void {
            $package = TryoutPackage::query()->firstOrCreate(
                ['slug' => self::SAMPLE_PACKAGE_SLUG],
                [
                    'name' => 'Try Out SKD Contoh Lokal (110 Soal)',
                    'description' => 'Paket contoh lokal berisi 30 TWK, 35 TIU, dan 45 TKP untuk pengujian Fase 3 dan Fase 4.',
                    'type' => TryoutPackage::TYPE_CPNS,
                    'passing_twk' => 65,
                    'passing_tiu' => 80,
                    'passing_tkp' => 166,
                    'price' => 0,
                    'access_days' => 30,
                    'status' => TryoutPackage::STATUS_DRAFT,
                ]
            );

            if ($package->questions()->count() === 110) {
                if (! $package->isPublished()) {
                    $package->update(['status' => TryoutPackage::STATUS_PUBLISHED]);
                }

                return;
            }

            $package->questions()->detach();

            $position = 1;
            foreach ([
                SubMaterial::SUBTEST_TWK => 30,
                SubMaterial::SUBTEST_TIU => 35,
                SubMaterial::SUBTEST_TKP => 45,
            ] as $subtest => $count) {
                $subMaterials = SubMaterial::query()
                    ->where('subtest', $subtest)
                    ->orderBy('id')
                    ->get();

                for ($i = 1; $i <= $count; $i++) {
                    $subMaterial = $subMaterials[($i - 1) % $subMaterials->count()];
                    $question = $this->createSampleQuestion($subMaterial, $subtest, $i);
                    $package->questions()->attach($question->id, ['position' => $position]);
                    $position++;
                }
            }

            $package->update(['status' => TryoutPackage::STATUS_PUBLISHED]);
        });
    }

    private function createSampleQuestion(SubMaterial $subMaterial, string $subtest, int $number): Question
    {
        $isTkp = $subtest === SubMaterial::SUBTEST_TKP;
        $label = strtoupper($subtest);

        $formulaHint = $subtest === SubMaterial::SUBTEST_TIU && $subMaterial->name === 'Numerik'
            ? " Hitung nilai \$\\frac{{$number} \\times 4}{2} + {$number}\$."
            : '';

        $question = Question::query()->create([
            'sub_material_id' => $subMaterial->id,
            'body' => "<p>[Contoh Lokal {$label} #{$number} - {$subMaterial->name}] Soal latihan SKD untuk pengujian sistem.{$formulaHint}</p>",
            'explanation' => "<p>Pembahasan contoh lokal untuk soal {$label} #{$number} pada sub materi <strong>{$subMaterial->name}</strong>.</p>",
            'key_master' => "<p>KEY MASTER {$label} #{$number}: fokus pada kata kunci utama sub materi {$subMaterial->name}.</p>",
            'status' => Question::STATUS_READY,
        ]);

        $correctIndex = ($number - 1) % 5;
        $tkpRotation = [5, 4, 3, 2, 1];

        foreach (QuestionOption::LABELS as $idx => $optLabel) {
            $point = $isTkp ? $tkpRotation[($idx + $number) % 5] : null;
            QuestionOption::query()->create([
                'question_id' => $question->id,
                'label' => $optLabel,
                'body' => "<p>Pilihan {$optLabel} untuk soal contoh {$label} #{$number}.</p>",
                'is_correct' => ! $isTkp && $idx === $correctIndex,
                'tkp_point' => $point,
            ]);
        }

        return $question;
    }
}
