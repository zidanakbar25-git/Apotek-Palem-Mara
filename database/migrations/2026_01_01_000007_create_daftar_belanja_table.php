<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daftar_belanja', function (Blueprint $table) {
            $table->id('id_defekta');
            $table->foreignId('id_barang')->constrained('barang', 'id_barang')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_supplier')->constrained('supplier', 'id_supplier')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_user')->constrained('user', 'id_user')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('pemicu', ['Stok Habis', 'Stok Menipis', 'Kedaluwarsa', 'Near-ED', 'Manual'])->default('Stok Menipis');
            $table->unsignedInteger('rencana_qty')->default(1);
            $table->enum('status', ['Perlu Dipesan', 'Sudah Dipesan', 'Sudah Diterima'])->default('Perlu Dipesan');
            $table->text('catatan')->nullable();
            $table->date('tanggal_dibuat');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daftar_belanja');
    }
};
