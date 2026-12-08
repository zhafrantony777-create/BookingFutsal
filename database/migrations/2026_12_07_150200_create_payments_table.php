<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_code', 36)->unique();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('payment_type', 20);
            $table->string('payment_method', 20);
            $table->unsignedInteger('amount');

            // Snapshot rekening tujuan agar histori tetap utuh meski rekening aktif berubah/dihapus.
            $table->string('bank_name', 80)->nullable();
            $table->string('account_holder', 150)->nullable();
            $table->string('account_number', 50)->nullable();

            // Informasi bukti transfer privat.
            $table->string('proof_path', 255)->nullable();
            $table->string('proof_hash', 64)->nullable()->index();

            // Status dan audit verifikasi.
            $table->string('status', 30)->default('pending_verification');
            $table->text('rejection_reason')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status'], 'payments_booking_status_idx');
            $table->index(['status', 'payment_method'], 'payments_status_method_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
