<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_stock_opname', function (Blueprint $table) {
            $table->id('id_detail_opname');
            $table->foreignId('id_stock_opname')->constrained('stock_opname', 'id_stock_opname')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('id_batch_barang')->constrained('batch_barang', 'id_batch_barang')->cascadeOnUpdate()->restrictOnDelete();
            $table->integer('stok_sistem')->default(0);
            $table->integer('stok_fisik')->default(0);
            $table->integer('selisih')->default(0);
            $table->decimal('harga_beli_snapshot', 15, 2)->default(0);
            $table->text('alasan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_stock_opname');
    }
};
