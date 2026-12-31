<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tryout_packages', function (Blueprint $table): void {
            $table->boolean('is_open_for_sale')->default(true)->after('status');
            $table->index(['status', 'is_open_for_sale']);
        });

        DB::table('tryout_packages')
            ->where('status', '!=', 'published')
            ->update(['is_open_for_sale' => false]);
    }

    public function down(): void
    {
        Schema::table('tryout_packages', function (Blueprint $table): void {
            $table->dropIndex(['status', 'is_open_for_sale']);
            $table->dropColumn('is_open_for_sale');
        });
    }
};
