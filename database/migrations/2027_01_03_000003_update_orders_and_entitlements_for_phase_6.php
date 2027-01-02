<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('item_type', 20)->default('package')->after('user_id');
            $table->foreignId('package_id')->nullable()->change();
            $table->foreignId('bundle_id')
                ->nullable()
                ->after('package_id')
                ->constrained('bundles')
                ->restrictOnDelete();
            $table->foreignId('tryout_akbar_id')
                ->nullable()
                ->after('bundle_id')
                ->constrained('tryout_akbars')
                ->restrictOnDelete();

            $table->index(['user_id', 'bundle_id', 'status']);
            $table->index(['user_id', 'tryout_akbar_id', 'status']);
            $table->index(['item_type', 'status']);
        });

        Schema::table('entitlements', function (Blueprint $table) {
            $table->foreignId('bundle_id')
                ->nullable()
                ->after('order_id')
                ->constrained('bundles')
                ->nullOnDelete();
            $table->foreignId('tryout_akbar_id')
                ->nullable()
                ->after('bundle_id')
                ->constrained('tryout_akbars')
                ->nullOnDelete();

            // Buat unique gabungan (order_id, package_id) terlebih dahulu agar FK order_id di MySQL tetap punya index.
            $table->unique(['order_id', 'package_id'], 'entitlements_order_package_unique');
            $table->dropUnique('entitlements_order_id_unique');

            $table->index(['tryout_akbar_id', 'revoked_at']);
            $table->index(['user_id', 'bundle_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::table('entitlements', function (Blueprint $table) {
            $table->dropIndex(['tryout_akbar_id', 'revoked_at']);
            $table->dropIndex(['user_id', 'bundle_id', 'revoked_at']);
            $table->unique('order_id', 'entitlements_order_id_unique');
            $table->dropUnique('entitlements_order_package_unique');
            $table->dropConstrainedForeignId('tryout_akbar_id');
            $table->dropConstrainedForeignId('bundle_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'bundle_id', 'status']);
            $table->dropIndex(['user_id', 'tryout_akbar_id', 'status']);
            $table->dropIndex(['item_type', 'status']);
            $table->dropConstrainedForeignId('tryout_akbar_id');
            $table->dropConstrainedForeignId('bundle_id');
            $table->dropColumn('item_type');
        });
    }
};
