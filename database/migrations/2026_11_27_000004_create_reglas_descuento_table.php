<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// descuento por fidelidad: si un médico ya rentó X veces en los últimos 30 días, la siguiente renta tiene descuento
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reglas_descuento', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('rentas_minimas')->unique();
            $table->decimal('porcentaje', 5, 2); // ej: 10 = 10% de descuento
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglas_descuento');
    }
};
