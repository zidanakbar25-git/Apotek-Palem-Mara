<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengeluaran', function (Blueprint $table) {
            $table->id('id_pengeluaran');
            $table->foreignId('id_user')->nullable()->constrained('user', 'id_user')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('id_penerimaan')->nullable()->unique()->constrained('penerimaan', 'id_penerimaan')->cascadeOnUpdate()->nullOnDelete();
            $table->date('tanggal');
            $table->enum('jenis_pengeluaran', ['COD', 'Operasional Apotek', 'Lainnya'])->default('Operasional Apotek');
            $table->text('keterangan');
            $table->decimal('jumlah', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengeluaran');
    }
};
