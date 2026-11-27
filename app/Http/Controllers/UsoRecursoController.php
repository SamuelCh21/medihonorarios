<?php

namespace App\Http\Controllers;

use App\Models\UsoRecurso;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UsoRecursoController extends Controller
{
    // READ
    public function index()
    {
        return UsoRecurso::with('medico', 'recurso')->orderByDesc('fecha_uso')->get();
    }

    // CREATE: al registrar la solicitud se calcula el precio con el descuento por fidelidad
    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas(), $this->mensajes());

        $uso = new UsoRecurso($datos);
        $uso->calcularPrecio();
        $uso->save();

        return $uso->load('medico', 'recurso');
    }

    // UPDATE: si cambian las horas, el recurso o la fecha, el precio se vuelve a calcular
    public function update(Request $request, UsoRecurso $uso)
    {
        $datos = $request->validate($this->reglas(), $this->mensajes());

        $uso->fill($datos);
        $uso->calcularPrecio();
        $uso->save();

        return $uso->load('medico', 'recurso');
    }

    // DELETE
    public function destroy(UsoRecurso $uso)
    {
        $uso->delete();

        return response()->json(['mensaje' => 'Uso de recurso eliminado']);
    }

    private function reglas(): array
    {
        return [
            // a los médicos de planta no se les cobra el uso de recursos
            'medico_id' => ['required', Rule::exists('medicos', 'id')->where('tipo_vinculacion', 'externo')],
            'recurso_id' => 'required|exists:recursos,id',
            'fecha_uso' => 'required|date',
            'horas' => 'required|numeric|min:0.01|max:24',
        ];
    }

    private function mensajes(): array
    {
        return [
            'medico_id.required' => 'Escoge un médico.',
            'medico_id.exists' => 'El médico no existe o no es externo.',
            'recurso_id.required' => 'Escoge un recurso.',
        ];
    }
}
