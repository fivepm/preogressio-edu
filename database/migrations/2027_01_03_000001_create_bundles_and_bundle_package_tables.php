<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bundles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->text('description')->nullable();
            $table->string('thumbnail', 255)->nullable();
            $table->unsignedInteger('price')->default(0);
            $table->unsignedInteger('discount_amount')->default(0);
            $table->unsignedInteger('access_days')->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_open_for_sale')->default(true);
            $table->timestamps();

            $table->index(['status', 'is_open_for_sale']);
        });

        Schema::create('bundle_package', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_id')->constrained('bundles')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('tryout_packages')->restrictOnDelete();
            $table->unsignedSmallInteger('position')->default(1);
            $table->timestamps();

            $table->unique(['bundle_id', 'package_id']);
            $table->index(['bundle_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bundle_package');
        Schema::dropIfExists('bundles');
    }
};
