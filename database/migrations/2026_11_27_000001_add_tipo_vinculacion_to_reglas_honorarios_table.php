<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ahora hay reglas para externos y reglas para médicos de planta (que cobran menos porque ya tienen sueldo)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reglas_honorarios', function (Blueprint $table) {
            $table->enum('tipo_vinculacion', ['externo', 'planta'])->default('externo');
            // el umbral ya no es único solo: puede repetirse una vez por cada tipo
            $table->dropUnique(['umbral']);
            $table->unique(['tipo_vinculacion', 'umbral']);
        });
    }

    public function down(): void
    {
        Schema::table('reglas_honorarios', function (Blueprint $table) {
            $table->dropUnique(['tipo_vinculacion', 'umbral']);
            $table->unique('umbral');
            $table->dropColumn('tipo_vinculacion');
        });
    }
};
