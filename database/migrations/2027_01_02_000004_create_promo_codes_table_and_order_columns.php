<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 120);
            $table->string('target_scope', 30)->default('tryout_package')->index();
            $table->foreignId('target_package_id')
                ->nullable()
                ->constrained('tryout_packages')
                ->nullOnDelete();
            $table->string('discount_type', 20)->default('nominal'); // nominal | percent
            $table->unsignedInteger('discount_value');
            $table->unsignedInteger('max_discount')->nullable();
            $table->unsignedInteger('min_purchase')->default(0);
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('per_user_limit')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('promo_code_id')
                ->nullable()
                ->after('package_id')
                ->constrained('promo_codes')
                ->nullOnDelete();
            $table->string('promo_code', 50)->nullable()->after('promo_code_id');
            $table->unsignedInteger('original_amount')->nullable()->after('ref_client');
            $table->unsignedInteger('promo_discount')->default(0)->after('original_amount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_code_id');
            $table->dropColumn(['promo_code', 'original_amount', 'promo_discount']);
        });

        Schema::dropIfExists('promo_codes');
    }
};
