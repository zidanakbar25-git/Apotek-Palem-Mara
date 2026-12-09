<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konsinyasis', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('no_kontra_bon', 50)->unique();
            $table->date('tanggal_faktur');
            $table->date('tanggal_bayar')->nullable();
            $table->decimal('nominal', 15, 2)->default(0);
            $table->date('tanggal_lunas')->nullable();
            $table->enum('status', ['Lunas', 'Tidak Lunas'])->default('Tidak Lunas');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konsinyasis');
    }
};
