<?php

namespace Tests\Feature\Admin;

use App\Models\TryoutPackage;
use Database\Seeders\SubMaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class PackageExportPdfAndCloseSaleTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SubMaterialSeeder::class);
    }

    public function test_admin_can_close_package_for_new_buyers_while_existing_buyers_retain_full_access(): void
    {
        $adminSession = ['admin_authenticated' => true];
        $package = $this->createReadyPublishedPackage();

        $buyer = $this->createVerifiedParticipant();
        $newUser = $this->createVerifiedParticipant();
        $this->grantActiveEntitlement($buyer, $package);

        // Sebelum ditutup: pengguna baru melihat paket di katalog & dashboard
        $this->actingAsParticipant($newUser)
            ->get(route('packages.index'))
            ->assertOk()
            ->assertSee($package->name);

        $this->actingAsParticipant($newUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($package->name);

        // Admin menutup pembelian paket
        $this->withSession($adminSession)
            ->patch(route('admin.packages.toggle-sale', $package))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('status');

        $package->refresh();
        $this->assertTrue($package->isPublished());
        $this->assertTrue($package->isClosedForSale());
        $this->assertFalse($package->isOpenForSale());

        // Pengguna baru tidak melihat di katalog/dashboard dan tidak bisa akses/checkout
        $this->actingAsParticipant($newUser)
            ->get(route('packages.index'))
            ->assertOk()
            ->assertDontSee($package->name);

        $this->actingAsParticipant($newUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee($package->name);

        $this->actingAsParticipant($newUser)
            ->get(route('packages.show', $package))
            ->assertNotFound();

        $this->actingAsParticipant($newUser)
            ->post(route('packages.checkout', $package), ['method' => 'qris'])
            ->assertNotFound();

        // Pembeli lama tetap melihat di Paket Try Out Saya, bisa buka detail, dan bisa mulai ujian
        $this->actingAsParticipant($buyer)
            ->get(route('packages.mine'))
            ->assertOk()
            ->assertSee($package->name);

        $this->actingAsParticipant($buyer)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee($package->name);

        $this->actingAsParticipant($buyer)
            ->post(route('exam.start', $package))
            ->assertRedirect();

        // Admin membuka kembali pembelian paket
        $this->withSession($adminSession)
            ->patch(route('admin.packages.toggle-sale', $package))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('status');

        $package->refresh();
        $this->assertTrue($package->isOpenForSale());

        $this->actingAsParticipant($newUser)
            ->get(route('packages.index'))
            ->assertOk()
            ->assertSee($package->name);

        // Mengembalikan paket ke draft otomatis menutup is_open_for_sale di database
        $this->withSession($adminSession)
            ->post(route('admin.packages.unpublish', $package))
            ->assertRedirect();

        $package->refresh();
        $this->assertSame(TryoutPackage::STATUS_DRAFT, $package->status);
        $this->assertFalse((bool) $package->is_open_for_sale);

        // Menerbitkan kembali paket dari draft otomatis membuka is_open_for_sale = true
        $this->withSession($adminSession)
            ->post(route('admin.packages.publish', $package))
            ->assertRedirect();

        $package->refresh();
        $this->assertSame(TryoutPackage::STATUS_PUBLISHED, $package->status);
        $this->assertTrue((bool) $package->is_open_for_sale);
    }

    public function test_admin_pdf_export_page_lists_only_published_packages_and_supports_both_modes(): void
    {
        $adminSession = ['admin_authenticated' => true];

        $publishedPackage = $this->createReadyPublishedPackage();
        $publishedPackage->update(['name' => 'Paket Terbit Siap Export']);

        // Kosongkan KEY MASTER pada soal #1 untuk memastikan card KEY MASTER hanya tampil bila terisi
        $firstQuestion = $publishedPackage->questions()->wherePivot('position', 1)->firstOrFail();
        $firstQuestion->update(['key_master' => null]);

        $draftPackage = TryoutPackage::query()->create([
            'name' => 'Paket Draft Belum Terbit',
            'slug' => 'paket-draft-belum-terbit',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);

        // Guest ditolak (redirect ke login admin)
        $this->get(route('admin.package-exports.index'))
            ->assertRedirect(route('admin.login'));

        // Halaman Export PDF hanya menampilkan paket terbit dengan tombol cetak tunggal & modal pengaturan
        $this->withSession($adminSession)
            ->get(route('admin.package-exports.index'))
            ->assertOk()
            ->assertSee('Export PDF Paket Soal')
            ->assertSee('Paket Terbit Siap Export')
            ->assertSee('Cetak / Export PDF')
            ->assertSee('modal-export-pdf', false)
            ->assertDontSee('Paket Draft Belum Terbit');

        // Paket draft ditolak 404 jika dibuka langsung
        $this->withSession($adminSession)
            ->get(route('admin.package-exports.show', $draftPackage))
            ->assertNotFound();

        // Mode Tanpa Pembahasan + filter materi TWK saja: hanya tampilkan soal TWK, tanpa TIU/TKP/pembahasan
        $this->withSession($adminSession)
            ->get(route('admin.package-exports.show', [
                'package' => $publishedPackage,
                'mode' => 'questions',
                'subtests' => ['twk'],
            ]))
            ->assertOk()
            ->assertSee('Naskah Soal (Tanpa Pembahasan)')
            ->assertSee('Materi: TWK · 30 Soal')
            ->assertSee('Soal twk nomor 1')
            ->assertDontSee('Soal tiu nomor 31')
            ->assertDontSee('Soal tkp nomor 66')
            ->assertDontSee('Pembahasan rahasia soal 1 (twk).')
            ->assertDontSee('KEY MASTER rahasia soal 2.');

        // Mode Dengan Pembahasan + filter materi TIU & TKP: tampilkan TIU & TKP beserta pembahasan & KEY MASTER
        $this->withSession($adminSession)
            ->get(route('admin.package-exports.show', [
                'package' => $publishedPackage,
                'mode' => 'with_explanation',
                'subtests' => ['tiu', 'tkp'],
            ]))
            ->assertOk()
            ->assertSee('Naskah Soal dan Pembahasan')
            ->assertSee('Materi: TIU, TKP · 80 Soal')
            ->assertDontSee('Soal twk nomor 1')
            ->assertSee('Soal tiu nomor 31')
            ->assertSee('Soal tkp nomor 66')
            ->assertSee('Pembahasan rahasia soal 31 (tiu).')
            ->assertSee('KEY MASTER rahasia soal 31.');
    }
}
