<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_retur_penjualan', function (Blueprint $table) {
            $table->id('id_detail_retur_jual');
            $table->foreignId('id_retur_jual')->constrained('retur_penjualan', 'id_retur_jual')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('id_detail_penjualan')->constrained('detail_penjualan', 'id_detail_penjualan')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_batch_barang')->constrained('batch_barang', 'id_batch_barang')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('jumlah_retur');
            $table->decimal('subtotal_retur', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_retur_penjualan');
    }
};
