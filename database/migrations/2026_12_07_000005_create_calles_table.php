<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Calles de Quillabamba y la zona a la que pertenecen: al escribir la dirección,
 * el sistema reconoce la calle y propone la zona (y con ella, la sede que atiende).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calles', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120)->unique();   // Jr. Kiteni, Av. Miguel Grau...
            $table->string('zona', 100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calles');
    }
};
