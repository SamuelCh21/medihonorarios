<?php

namespace App\Http\Controllers;

use App\Models\Atencion;
use App\Models\ReglaHonorario;
use App\Models\UsoRecurso;
use Illuminate\Http\Request;

// estadísticas para admin y gerencia: cuánto pagamos, cuánto ganamos y quiénes son los médicos más activos
class EstadisticaController extends Controller
{
    public function index(Request $request)
    {
        // periodo: 3, 6 o 12 meses (por defecto 3), contando el mes actual
        $meses = in_array((int) $request->query('meses'), [3, 6, 12]) ? (int) $request->query('meses') : 3;
        $desde = now()->subMonths($meses - 1)->startOfMonth();

        $reglas = ReglaHonorario::orderByDesc('umbral')->get();
        $atenciones = Atencion::with('medico.especialidad')->where('fecha_atencion', '>=', $desde)->get();
        $usos = UsoRecurso::with('medico.especialidad')->where('fecha_uso', '>=', $desde)->get();

        // a cada llamado le calculamos el honorario con la regla del tipo actual del médico
        foreach ($atenciones as $atencion) {
            $atencion->honorario = ReglaHonorario::honorario($reglas, $atencion->medico->tipo_vinculacion, $atencion->monto_cobrado);
        }

        // los meses del periodo, vacíos, para que salgan aunque no tengan datos
        $porMes = [];
        for ($i = 0; $i < $meses; $i++) {
            $mes = $desde->copy()->addMonths($i)->format('Y-m');
            $porMes[$mes] = ['mes' => $mes, 'honorarios_externo' => 0, 'honorarios_planta' => 0, 'ingresos_rentas' => 0, 'llamados' => 0];
        }
        foreach ($atenciones as $atencion) {
            $mes = $atencion->fecha_atencion->format('Y-m');
            $porMes[$mes]['honorarios_' . $atencion->medico->tipo_vinculacion] += $atencion->honorario;
            $porMes[$mes]['llamados']++;
        }
        foreach ($usos as $uso) {
            $porMes[$uso->fecha_uso->format('Y-m')]['ingresos_rentas'] += $uso->precio_final;
        }

        return response()->json([
            'meses' => $meses,
            'desde' => $desde->toDateString(),
            'resumen' => [
                'llamados' => $atenciones->count(),
                'facturado' => round($atenciones->sum('monto_cobrado'), 2),
                'honorarios' => round($atenciones->sum('honorario'), 2),
                'rentas' => $usos->count(),
                'ingresos_rentas' => round($usos->sum('precio_final'), 2),
                'descuentos' => round($usos->sum(fn ($u) => $u->precio_base - $u->precio_final), 2),
            ],
            'por_mes' => array_values($porMes),
            'rankings' => [
                // agrupamos por médico y nos quedamos con los 5 primeros de cada lista
                'llamados' => $this->ranking($atenciones, 'medico_id', fn ($grupo) => $grupo->count()),
                'honorarios' => $this->ranking($atenciones, 'medico_id', fn ($grupo) => round($grupo->sum('honorario'), 2)),
                'rentas' => $this->ranking($usos, 'medico_id', fn ($grupo) => $grupo->count()),
                'especialidades' => $atenciones
                    ->groupBy(fn ($a) => $a->medico->especialidad->nombre)
                    ->map(fn ($grupo, $nombre) => ['nombre' => $nombre, 'detalle' => null, 'valor' => $grupo->count()])
                    ->sortByDesc('valor')->take(5)->values(),
            ],
        ]);
    }

    // top 5 de médicos según $valor (cantidad de llamados, total de honorarios, etc.)
    private function ranking($registros, string $campo, callable $valor)
    {
        return $registros->groupBy($campo)
            ->map(fn ($grupo) => [
                'nombre' => $grupo->first()->medico->nombre,
                'detalle' => $grupo->first()->medico->especialidad->nombre,
                'valor' => $valor($grupo),
            ])
            ->sortByDesc('valor')->take(5)->values();
    }
}
