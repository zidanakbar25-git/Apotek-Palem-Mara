<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->id('id_barang');
            $table->string('kode_barang', 30)->unique();
            $table->string('nama_barang', 150);
            $table->string('kandungan', 200);
            $table->string('bentuk_sediaan', 60);
            $table->enum('jenis_barang', ['Obat Biasa', 'Konsinyasi', 'Prekursor', 'Alat Kesehatan'])->default('Obat Biasa');
            $table->enum('golongan_obat', ['Bebas', 'Bebas Terbatas', 'Keras'])->default('Bebas');
            $table->foreignId('id_kategori')->constrained('kategori', 'id_kategori')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_supplier')->constrained('supplier', 'id_supplier')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_satuan_beli')->constrained('satuan', 'id_satuan')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_satuan_jual')->constrained('satuan', 'id_satuan')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('isi_per_kemasan')->default(1);
            $table->decimal('harga_beli', 15, 2)->default(0);
            $table->decimal('harga_jual', 15, 2)->default(0);
            $table->unsignedInteger('stok_minimum')->default(5);
            $table->text('foto_url')->nullable();
            $table->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};
