<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('attempts')->cascadeOnDelete();
            $table->unsignedBigInteger('question_id');
            $table->unsignedSmallInteger('position');
            $table->string('option', 1)->nullable();
            $table->boolean('is_doubt')->default(false);
            $table->unsignedInteger('seconds_spent')->default(0);
            $table->unsignedBigInteger('client_seq')->default(0);
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id']);
            $table->unique(['attempt_id', 'position']);
            $table->index('question_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_answers');
    }
};
