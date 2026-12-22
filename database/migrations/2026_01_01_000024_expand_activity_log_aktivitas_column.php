<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->string('aktivitas', 50)->default('Lainnya')->change();
        });
    }

    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->enum('aktivitas', ['Penyesuaian Stok', 'Harga Beli', 'Harga Jual', 'Pembatalan/Retur', 'Lainnya'])
                ->default('Lainnya')
                ->change();
        });
    }
};
