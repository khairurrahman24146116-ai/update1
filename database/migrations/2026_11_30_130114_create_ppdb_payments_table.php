<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained('p_p_d_b_registrations')->cascadeOnDelete();
            $table->string('method', 20)->nullable();
            $table->string('status', 30)->default('belum_bayar');
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_original_name')->nullable();
            $table->string('proof_mime_type', 100)->nullable();
            $table->unsignedBigInteger('proof_size')->nullable();
            $table->timestamp('proof_uploaded_at')->nullable();
            $table->text('note')->nullable();
            $table->date('paid_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_payments');
    }
};
