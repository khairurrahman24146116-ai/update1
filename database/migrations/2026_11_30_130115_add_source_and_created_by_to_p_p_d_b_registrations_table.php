<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('p_p_d_b_registrations', function (Blueprint $table) {
            $table->string('source', 20)->default('online')->after('status');
            $table->foreignId('created_by')->nullable()->after('source')->constrained('users')->nullOnDelete();
            $table->index(['wave_id', 'nik']);
            $table->index(['wave_id', 'nisn']);
        });
    }

    public function down(): void
    {
        Schema::table('p_p_d_b_registrations', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropIndex(['wave_id', 'nik']);
            $table->dropIndex(['wave_id', 'nisn']);
            $table->dropColumn(['source', 'created_by']);
        });
    }
};
