<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tryout_packages', function (Blueprint $table) {
            $table->text('instructions')->nullable()->after('description');
            $table->string('group_url', 500)->nullable()->after('instructions');
        });
    }

    public function down(): void
    {
        Schema::table('tryout_packages', function (Blueprint $table) {
            $table->dropColumn(['instructions', 'group_url']);
        });
    }
};
