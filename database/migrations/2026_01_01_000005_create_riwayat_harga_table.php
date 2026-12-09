<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_harga', function (Blueprint $table) {
            $table->id('id_riwayat_harga');
            $table->foreignId('id_barang')->constrained('barang', 'id_barang')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('id_user')->constrained('user', 'id_user')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('jenis_harga', ['Harga Beli', 'Harga Jual'])->default('Harga Beli');
            $table->string('referensi', 60);
            $table->decimal('harga_lama', 15, 2)->default(0);
            $table->decimal('harga_baru', 15, 2)->default(0);
            $table->timestamp('tanggal_perubahan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_harga');
    }
};
