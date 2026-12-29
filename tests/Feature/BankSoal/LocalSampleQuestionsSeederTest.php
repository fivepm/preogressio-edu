<?php

namespace Tests\Feature\BankSoal;

use App\Models\Question;
use App\Models\TryoutPackage;
use App\Services\PackageCompositionService;
use Database\Seeders\LocalSampleQuestionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalSampleQuestionsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_does_not_run_outside_local_environment(): void
    {
        // PHPUnit berjalan pada APP_ENV=testing (bukan local)
        $this->assertFalse(app()->isLocal());

        $this->seed(LocalSampleQuestionsSeeder::class);

        $this->assertSame(0, Question::query()->count());
        $this->assertDatabaseMissing('tryout_packages', [
            'slug' => LocalSampleQuestionsSeeder::SAMPLE_PACKAGE_SLUG,
        ]);
    }

    public function test_seeder_creates_110_ready_questions_and_published_package_in_local_environment(): void
    {
        $originalEnv = app()->environment();
        app()->detectEnvironment(fn () => 'local');

        try {
            $this->seed(LocalSampleQuestionsSeeder::class);
            // Aman dijalankan berulang (idempoten)
            $this->seed(LocalSampleQuestionsSeeder::class);

            $this->assertSame(110, Question::query()->where('status', Question::STATUS_READY)->count());

            $package = TryoutPackage::query()
                ->where('slug', LocalSampleQuestionsSeeder::SAMPLE_PACKAGE_SLUG)
                ->firstOrFail();

            $this->assertTrue($package->isPublished());

            $summary = app(PackageCompositionService::class)->summary($package);
            $this->assertTrue($summary['can_publish']);
            $this->assertSame(['twk' => 30, 'tiu' => 35, 'tkp' => 45, 'total' => 110], $summary['counts']);
        } finally {
            app()->detectEnvironment(fn () => $originalEnv);
        }
    }
}
