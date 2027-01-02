<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tryout_packages', function (Blueprint $table) {
            $table->boolean('is_akbar_only')
                ->default(false)
                ->after('is_open_for_sale')
                ->index();
        });

        Schema::create('tryout_akbars', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->text('description')->nullable();
            $table->string('thumbnail', 255)->nullable();
            $table->foreignId('package_id')
                ->unique()
                ->constrained('tryout_packages')
                ->restrictOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->unsignedInteger('price')->default(0);
            $table->unsignedInteger('discount_amount')->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->index(['status', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tryout_akbars');

        Schema::table('tryout_packages', function (Blueprint $table) {
            $table->dropIndex(['is_akbar_only']);
            $table->dropColumn('is_akbar_only');
        });
    }
};
