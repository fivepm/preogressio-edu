<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tryout_packages', function (Blueprint $table) {
            $table->unsignedSmallInteger('passing_twk')->default(65)->after('type');
            $table->unsignedSmallInteger('passing_tiu')->default(80)->after('passing_twk');
            $table->unsignedSmallInteger('passing_tkp')->default(166)->after('passing_tiu');
        });

        DB::table('tryout_packages')
            ->where('type', 'kedinasan')
            ->update([
                'passing_twk' => 65,
                'passing_tiu' => 80,
                'passing_tkp' => 156,
            ]);
    }

    public function down(): void
    {
        Schema::table('tryout_packages', function (Blueprint $table) {
            $table->dropColumn(['passing_twk', 'passing_tiu', 'passing_tkp']);
        });
    }
};
