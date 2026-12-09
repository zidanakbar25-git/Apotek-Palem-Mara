<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier', function (Blueprint $table) {
            $table->id('id_supplier');
            $table->string('nama_supplier', 150);
            $table->string('kontak', 30);
            $table->enum('jenis_supplier', ['Kredit', 'COD', 'Konsinyasi'])->default('Kredit');
            $table->unsignedInteger('tenor_kredit')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier');
    }
};
