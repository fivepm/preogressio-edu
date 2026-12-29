<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempt_media_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('attempts')->cascadeOnDelete();
            $table->string('path');
            $table->timestamp('created_at')->nullable();

            $table->unique(['attempt_id', 'path']);
            $table->index('path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_media_references');
    }
};
