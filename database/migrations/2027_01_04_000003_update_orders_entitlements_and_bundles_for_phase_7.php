<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('offline_class_id')
                ->nullable()
                ->after('tryout_akbar_id')
                ->constrained('offline_classes')
                ->restrictOnDelete();

            $table->index(['user_id', 'offline_class_id', 'status']);
            $table->index(['offline_class_id', 'status', 'expires_at']);
        });

        Schema::table('entitlements', function (Blueprint $table) {
            $table->foreignId('offline_class_id')
                ->nullable()
                ->after('tryout_akbar_id')
                ->constrained('offline_classes')
                ->nullOnDelete();

            $table->index(['user_id', 'offline_class_id', 'revoked_at']);
        });

        Schema::table('bundles', function (Blueprint $table) {
            $table->string('group_url', 500)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('bundles', function (Blueprint $table) {
            $table->dropColumn('group_url');
        });

        Schema::table('entitlements', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'offline_class_id', 'revoked_at']);
            $table->dropConstrainedForeignId('offline_class_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'offline_class_id', 'status']);
            $table->dropIndex(['offline_class_id', 'status', 'expires_at']);
            $table->dropConstrainedForeignId('offline_class_id');
        });
    }
};
