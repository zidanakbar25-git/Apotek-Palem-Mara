<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerimaans', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->date('tanggal');
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('jenis_sumber', ['Faktur Kredit', 'COD', 'Konsinyasi'])->default('Faktur Kredit');
            $table->string('no_faktur', 50)->unique();
            $table->integer('tenor')->default(0);
            $table->date('tanggal_jatuh_tempo')->nullable();
            $table->date('tanggal_lunas')->nullable();
            $table->decimal('total_nominal', 15, 2)->default(0);
            $table->decimal('total_retur', 15, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaans');
    }
};
