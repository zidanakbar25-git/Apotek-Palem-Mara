<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_impors', function (Blueprint $table) {
            $table->id();
            $table->timestamp('waktu');
            $table->string('nama_file', 200);
            $table->integer('jumlah_sukses')->default(0);
            $table->integer('jumlah_gagal')->default(0);
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_impors');
    }
};
