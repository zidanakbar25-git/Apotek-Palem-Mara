<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opname', function (Blueprint $table) {
            $table->id('id_stock_opname');
            $table->string('periode', 20);
            $table->string('label', 100);
            $table->string('cakupan', 100)->default('Semua Barang');
            $table->enum('status', ['Draf', 'Final'])->default('Draf');
            $table->timestamp('tanggal_dibuat');
            $table->timestamp('tanggal_konfirmasi')->nullable();
            $table->foreignId('id_user_draf')->constrained('user', 'id_user')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_user_validasi')->nullable()->constrained('user', 'id_user')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname');
    }
};
