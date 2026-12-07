<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perizinans', function (Blueprint $table) {
            if (!Schema::hasColumn('perizinans', 'deleted_at')) {
                $table->softDeletes();
            }

            $table->index(['dinas_id', 'status', 'created_at'], 'perizinans_dinas_status_created_idx');
            $table->index(['dinas_id', 'jenis_perizinan_id'], 'perizinans_dinas_jenis_idx');
            $table->index('nomor_surat', 'perizinans_nomor_surat_idx');
        });
    }

    public function down(): void
    {
        Schema::table('perizinans', function (Blueprint $table) {
            $table->dropIndex('perizinans_dinas_status_created_idx');
            $table->dropIndex('perizinans_dinas_jenis_idx');
            $table->dropIndex('perizinans_nomor_surat_idx');

            if (Schema::hasColumn('perizinans', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
