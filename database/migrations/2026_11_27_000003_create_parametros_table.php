<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// parámetros del análisis de contratación (una sola fila que el admin puede editar)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametros', function (Blueprint $table) {
            $table->id();
            $table->decimal('margen_ahorro', 5, 2);        // % mínimo de ahorro para recomendar contratar
            $table->unsignedInteger('llamados_minimos_mes'); // cuántas veces al mes lo tenemos que llamar como mínimo
            $table->unsignedInteger('meses_analisis');       // cuántos meses hacia atrás se analizan
            $table->timestamps();
        });

        // la fila con los valores por defecto, así la app funciona apenas se migra
        DB::table('parametros')->insert([
            'margen_ahorro' => 10,
            'llamados_minimos_mes' => 8,
            'meses_analisis' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('parametros');
    }
};
