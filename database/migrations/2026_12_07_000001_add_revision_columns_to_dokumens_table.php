<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dokumens', function (Blueprint $table) {
            $table->string('verification_status', 20)->default('pending')->after('path');
            $table->text('revision_note')->nullable()->after('verification_status');
            $table->foreignId('reviewed_by')->nullable()->after('revision_note')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
        });
    }

    public function down(): void
    {
        Schema::table('dokumens', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn(['verification_status', 'revision_note', 'reviewed_by', 'reviewed_at']);
        });
    }
};
