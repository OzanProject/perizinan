<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('perizinans', function (Blueprint $table) {
            $table->string('qr_token')->unique()->nullable()->after('id');
        });

        // Populate existing records with UUIDs via Query Builder (safe across future model scopes/SoftDeletes)
        $ids = DB::table('perizinans')->whereNull('qr_token')->pluck('id');
        foreach ($ids as $id) {
            DB::table('perizinans')->where('id', $id)->update([
                'qr_token' => Str::uuid()->toString(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('perizinans', function (Blueprint $table) {
            $table->dropColumn('qr_token');
        });
    }
};
