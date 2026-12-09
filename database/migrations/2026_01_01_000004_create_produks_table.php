<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produks', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->string('kandungan_aktif', 200);
            $table->string('bentuk_sediaan', 60);
            $table->enum('jenis', ['Obat Biasa', 'Konsinyasi', 'Prekursor', 'Alat Kesehatan'])->default('Obat Biasa');
            $table->enum('golongan', ['Bebas', 'Bebas Terbatas', 'Keras'])->default('Bebas');
            $table->foreignId('kategori_id')->constrained('kategoris')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('satuan_beli_id')->constrained('satuans')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('satuan_jual_id')->constrained('satuans')->cascadeOnUpdate()->restrictOnDelete();
            $table->integer('isi_kemasan')->default(1);
            $table->decimal('harga_beli', 15, 2)->default(0);
            $table->decimal('harga_jual', 15, 2)->default(0);
            $table->integer('stok_minimal')->default(5);
            $table->integer('stok_awal_bulan')->default(0);
            $table->text('foto')->nullable();
            $table->json('last_calc')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produks');
    }
};
