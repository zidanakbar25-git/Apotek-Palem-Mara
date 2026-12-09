<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjualans', function (Blueprint $table) {
            $table->id();
            $table->string('no_transaksi', 40)->unique();
            $table->timestamp('tanggal_transaksi');
            $table->enum('shift', ['Pagi', 'Malam'])->default('Pagi');
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('uang_diterima', 15, 2)->default(0);
            $table->decimal('kembalian', 15, 2)->default(0);
            $table->enum('status', ['Selesai', 'Retur Sebagian', 'Diretur Penuh', 'Dibatalkan'])->default('Selesai');
            $table->text('alasan_batal')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualans');
    }
};
