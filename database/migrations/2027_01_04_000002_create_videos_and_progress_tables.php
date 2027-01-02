<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('subtest', 10);
            $table->foreignId('sub_material_id')
                ->nullable()
                ->constrained('sub_materials')
                ->nullOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('bunny_video_id', 100)->unique();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('encoding_status', 20)->default('uploading');
            $table->unsignedTinyInteger('encode_progress')->default(0);
            $table->unsignedTinyInteger('bunny_status_code')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->index(['status', 'encoding_status']);
            $table->index(['subtest', 'sub_material_id', 'sort_order']);
        });

        Schema::create('video_package', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')
                ->constrained('videos')
                ->cascadeOnDelete();
            $table->foreignId('package_id')
                ->constrained('tryout_packages')
                ->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['video_id', 'package_id']);
        });

        Schema::create('video_bundle', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')
                ->constrained('videos')
                ->cascadeOnDelete();
            $table->foreignId('bundle_id')
                ->constrained('bundles')
                ->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['video_id', 'bundle_id']);
        });

        Schema::create('video_offline_class', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')
                ->constrained('videos')
                ->cascadeOnDelete();
            $table->foreignId('offline_class_id')
                ->constrained('offline_classes')
                ->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['video_id', 'offline_class_id']);
        });

        Schema::create('video_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('video_id')
                ->constrained('videos')
                ->cascadeOnDelete();
            $table->unsignedInteger('last_position_seconds')->default(0);
            $table->unsignedInteger('max_position_seconds')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('last_watched_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'video_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_progress');
        Schema::dropIfExists('video_offline_class');
        Schema::dropIfExists('video_bundle');
        Schema::dropIfExists('video_package');
        Schema::dropIfExists('videos');
    }
};
