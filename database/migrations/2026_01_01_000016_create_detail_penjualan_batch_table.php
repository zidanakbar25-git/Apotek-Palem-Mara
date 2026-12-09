<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_penjualan_batch', function (Blueprint $table) {
            $table->id('id_detail_penj_batch');
            $table->foreignId('id_detail_penjualan')->constrained('detail_penjualan', 'id_detail_penjualan')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('id_batch_barang')->constrained('batch_barang', 'id_batch_barang')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('jumlah_diambil');
            $table->unsignedInteger('jumlah_diretur')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_penjualan_batch');
    }
};
