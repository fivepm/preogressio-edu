<?php

namespace Tests\Feature\Master;

use App\Models\AttemptAnswer;
use App\Models\Master;
use App\Models\Operator;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Services\ExamAttemptService;
use App\Services\ExamScoringService;
use App\Services\QuestionMediaService;
use Database\Seeders\SubMaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class MasterRoleAndReviewTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    private string $masterPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SubMaterialSeeder::class);
        $this->masterPath = (string) config('progressio.master.path', 'master');

        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => true], 200),
        ]);
    }

    public function test_admin_can_create_toggle_and_reset_password_for_master_account(): void
    {
        $adminSession = ['admin_authenticated' => true];

        $this->withSession($adminSession)
            ->get(route('admin.masters.index'))
            ->assertOk()
            ->assertSee('Akun Master');

        // Create master
        $this->withSession($adminSession)
            ->post(route('admin.masters.store'), [
                'name' => 'Mentor SKD Utama',
                'username' => 'master_skd',
                'password' => 'Master1234',
                'password_confirmation' => 'Master1234',
            ])
            ->assertRedirect(route('admin.masters.index'))
            ->assertSessionHas('status');

        $master = Master::query()->where('username', 'master_skd')->firstOrFail();
        $this->assertTrue($master->is_active);
        $this->assertTrue(Hash::check('Master1234', $master->password));

        // Reset password
        $this->withSession($adminSession)
            ->patch(route('admin.masters.reset-password', $master), [
                'new_password' => 'MasterBaru99',
                'new_password_confirmation' => 'MasterBaru99',
            ])
            ->assertRedirect(route('admin.masters.index'))
            ->assertSessionHas('status');

        $master->refresh();
        $this->assertTrue(Hash::check('MasterBaru99', $master->password));

        // Toggle inactive
        $this->withSession($adminSession)
            ->patch(route('admin.masters.toggle', $master))
            ->assertRedirect(route('admin.masters.index'))
            ->assertSessionHas('status');

        $this->assertFalse($master->fresh()->is_active);
    }

    public function test_master_can_login_and_view_published_package_review_and_private_media(): void
    {
        Storage::fake(QuestionMediaService::DISK);

        $master = Master::factory()->create([
            'username' => 'mentor_aktif',
            'password' => 'Master1234',
            'is_active' => true,
        ]);

        $publishedPackage = $this->createReadyPublishedPackage();
        $publishedPackage->update(['name' => 'Paket SKD Terbit Master']);

        // Lampirkan gambar soal & inline pada soal #1
        $mediaService = app(QuestionMediaService::class);
        $bodyImagePath = $mediaService->store(UploadedFile::fake()->image('soal-1.png', 100, 100), 'questions');
        $inlinePath = $mediaService->store(UploadedFile::fake()->image('inline-1.png', 100, 100), QuestionMediaService::INLINE_FOLDER);
        $firstQuestion = $publishedPackage->questions()->wherePivot('position', 1)->firstOrFail();
        $firstQuestion->update([
            'image' => $bodyImagePath,
            'explanation' => '<p>Pembahasan dengan gambar <img src="'.QuestionMediaService::inlineUrlForPath($inlinePath).'"></p>',
        ]);

        $draftPackage = TryoutPackage::query()->create([
            'name' => 'Paket Draft Rahasia',
            'slug' => 'paket-draft-rahasia',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);

        // Guest, peserta biasa, dan operator ditolak ke login master
        $this->get("/{$this->masterPath}")->assertRedirect(route('master.login'));

        $peserta = User::factory()->create(['active_session_token' => str_repeat('m', 60)]);
        $this->actingAs($peserta, 'web')
            ->withSession(['device_token' => $peserta->active_session_token])
            ->get("/{$this->masterPath}")
            ->assertRedirect(route('master.login'));

        $operator = Operator::factory()->create();
        $this->actingAs($operator, 'operator')
            ->get("/{$this->masterPath}")
            ->assertRedirect(route('master.login'));

        auth('web')->logout();
        auth('operator')->logout();

        // Login sebagai Master
        $this->post("/{$this->masterPath}/login", [
            'username' => 'mentor_aktif',
            'password' => 'Master1234',
            'cf-turnstile-response' => 'ok-token',
        ])->assertRedirect(route('master.packages.index'));

        // Daftar paket hanya menampilkan paket terbit
        $this->get(route('master.packages.index'))
            ->assertOk()
            ->assertSee('Paket SKD Terbit Master')
            ->assertDontSee('Paket Draft Rahasia');

        // Pembahasan paket terbit bisa diakses dan memuat kunci + pembahasan + KEY MASTER
        $this->get(route('master.packages.review', $publishedPackage))
            ->assertOk()
            ->assertSee('Pembahasan: Paket SKD Terbit Master')
            ->assertSee('KEY MASTER rahasia soal 1.');

        // Paket draft ditolak 404
        $this->get(route('master.packages.review', $draftPackage))
            ->assertNotFound();

        // Master aktif boleh mengakses media soal privat & inline
        $this->get(route('question.media.show', [$firstQuestion, 'body']))->assertOk();
        $this->get(QuestionMediaService::inlineUrlForPath($inlinePath))->assertOk();

        // Master tidak boleh mengakses panel admin atau operator
        $this->get(route('admin.operators.index'))->assertRedirect(route('admin.login'));
        $this->get(route('operator.dashboard'))->assertRedirect(route('operator.login'));

        // Jika admin menonaktifkan akun master, sesi master langsung ditolak pada request berikutnya
        $master->update(['is_active' => false]);
        $this->get(route('master.packages.index'))
            ->assertRedirect(route('master.login'))
            ->assertSessionHas('error');
    }

    public function test_inactive_master_cannot_login(): void
    {
        Master::factory()->inactive()->create([
            'username' => 'mentor_nonaktif',
            'password' => 'Master1234',
        ]);

        $this->post("/{$this->masterPath}/login", [
            'username' => 'mentor_nonaktif',
            'password' => 'Master1234',
            'cf-turnstile-response' => 'ok-token',
        ])->assertSessionHasErrors('username');

        $this->assertGuest('master');
    }

    public function test_master_can_view_participant_results_report_and_all_answers_review(): void
    {
        Storage::fake(QuestionMediaService::DISK);

        $master = Master::factory()->create([
            'username' => 'mentor_report',
            'password' => 'Master1234',
            'is_active' => true,
        ]);

        $package = $this->createReadyPublishedPackage();
        $package->update(['name' => 'Paket Analisis Master']);

        // Lampirkan gambar soal pada soal #1 sebelum snapshot dibuat
        $mediaService = app(QuestionMediaService::class);
        $bodyImagePath = $mediaService->store(UploadedFile::fake()->image('snap-1.png', 100, 100), 'questions');
        $firstQuestion = $package->questions()->wherePivot('position', 1)->firstOrFail();
        $firstQuestion->update(['image' => $bodyImagePath]);

        $participant = $this->createVerifiedParticipant();
        $participant->update([
            'name' => 'Siti Nurhaliza',
            'email' => 'siti.peserta@example.com',
        ]);
        $this->grantActiveEntitlement($participant, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($participant, $package);
        $snapshotQuestions = $attempt->snapshotQuestions();

        // Soal #1 dijawab benar (kunci A), soal #2 dijawab salah (kunci B, dipilih A) + ragu-ragu, sisanya kosong
        AttemptAnswer::query()
            ->where('attempt_id', $attempt->id)
            ->where('question_id', $snapshotQuestions[0]['question_id'])
            ->update([
                'option' => 'A',
                'is_doubt' => false,
                'seconds_spent' => 45,
                'client_seq' => 1,
            ]);
        AttemptAnswer::query()
            ->where('attempt_id', $attempt->id)
            ->where('question_id', $snapshotQuestions[1]['question_id'])
            ->update([
                'option' => 'A',
                'is_doubt' => true,
                'seconds_spent' => 115,
                'client_seq' => 2,
            ]);

        // Saat ujian masih berjalan, Master belum boleh membuka report/review (404)
        $this->actingAs($master, 'master')
            ->get(route('master.results.report', $attempt))
            ->assertNotFound();

        $this->actingAs($master, 'master')
            ->get(route('master.results.review', $attempt))
            ->assertNotFound();

        // Selesaikan ujian
        $attempt = app(ExamScoringService::class)->finalize($attempt);

        // Peserta biasa tidak boleh mengakses halaman hasil peserta Master
        auth('master')->logout();
        $this->actingAsParticipant($participant)
            ->get(route('master.results.index'))
            ->assertRedirect(route('master.login'));
        auth('web')->logout();

        // Master melihat daftar hasil peserta & filter pencarian
        $this->actingAs($master, 'master')
            ->get(route('master.results.index', ['q' => 'Siti', 'package_id' => $package->id]))
            ->assertOk()
            ->assertSee('Hasil Peserta Try Out')
            ->assertSee('Siti Nurhaliza')
            ->assertSee('siti.peserta@example.com')
            ->assertSee('Paket Analisis Master')
            ->assertSee('Report Detail')
            ->assertSee('Jawaban');

        // Master membuka Report Detail peserta (identik dengan report user + info peserta & link ke review Master)
        $this->actingAs($master, 'master')
            ->get(route('master.results.report', $attempt))
            ->assertOk()
            ->assertSee('Siti Nurhaliza')
            ->assertSee('Paket Analisis Master')
            ->assertSee('Lihat Semua Jawaban &amp; Pembahasan', false)
            ->assertSee(route('master.results.review', $attempt), false);

        // Master membuka halaman Jawaban & Pembahasan peserta (memuat jawaban benar, salah, ragu-ragu, kosong)
        $reviewResponse = $this->actingAs($master, 'master')
            ->get(route('master.results.review', $attempt))
            ->assertOk()
            ->assertSee('Jawaban &amp; Pembahasan: Paket Analisis Master', false)
            ->assertSee('Siti Nurhaliza')
            ->assertSee('KEY MASTER rahasia soal 1.')
            ->assertSee('Lihat Report Detail');

        // Pastikan payload JSON memuat status benar, salah, ragu-ragu, kosong, dan route media Master
        $reviewHtml = $reviewResponse->getContent();
        $this->assertStringContainsString('"selected_option":"A"', $reviewHtml);
        $this->assertStringContainsString('"is_correct":true', $reviewHtml);
        $this->assertStringContainsString('"is_wrong":true', $reviewHtml);
        $this->assertStringContainsString('"is_doubt":true', $reviewHtml);
        $this->assertStringContainsString('"is_empty":true', $reviewHtml);
        $this->assertStringContainsString(
            str_replace('/', '\\/', route('master.results.media', [$attempt, 1, 'body'])),
            $reviewHtml
        );

        // Master dapat mengakses gambar snapshot dari attempt selesai
        $this->actingAs($master, 'master')
            ->get(route('master.results.media', [$attempt, 1, 'body']))
            ->assertOk();
    }
}
