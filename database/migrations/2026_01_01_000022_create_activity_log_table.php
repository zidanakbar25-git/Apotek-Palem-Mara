<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id('id_activity');
            $table->foreignId('id_user')->nullable()->constrained('user', 'id_user')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('tanggal');
            $table->string('role_snapshot', 30);
            $table->enum('aktivitas', ['Penyesuaian Stok', 'Harga Beli', 'Harga Jual', 'Pembatalan/Retur', 'Lainnya'])->default('Lainnya');
            $table->string('referensi', 60);
            $table->text('keterangan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log');
    }
};
