<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerimaan', function (Blueprint $table) {
            $table->id('id_penerimaan');
            $table->string('no_penerimaan', 30)->unique();
            $table->string('no_faktur', 50)->unique();
            $table->foreignId('id_supplier')->constrained('supplier', 'id_supplier')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_user')->constrained('user', 'id_user')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('jenis_sumber', ['Faktur Kredit', 'COD', 'Konsinyasi'])->default('Faktur Kredit');
            $table->date('tanggal');
            $table->unsignedInteger('tenor')->default(0);
            $table->date('tanggal_jatuh_tempo')->nullable();
            $table->date('tanggal_lunas')->nullable();
            $table->decimal('total_penerimaan', 15, 2)->default(0);
            $table->decimal('total_retur', 15, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan');
    }
};
