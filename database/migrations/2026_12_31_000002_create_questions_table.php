<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_material_id')->constrained('sub_materials')->restrictOnDelete();
            $table->longText('body')->nullable();
            $table->string('image')->nullable();
            $table->longText('explanation')->nullable();
            $table->longText('key_master')->nullable();
            $table->string('explanation_image')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('operators')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('operators')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'sub_material_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
