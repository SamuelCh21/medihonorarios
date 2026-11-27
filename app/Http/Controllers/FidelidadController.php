<?php

namespace App\Http\Controllers;

use App\Models\Medico;
use App\Models\ReglaDescuento;
use App\Models\UsoRecurso;

// médicos que rentan recursos seguido y qué descuento tendrían en su próxima renta
class FidelidadController extends Controller
{
    public function index()
    {
        $hoy = now();
        $desde = $hoy->copy()->subDays(30)->toDateString();

        // médicos que rentaron algo en los últimos 30 días
        $medicos = Medico::with('especialidad')
            ->whereHas('usosRecurso', fn ($consulta) => $consulta->where('fecha_uso', '>=', $desde))
            ->get();

        $resultado = [];
        foreach ($medicos as $medico) {
            $rentas = UsoRecurso::rentasPrevias($medico->id, $hoy);
            $siguiente = ReglaDescuento::where('rentas_minimas', '>', $rentas)->orderBy('rentas_minimas')->first();

            // cuánto se ahorró el médico con los descuentos de este mes
            $usos = $medico->usosRecurso()->where('fecha_uso', '>=', $desde)->get();

            $resultado[] = [
                'medico_id' => $medico->id,
                'nombre' => $medico->nombre,
                'especialidad' => $medico->especialidad->nombre,
                'rentas_30_dias' => $rentas,
                'descuento_proxima' => UsoRecurso::descuentoPara($rentas),
                'siguiente_nivel' => $siguiente ? [
                    'faltan' => $siguiente->rentas_minimas - $rentas,
                    'porcentaje' => $siguiente->porcentaje,
                ] : null,
                'pagado_30_dias' => round($usos->sum('precio_final'), 2),
                'ahorro_30_dias' => round($usos->sum('precio_base') - $usos->sum('precio_final'), 2),
            ];
        }

        // el que más renta, arriba
        usort($resultado, fn ($a, $b) => $b['rentas_30_dias'] <=> $a['rentas_30_dias']);

        return $resultado;
    }
}
