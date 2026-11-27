<?php

namespace App\Http\Controllers;

use App\Models\Medico;
use App\Models\Parametro;
use App\Models\ReglaHonorario;

// CORE: decide si conviene pasar a un médico externo a planta
// cruza médicos, especialidades, atenciones (llamados), reglas de honorarios y parámetros
class ContratacionController extends Controller
{
    public function index()
    {
        $parametros = Parametro::actual();
        $meses = $parametros->meses_analisis;
        $desde = now()->subMonths($meses)->toDateString();

        // las reglas se cargan una sola vez, de mayor a menor umbral
        $reglas = ReglaHonorario::orderByDesc('umbral')->get();
        foreach (['externo', 'planta'] as $tipo) {
            if (! $reglas->contains(fn ($r) => $r->tipo_vinculacion === $tipo && $r->umbral == 0)) {
                return response()->json(['message' => "Falta la regla de honorarios con umbral 0 para $tipo"], 422);
            }
        }

        // solo los externos, con sus llamados del periodo analizado
        $medicos = Medico::with(['especialidad', 'atenciones' => fn ($consulta) => $consulta->where('fecha_atencion', '>=', $desde)])
            ->where('tipo_vinculacion', 'externo')
            ->get();

        // especialidades que ya tienen al menos un médico de planta
        $especialidadesConPlanta = Medico::where('tipo_vinculacion', 'planta')->pluck('especialidad_id')->unique();

        $resultado = [];
        foreach ($medicos as $medico) {
            // lo que le pagamos como externo vs lo que le pagaríamos de planta por los mismos llamados
            $honorariosExterno = 0;
            $honorariosPlanta = 0;
            foreach ($medico->atenciones as $atencion) {
                $honorariosExterno += $this->honorario($reglas, 'externo', $atencion->monto_cobrado);
                $honorariosPlanta += $this->honorario($reglas, 'planta', $atencion->monto_cobrado);
            }

            // todo se pasa a promedio mensual
            $llamadosMes = $medico->atenciones->count() / $meses;
            $sueldo = $medico->especialidad->sueldo_planta;
            $costoExterno = $honorariosExterno / $meses;
            $costoPlanta = $sueldo + $honorariosPlanta / $meses;
            $ahorro = $costoExterno - $costoPlanta;
            $ahorroPorcentaje = $costoExterno > 0 ? $ahorro / $costoExterno * 100 : 0;
            $especialidadSinPlanta = ! $especialidadesConPlanta->contains($medico->especialidad_id);

            // la decisión, en orden: sin sueldo no se puede comparar, después frecuencia, después ahorro
            if ($sueldo <= 0) {
                $decision = 'falta_sueldo';
            } elseif ($llamadosMes < $parametros->llamados_minimos_mes) {
                $decision = 'viene_poco';
            } elseif ($ahorroPorcentaje < $parametros->margen_ahorro) {
                $decision = 'no_conviene';
            } else {
                $decision = 'contratar';
            }

            // si en su especialidad no hay nadie de planta, la oferta es más urgente
            $prioridad = null;
            if ($decision === 'contratar') {
                $prioridad = $especialidadSinPlanta ? 'alta' : 'normal';
            }

            $resultado[] = [
                'medico_id' => $medico->id,
                'nombre' => $medico->nombre,
                'especialidad' => $medico->especialidad->nombre,
                'especialidad_sin_planta' => $especialidadSinPlanta,
                'llamados_mes' => round($llamadosMes, 1),
                'costo_externo' => round($costoExterno, 2),
                'sueldo_planta' => $sueldo,
                'costo_planta' => round($costoPlanta, 2),
                'ahorro' => round($ahorro, 2),
                'ahorro_porcentaje' => round($ahorroPorcentaje, 1),
                'decision' => $decision,
                'prioridad' => $prioridad,
            ];
        }

        // primero los de prioridad alta, luego normal, luego el resto; en cada grupo, el que más ahorra arriba
        $orden = ['alta' => 0, 'normal' => 1];
        usort($resultado, fn ($a, $b) => [$orden[$a['prioridad']] ?? 2, -$a['ahorro']] <=> [$orden[$b['prioridad']] ?? 2, -$b['ahorro']]);

        return response()->json([
            'parametros' => $parametros,
            'desde' => $desde,
            'medicos' => $resultado,
        ]);
    }

    // el médico aceptó la oferta: desde ahora es de planta y se le aplican las reglas de planta
    public function contratar(Medico $medico)
    {
        if ($medico->tipo_vinculacion === 'planta') {
            return response()->json(['message' => 'Este médico ya es de planta'], 409);
        }

        $medico->update(['tipo_vinculacion' => 'planta']);

        return response()->json(['mensaje' => $medico->nombre . ' ahora es médico de planta']);
    }

    // honorario de una atención: la regla de mayor umbral que alcance el monto, según el tipo
    private function honorario($reglas, string $tipo, float $monto): float
    {
        $regla = $reglas->first(fn ($r) => $r->tipo_vinculacion === $tipo && $monto >= $r->umbral);

        return $monto * $regla->porcentaje / 100;
    }
}
