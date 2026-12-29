<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('package_question', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('tryout_packages')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->unique(['package_id', 'question_id']);
            $table->unique(['package_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_question');
    }
};
