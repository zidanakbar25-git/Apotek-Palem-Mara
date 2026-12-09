<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjualan', function (Blueprint $table) {
            $table->id('id_penjualan');
            $table->foreignId('id_user')->constrained('user', 'id_user')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('no_transaksi', 40)->unique();
            $table->date('tanggal');
            $table->time('waktu');
            $table->enum('shift', ['Pagi', 'Malam'])->default('Pagi');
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
        Schema::dropIfExists('penjualan');
    }
};
