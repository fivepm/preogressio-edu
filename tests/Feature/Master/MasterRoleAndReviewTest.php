<?php

namespace Tests\Feature\Master;

use App\Models\Master;
use App\Models\Operator;
use App\Models\TryoutPackage;
use App\Models\User;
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
}
