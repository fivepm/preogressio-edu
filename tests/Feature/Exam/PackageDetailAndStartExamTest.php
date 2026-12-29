<?php

namespace Tests\Feature\Exam;

use App\Models\Attempt;
use App\Services\ExamAttemptService;
use App\Services\ExamScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class PackageDetailAndStartExamTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    public function test_package_detail_shows_instructions_group_link_and_start_button_for_entitled_user(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage([
            'instructions' => 'Kerjakan dengan tenang tanpa membuka tab lain.',
            'group_url' => 'https://t.me/grup_skd_progressio',
        ]);
        $this->grantActiveEntitlement($user, $package);

        $response = $this->actingAsParticipant($user)
            ->get(route('packages.show', $package));

        $response->assertOk();
        $response->assertSee($package->name);
        $response->assertSee('100 Menit');
        $response->assertSee('Kerjakan dengan tenang tanpa membuka tab lain.');
        $response->assertSee('Join Grup');
        $response->assertSee('https://t.me/grup_skd_progressio');
        $response->assertSee('Mulai Ujian');
        $response->assertSee('Harap dibaca terlebih dahulu');
        $response->assertSee('Mulai Sekarang');
        $response->assertSee('Kerjakan Tryout Untuk Mengetahui Kemampuanmu');
    }

    public function test_group_link_is_hidden_when_user_has_no_entitlement_or_group_url_empty(): void
    {
        $user = $this->createVerifiedParticipant();
        $packageWithGroup = $this->createReadyPublishedPackage([
            'group_url' => 'https://chat.whatsapp.com/rahasia',
        ]);

        // Belum punya akses: Join Grup dan Mulai Ujian tidak boleh tampil.
        $this->actingAsParticipant($user)
            ->get(route('packages.show', $packageWithGroup))
            ->assertOk()
            ->assertDontSee('Join Grup')
            ->assertDontSee('https://chat.whatsapp.com/rahasia')
            ->assertDontSee('Mulai Ujian');

        // Punya akses tapi group_url kosong: Join Grup tidak tampil.
        $packageWithoutGroup = $this->createReadyPublishedPackage([
            'group_url' => null,
        ]);
        $this->grantActiveEntitlement($user, $packageWithoutGroup);

        $this->actingAsParticipant($user)
            ->get(route('packages.show', $packageWithoutGroup))
            ->assertOk()
            ->assertSee('Mulai Ujian')
            ->assertDontSee('Join Grup');
    }

    public function test_user_without_active_entitlement_cannot_start_exam(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();

        $this->actingAsParticipant($user)
            ->post(route('exam.start', $package))
            ->assertForbidden();

        $this->assertSame(0, Attempt::query()->count());
    }

    public function test_double_start_or_two_tabs_reuses_single_active_attempt(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $this->grantActiveEntitlement($user, $package);

        $firstResponse = $this->actingAsParticipant($user)
            ->post(route('exam.start', $package));

        $attempt = Attempt::query()->firstOrFail();
        $firstResponse->assertRedirect(route('exam.show', $attempt));

        // Klik ganda / tab kedua mengirim POST mulai lagi -> tidak membuat attempt kedua.
        $secondResponse = $this->actingAsParticipant($user)
            ->post(route('exam.start', $package));

        $secondResponse->assertRedirect(route('exam.show', $attempt));
        $this->assertSame(1, Attempt::query()->count());
        $this->assertSame(110, $attempt->answers()->count());

        // Halaman detail sekarang menampilkan Lanjutkan Ujian.
        $this->actingAsParticipant($user)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee('Lanjutkan Ujian');
    }

    public function test_in_progress_attempt_can_still_be_continued_even_if_entitlement_expires_midway(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $entitlement = $this->grantActiveEntitlement($user, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);

        // Masa akses habis di tengah jalan.
        $entitlement->update(['ends_at' => now()->subMinute()]);

        $this->actingAsParticipant($user)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee('Lanjutkan Ujian');

        $this->actingAsParticipant($user)
            ->get(route('exam.show', $attempt))
            ->assertOk();

        // Mulai ulang / POST start juga tetap melanjutkan attempt yang aktif.
        $this->actingAsParticipant($user)
            ->post(route('exam.start', $package))
            ->assertRedirect(route('exam.show', $attempt));
    }

    public function test_package_detail_shows_latest_score_card_and_repeat_button_after_finish(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $this->grantActiveEntitlement($user, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);
        app(ExamScoringService::class)->finalize($attempt);

        $this->actingAsParticipant($user)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee('Ulangi Ujian')
            ->assertSee('Perolehan Nilai Pertama')
            ->assertSee('Nilai Terbaru')
            ->assertSee('Pengerjaan #1')
            ->assertSee('PASSING GRADE')
            ->assertSee('NILAI AKHIR')
            ->assertSee('Tes Wawasan Kebangsaan')
            ->assertSee('Tes Intelegensi Umum')
            ->assertSee('Tes Karakteristik Pribadi')
            ->assertSee('Detail Perolehan')
            ->assertSee('Pembahasan');

        // Selesaikan pengerjaan kedua -> kartu & tabel Perolehan Nilai Pertama dan Terbaru keduanya tampil.
        $second = app(ExamAttemptService::class)->startOrResume($user, $package);
        app(ExamScoringService::class)->finalize($second);

        $this->actingAsParticipant($user)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee('Perolehan Nilai Pertama')
            ->assertSee('Perolehan Nilai Terbaru')
            ->assertSee('Pengerjaan #1')
            ->assertSee('Pengerjaan #2');
    }

    public function test_other_user_cannot_access_someone_elses_attempt(): void
    {
        $owner = $this->createVerifiedParticipant();
        $intruder = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $this->grantActiveEntitlement($owner, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($owner, $package);

        $this->actingAsParticipant($intruder)
            ->get(route('exam.show', $attempt))
            ->assertForbidden();

        $this->actingAsParticipant($intruder)
            ->get(route('exam.result', $attempt))
            ->assertForbidden();

        $this->actingAsParticipant($intruder)
            ->get(route('exam.review', $attempt))
            ->assertForbidden();
    }

    public function test_package_detail_sets_active_header_nav_and_back_link_based_on_ownership(): void
    {
        $package = $this->createReadyPublishedPackage();
        $user = $this->createVerifiedParticipant();

        // Belum dibeli: header aktif Katalog Paket & tombol Kembali ke katalog paket
        $unownedHtml = $this->actingAsParticipant($user)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<a\s+href="'.preg_quote(route('packages.index'), '/').'"\s+aria-current="page"/s',
            $unownedHtml
        );
        $this->assertMatchesRegularExpression(
            '/<a\s+href="'.preg_quote(route('packages.index'), '/').'"[^>]*>\s*<svg.*?<\/svg>\s*Kembali\s*<\/a>/s',
            $unownedHtml
        );

        // Sudah dibeli / memiliki akses: header aktif Paket Try Out Saya & tombol Kembali ke paket saya
        $this->grantActiveEntitlement($user, $package);

        $ownedHtml = $this->actingAsParticipant($user)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<a\s+href="'.preg_quote(route('packages.mine'), '/').'"\s+aria-current="page"/s',
            $ownedHtml
        );
        $this->assertMatchesRegularExpression(
            '/<a\s+href="'.preg_quote(route('packages.mine'), '/').'"[^>]*>\s*<svg.*?<\/svg>\s*Kembali\s*<\/a>/s',
            $ownedHtml
        );
    }
}
