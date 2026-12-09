<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_penerimaan', function (Blueprint $table) {
            $table->id('id_detail_penerimaan');
            $table->foreignId('id_penerimaan')->constrained('penerimaan', 'id_penerimaan')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('id_barang')->constrained('barang', 'id_barang')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_batch_barang')->constrained('batch_barang', 'id_batch_barang')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('jumlah_kemasan');
            $table->decimal('harga_kemasan', 15, 2);
            $table->decimal('diskon_1', 5, 2)->default(0);
            $table->decimal('diskon_2', 5, 2)->default(0);
            $table->decimal('ppn', 5, 2)->default(0);
            $table->decimal('harga_beli_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_penerimaan');
    }
};
