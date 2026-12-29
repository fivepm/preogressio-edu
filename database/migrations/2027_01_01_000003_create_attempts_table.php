<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('tryout_packages')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('status', 20)->default('in_progress');
            $table->string('active_lock_key', 80)->nullable()->unique();
            $table->timestamp('started_at');
            $table->timestamp('deadline_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedBigInteger('active_question_id')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->unsignedSmallInteger('score_twk')->nullable();
            $table->unsignedSmallInteger('score_tiu')->nullable();
            $table->unsignedSmallInteger('score_tkp')->nullable();
            $table->unsignedSmallInteger('score_total')->nullable();
            $table->boolean('passed')->nullable();
            $table->longText('snapshot');
            $table->timestamps();

            $table->unique(['user_id', 'package_id', 'number']);
            $table->index(['user_id', 'package_id', 'status']);
            $table->index(['status', 'deadline_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempts');
    }
};
