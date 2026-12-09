<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_penerimaans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penerimaan_id')->constrained('penerimaans')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('produk_id')->constrained('produks')->cascadeOnUpdate()->restrictOnDelete();
            $table->integer('qty');
            $table->decimal('harga_satuan_beli', 15, 2);
            $table->decimal('diskon_1', 5, 2)->default(0);
            $table->decimal('diskon_2', 5, 2)->default(0);
            $table->decimal('ppn', 5, 2)->default(0);
            $table->string('no_batch', 50);
            $table->date('expired_date');
            $table->decimal('harga_beli_unit', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_penerimaans');
    }
};
