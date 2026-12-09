<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_obats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_id')->constrained('produks')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('no_batch', 50);
            $table->date('expired_date');
            $table->integer('qty')->default(0);
            $table->boolean('is_quarantined')->default(false);
            $table->timestamps();

            $table->unique(['produk_id', 'no_batch']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_obats');
    }
};
