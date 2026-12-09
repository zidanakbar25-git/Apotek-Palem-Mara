<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daftar_belanjas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->foreignId('produk_id')->constrained('produks')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('pemicu', ['Stok Habis', 'Stok Menipis', 'Kedaluwarsa', 'Near-ED', 'Manual'])->default('Stok Menipis');
            $table->integer('qty_rencana_pack')->default(1);
            $table->enum('status', ['Perlu Dipesan', 'Sudah Dipesan', 'Sudah Diterima'])->default('Perlu Dipesan');
            $table->text('catatan')->nullable();
            $table->date('tanggal_ditambahkan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daftar_belanjas');
    }
};
