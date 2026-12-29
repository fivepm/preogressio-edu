<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20);
            $table->string('ref', 120)->nullable()->index();
            $table->string('ref_client', 100)->nullable()->index();
            $table->boolean('signature_valid')->default(false);
            $table->json('headers')->nullable();
            $table->longText('payload');
            $table->string('status', 30)->default('received');
            $table->text('note')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_logs');
    }
};
