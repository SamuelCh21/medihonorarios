<?php

namespace App\Http\Controllers;

use App\Models\Medico;
use App\Models\Recurso;
use App\Models\ReglaDescuento;
use App\Models\ReglaHonorario;
use App\Models\UsoRecurso;
use Illuminate\Http\Request;

// pantallas del médico: cada médico ve SOLO lo suyo (se busca por el usuario que inició sesión)
class MiPanelController extends Controller
{
    // mis llamados, con cuánto me toca de honorario en cada uno
    public function llamados(Request $request)
    {
        $medico = $this->miMedico($request);
        $reglas = ReglaHonorario::orderByDesc('umbral')->get();
        $atenciones = $medico->atenciones()->orderByDesc('fecha_atencion')->get();

        foreach ($atenciones as $atencion) {
            $atencion->honorario = ReglaHonorario::honorario($reglas, $medico->tipo_vinculacion, $atencion->monto_cobrado);
        }

        // lo de este mes, para los cuadritos de arriba
        $delMes = $atenciones->filter(fn ($a) => $a->fecha_atencion->isSameMonth(now()));

        return response()->json([
            'medico' => $this->datosMedico($medico),
            'resumen' => [
                'llamados_mes' => $delMes->count(),
                'honorario_mes' => round($delMes->sum('honorario'), 2),
                'llamados_total' => $atenciones->count(),
                'honorario_total' => round($atenciones->sum('honorario'), 2),
            ],
            'llamados' => $atenciones,
        ]);
    }

    // mis rentas de recursos, mi nivel de fidelidad y los recursos que puedo pedir
    public function rentas(Request $request)
    {
        $medico = $this->miMedico($request);
        $rentas = UsoRecurso::rentasPrevias($medico->id, now());
        $siguiente = ReglaDescuento::where('rentas_minimas', '>', $rentas)->orderBy('rentas_minimas')->first();

        return response()->json([
            'medico' => $this->datosMedico($medico),
            'fidelidad' => [
                'rentas_30_dias' => $rentas,
                'descuento_proxima' => UsoRecurso::descuentoPara($rentas),
                'siguiente_nivel' => $siguiente ? [
                    'faltan' => $siguiente->rentas_minimas - $rentas,
                    'porcentaje' => $siguiente->porcentaje,
                ] : null,
                'niveles' => ReglaDescuento::orderBy('rentas_minimas')->get(['rentas_minimas', 'porcentaje']),
            ],
            'rentas' => $medico->usosRecurso()->with('recurso')->orderByDesc('fecha_uso')->get(),
            'recursos' => Recurso::orderBy('nombre')->get(),
        ]);
    }

    // pedir una renta: el médico solo escoge recurso, fecha y horas; el precio lo calcula el servidor
    public function pedirRenta(Request $request)
    {
        $medico = $this->miMedico($request);

        // igual que en el admin: a los médicos de planta no se les cobra el uso de recursos
        if ($medico->tipo_vinculacion === 'planta') {
            return response()->json(['message' => 'Eres médico de planta: el uso de recursos no se te cobra.'], 422);
        }

        $datos = $request->validate([
            'recurso_id' => 'required|exists:recursos,id',
            'fecha_uso' => 'required|date|after_or_equal:today',
            'horas' => 'required|numeric|min:0.01|max:24',
        ], [
            'recurso_id.required' => 'Escoge un recurso.',
            'fecha_uso.after_or_equal' => 'La fecha no puede ser anterior a hoy.',
        ]);

        $uso = new UsoRecurso($datos);
        $uso->medico_id = $medico->id; // nunca viene del formulario: siempre es el médico que inició sesión
        $uso->calcularPrecio();
        $uso->save();

        return $uso->load('recurso');
    }

    // el médico ligado al usuario de la sesión; si el admin no lo ligó, no hay nada que mostrar
    private function miMedico(Request $request): Medico
    {
        $medico = Medico::with('especialidad')->where('user_id', $request->user()->id)->first();
        abort_if(! $medico, 404, 'Tu usuario no está ligado a ningún médico. Pídele al administrador que lo ligue.');

        return $medico;
    }

    private function datosMedico(Medico $medico): array
    {
        return [
            'nombre' => $medico->nombre,
            'especialidad' => $medico->especialidad->nombre,
            'tipo_vinculacion' => $medico->tipo_vinculacion,
        ];
    }
}
