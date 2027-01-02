<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\ClassEnrollment;
use App\Models\OfflineClass;
use App\Models\Order;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Phase7DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase_7_tables_and_columns_exist(): void
    {
        foreach ([
            'videos',
            'video_package',
            'video_bundle',
            'video_offline_class',
            'video_progress',
            'offline_classes',
            'offline_class_package',
            'class_enrollments',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} harus ada.");
        }

        $this->assertTrue(Schema::hasColumns('orders', ['offline_class_id']));
        $this->assertTrue(Schema::hasColumns('entitlements', ['offline_class_id']));
        $this->assertTrue(Schema::hasColumns('bundles', ['group_url']));
    }

    public function test_video_offline_class_order_and_progress_relations_work(): void
    {
        $user = User::factory()->create();
        $subMaterial = SubMaterial::query()->create([
            'subtest' => SubMaterial::SUBTEST_TWK,
            'name' => 'Nasionalisme',
        ]);

        $package = TryoutPackage::query()->create([
            'name' => 'Paket TWK Dasar',
            'slug' => 'paket-twk-dasar',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        $bundle = Bundle::query()->create([
            'name' => 'Bundling Hemat',
            'slug' => 'bundling-hemat',
            'group_url' => 'https://chat.whatsapp.com/contoh-bundling',
            'price' => 90000,
            'status' => Bundle::STATUS_PUBLISHED,
        ]);

        $offlineClass = OfflineClass::query()->create([
            'name' => 'Kelas Intensif SKD Batch 1',
            'slug' => 'kelas-intensif-skd-batch-1',
            'location' => 'Jl. Merdeka No. 10, Yogyakarta',
            'schedule' => 'Senin-Jumat, 16.00-18.00 WIB',
            'quota' => 25,
            'price' => 1500000,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(32),
            'group_url' => 'https://t.me/progressio_kelas_1',
            'status' => OfflineClass::STATUS_PUBLISHED,
        ]);
        $offlineClass->packages()->attach($package->id, ['position' => 1]);

        $video = Video::query()->create([
            'subtest' => SubMaterial::SUBTEST_TWK,
            'sub_material_id' => $subMaterial->id,
            'title' => 'Pengantar Nasionalisme',
            'description' => 'Ringkasan materi TWK',
            'bunny_video_id' => '11111111-2222-3333-4444-555555555555',
            'duration_seconds' => 620,
            'sort_order' => 1,
            'encoding_status' => Video::ENCODING_READY,
            'encode_progress' => 100,
            'status' => Video::STATUS_PUBLISHED,
        ]);

        $video->packages()->attach($package->id, ['sort_order' => 1]);
        $video->bundles()->attach($bundle->id, ['sort_order' => 1]);
        $video->offlineClasses()->attach($offlineClass->id, ['sort_order' => 1]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'item_type' => Order::ITEM_TYPE_CLASS,
            'offline_class_id' => $offlineClass->id,
            'ref_client' => 'CLS-TEST-001',
            'original_amount' => 1500000,
            'promo_discount' => 0,
            'amount' => 1500000,
            'admin_fee' => 0,
            'grand_total' => 1500000,
            'status' => Order::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $enrollment = ClassEnrollment::query()->create([
            'offline_class_id' => $offlineClass->id,
            'user_id' => $user->id,
            'source' => ClassEnrollment::SOURCE_ORDER,
            'order_id' => $order->id,
            'starts_at' => now(),
            'ends_at' => $offlineClass->ends_at,
        ]);

        $progress = VideoProgress::query()->create([
            'user_id' => $user->id,
            'video_id' => $video->id,
            'last_position_seconds' => 120,
            'max_position_seconds' => 310,
            'duration_seconds' => 620,
            'last_watched_at' => now(),
        ]);

        $this->assertTrue($order->isClassOrder());
        $this->assertSame('Kelas Intensif SKD Batch 1', $order->itemName());
        $this->assertTrue($user->hasActiveClassEnrollment($offlineClass));
        $this->assertSame(1, $offlineClass->packages()->count());
        $this->assertSame(1, $offlineClass->videos()->count());
        $this->assertSame(1, $bundle->videos()->count());
        $this->assertSame(1, $package->videos()->count());
        $this->assertSame(50, $progress->progressPercent());
        $this->assertTrue($enrollment->isActive());
    }
}
