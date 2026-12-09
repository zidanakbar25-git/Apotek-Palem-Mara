<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retur_supplier', function (Blueprint $table) {
            $table->id('id_retur_supplier');
            $table->foreignId('id_penerimaan')->constrained('penerimaan', 'id_penerimaan')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_batch_barang')->constrained('batch_barang', 'id_batch_barang')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_user')->constrained('user', 'id_user')->cascadeOnUpdate()->restrictOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('jumlah');
            $table->decimal('nilai_retur', 15, 2)->default(0);
            $table->text('alasan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retur_supplier');
    }
};
