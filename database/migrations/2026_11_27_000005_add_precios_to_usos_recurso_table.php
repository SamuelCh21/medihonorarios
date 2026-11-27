<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// cada solicitud guarda lo que se le cobró, así no cambia si después se modifican tarifas o descuentos
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usos_recurso', function (Blueprint $table) {
            $table->decimal('precio_base', 10, 2)->default(0);  // horas x tarifa
            $table->decimal('descuento', 5, 2)->default(0);     // % aplicado
            $table->decimal('precio_final', 10, 2)->default(0); // lo que paga el médico
        });

        // las solicitudes que ya existían se quedan sin descuento
        foreach (DB::table('usos_recurso')->get() as $uso) {
            $tarifa = DB::table('recursos')->where('id', $uso->recurso_id)->value('tarifa_hora');
            $precio = round($uso->horas * $tarifa, 2);
            DB::table('usos_recurso')->where('id', $uso->id)->update([
                'precio_base' => $precio,
                'precio_final' => $precio,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('usos_recurso', function (Blueprint $table) {
            $table->dropColumn(['precio_base', 'descuento', 'precio_final']);
        });
    }
};
