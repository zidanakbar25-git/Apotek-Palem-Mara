<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kartu_stok', function (Blueprint $table) {
            $table->id('id_kartu_stok');
            $table->foreignId('id_barang')->constrained('barang', 'id_barang')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_batch_barang')->constrained('batch_barang', 'id_batch_barang')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_user')->constrained('user', 'id_user')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('tanggal');
            $table->enum('jenis_mutasi', ['Barang Masuk', 'Penjualan', 'Pembatalan', 'Retur Penjualan', 'Retur Supplier', 'Opname', 'Karantina ED']);
            $table->string('no_referensi', 60);
            $table->text('keterangan')->nullable();
            $table->unsignedInteger('qty_masuk')->default(0);
            $table->unsignedInteger('qty_keluar')->default(0);
            $table->integer('stok_sebelum')->default(0);
            $table->integer('stok_sesudah')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kartu_stok');
    }
};
