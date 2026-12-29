<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_materials', function (Blueprint $table) {
            $table->id();
            $table->string('subtest', 10);
            $table->string('name', 100);
            $table->timestamps();

            $table->unique(['subtest', 'name']);
            $table->index('subtest');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_materials');
    }
};
