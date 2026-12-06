<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('jenis_perizinans')
            ->where(function ($q) {
                $q->whereNull('paper_size')
                    ->orWhereRaw('LOWER(paper_size) = ?', ['a4']);
            })
            ->update(['paper_size' => 'F4']);
    }

    public function down(): void
    {
        // No destructive rollback needed for F4 standardization.
    }
};
