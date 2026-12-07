<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lembagas', function (Blueprint $table) {
            $table->index(['dinas_id', 'jenjang'], 'lembagas_dinas_jenjang_idx');
            $table->index(['dinas_id', 'kecamatan'], 'lembagas_dinas_kecamatan_idx');
            $table->index(['dinas_id', 'created_at'], 'lembagas_dinas_created_idx');
            $table->index(['dinas_id', 'nama_lembaga'], 'lembagas_dinas_nama_idx');
            $table->index('npsn', 'lembagas_npsn_idx');
        });
    }

    public function down(): void
    {
        Schema::table('lembagas', function (Blueprint $table) {
            $table->dropIndex('lembagas_dinas_jenjang_idx');
            $table->dropIndex('lembagas_dinas_kecamatan_idx');
            $table->dropIndex('lembagas_dinas_created_idx');
            $table->dropIndex('lembagas_dinas_nama_idx');
            $table->dropIndex('lembagas_npsn_idx');
        });
    }
};
