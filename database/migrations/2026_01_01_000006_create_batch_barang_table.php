<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_barang', function (Blueprint $table) {
            $table->id('id_batch_barang');
            $table->foreignId('id_barang')->constrained('barang', 'id_barang')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('nomor_batch', 50);
            $table->date('tanggal_kadaluarsa');
            $table->integer('stok')->default(0);
            $table->boolean('status_karantina')->default(false);
            $table->timestamps();

            $table->unique(['id_barang', 'nomor_batch']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_barang');
    }
};
