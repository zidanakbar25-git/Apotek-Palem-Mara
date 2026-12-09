<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_impor', function (Blueprint $table) {
            $table->id('id_impor');
            $table->foreignId('id_user')->constrained('user', 'id_user')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('tanggal');
            $table->string('nama_file', 200);
            $table->unsignedInteger('jumlah_berhasil')->default(0);
            $table->unsignedInteger('jumlah_gagal')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_impor');
    }
};
