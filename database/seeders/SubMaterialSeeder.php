<?php

namespace Database\Seeders;

use App\Models\SubMaterial;
use Illuminate\Database\Seeder;

class SubMaterialSeeder extends Seeder
{
    /**
     * @var array<string, list<string>>
     */
    public const DEFAULT_SUB_MATERIALS = [
        SubMaterial::SUBTEST_TWK => [
            'Nasionalisme',
            'Integritas',
            'Bela Negara',
            'Pilar Negara',
            'Bahasa Negara',
        ],
        SubMaterial::SUBTEST_TIU => [
            'Verbal',
            'Numerik',
            'Figural',
        ],
        SubMaterial::SUBTEST_TKP => [
            'Pelayanan Publik',
            'Jejaring Kerja',
            'Sosial Budaya',
            'TIK',
            'Profesionalisme',
            'Anti Radikalisme',
        ],
    ];

    public function run(): void
    {
        foreach (self::DEFAULT_SUB_MATERIALS as $subtest => $names) {
            foreach ($names as $name) {
                SubMaterial::query()->firstOrCreate([
                    'subtest' => $subtest,
                    'name' => $name,
                ]);
            }
        }
    }
}
