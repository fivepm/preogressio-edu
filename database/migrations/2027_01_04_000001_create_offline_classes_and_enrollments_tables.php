<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offline_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->string('location', 255);
            $table->string('schedule', 255);
            $table->unsignedInteger('quota');
            $table->unsignedBigInteger('price')->default(0);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('group_url', 500)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index('ends_at');
        });

        Schema::create('offline_class_package', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offline_class_id')
                ->constrained('offline_classes')
                ->cascadeOnDelete();
            $table->foreignId('package_id')
                ->constrained('tryout_packages')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(1);
            $table->timestamps();

            $table->unique(['offline_class_id', 'package_id']);
        });

        Schema::create('class_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offline_class_id')
                ->constrained('offline_classes')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('source', 20)->default('order');
            $table->foreignId('order_id')
                ->nullable()
                ->constrained('orders')
                ->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('revoked_at')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->unique(['offline_class_id', 'user_id']);
            $table->index(['offline_class_id', 'revoked_at']);
            $table->index(['user_id', 'revoked_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_enrollments');
        Schema::dropIfExists('offline_class_package');
        Schema::dropIfExists('offline_classes');
    }
};
