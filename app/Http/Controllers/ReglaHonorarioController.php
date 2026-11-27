<?php

namespace App\Http\Controllers;

use App\Models\ReglaHonorario;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReglaHonorarioController extends Controller
{
    // READ: primero las de externos, luego las de planta, cada grupo por umbral
    public function index()
    {
        return ReglaHonorario::orderBy('tipo_vinculacion')->orderBy('umbral')->get();
    }

    // CREATE
    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas($request));

        return ReglaHonorario::create($datos);
    }

    // UPDATE: la regla de umbral 0 de cada tipo no puede cambiar de umbral ni de tipo
    public function update(Request $request, ReglaHonorario $regla)
    {
        $datos = $request->validate($this->reglas($request, $regla));

        $cambiaBase = (float) $datos['umbral'] !== 0.0 || $datos['tipo_vinculacion'] !== $regla->tipo_vinculacion;
        if ($regla->umbral == 0 && $cambiaBase) {
            return response()->json(['message' => 'La regla con umbral 0 es obligatoria: no puede cambiar su umbral ni su tipo'], 422);
        }

        $regla->update($datos);

        return $regla;
    }

    // DELETE: cada tipo siempre tiene que tener su regla con umbral 0
    public function destroy(ReglaHonorario $regla)
    {
        if ($regla->umbral == 0) {
            return response()->json(['message' => 'No se puede eliminar la regla con umbral 0'], 409);
        }

        $regla->delete();

        return response()->json(['mensaje' => 'Regla eliminada']);
    }

    // el umbral se puede repetir, pero solo una vez por tipo (externo o planta)
    private function reglas(Request $request, ?ReglaHonorario $regla = null): array
    {
        return [
            'tipo_vinculacion' => 'required|in:externo,planta',
            'umbral' => [
                'required', 'numeric', 'min:0',
                Rule::unique('reglas_honorarios')
                    ->where('tipo_vinculacion', $request->tipo_vinculacion)
                    ->ignore($regla?->id),
            ],
            'porcentaje' => 'required|numeric|min:0|max:100',
        ];
    }
}
