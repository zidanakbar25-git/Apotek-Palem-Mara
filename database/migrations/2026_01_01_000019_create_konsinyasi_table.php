<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konsinyasi', function (Blueprint $table) {
            $table->id('id_konsinyasi');
            $table->foreignId('id_supplier')->constrained('supplier', 'id_supplier')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_user')->nullable()->constrained('user', 'id_user')->cascadeOnUpdate()->nullOnDelete();
            $table->string('no_kontra_bon', 50)->unique();
            $table->date('tanggal_faktur');
            $table->date('tanggal_dibayar')->nullable();
            $table->date('tanggal_lunas')->nullable();
            $table->decimal('jumlah_tagihan', 15, 2)->default(0);
            $table->enum('status', ['Lunas', 'Tidak Lunas'])->default('Tidak Lunas');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konsinyasi');
    }
};
