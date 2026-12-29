<?php

namespace Tests\Feature\Exam\Concerns;

use App\Models\Entitlement;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Models\User;
use Database\Seeders\SubMaterialSeeder;

trait CreatesFullPackage
{
    protected function createReadyPublishedPackage(array $overrides = []): TryoutPackage
    {
        if (SubMaterial::query()->count() === 0) {
            $this->seed(SubMaterialSeeder::class);
        }

        $package = TryoutPackage::query()->create(array_merge([
            'name' => 'Paket Try Out SKD 1',
            'slug' => 'paket-try-out-skd-'.uniqid(),
            'description' => 'Deskripsi paket try out SKD lengkap.',
            'instructions' => 'Baca soal dengan teliti. Pastikan koneksi stabil selama ujian.',
            'group_url' => 'https://chat.whatsapp.com/contoh-grup',
            'type' => TryoutPackage::TYPE_CPNS,
            'passing_twk' => 65,
            'passing_tiu' => 80,
            'passing_tkp' => 166,
            'price' => 50000,
            'access_days' => 30,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ], $overrides));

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
                $isTkp = $subtest === SubMaterial::SUBTEST_TKP;

                $question = Question::query()->create([
                    'sub_material_id' => $subMaterial->id,
                    'body' => "<p>Soal {$subtest} nomor {$position} dengan rumus \$x^2 + {$position}\$.</p>",
                    'explanation' => "<p>Pembahasan rahasia soal {$position} ({$subtest}).</p>",
                    'key_master' => "<p>KEY MASTER rahasia soal {$position}.</p>",
                    'status' => Question::STATUS_READY,
                ]);

                $correctIndex = ($position - 1) % 5;
                $tkpPoints = [5, 4, 3, 2, 1];

                foreach (QuestionOption::LABELS as $idx => $label) {
                    QuestionOption::query()->create([
                        'question_id' => $question->id,
                        'label' => $label,
                        'body' => "<p>Opsi {$label} soal {$position}</p>",
                        'is_correct' => ! $isTkp && $idx === $correctIndex,
                        'tkp_point' => $isTkp ? $tkpPoints[($idx + $position) % 5] : null,
                    ]);
                }

                $package->questions()->attach($question->id, ['position' => $position]);
                $position++;
            }
        }

        return $package;
    }

    protected function createVerifiedParticipant(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'Peserta Uji',
            'email' => 'peserta-'.uniqid().'@example.test',
            'phone' => '62812'.random_int(10000000, 99999999),
            'gender' => 'L',
            'birth_date' => '2003-05-10',
            'password' => 'Password123',
            'email_verified_at' => now(),
            'active_session_token' => 'token-'.uniqid(),
        ], $overrides));
    }

    protected function actingAsParticipant(User $user): static
    {
        return $this
            ->actingAs($user)
            ->withSession(['device_token' => $user->active_session_token]);
    }

    protected function grantActiveEntitlement(User $user, TryoutPackage $package, array $overrides = []): Entitlement
    {
        return Entitlement::query()->create(array_merge([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'source' => Entitlement::SOURCE_ADMIN,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(30),
        ], $overrides));
    }
}
