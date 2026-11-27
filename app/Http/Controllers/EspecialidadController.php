<?php

namespace App\Http\Controllers;

use App\Models\Especialidad;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EspecialidadController extends Controller
{
    // READ
    public function index()
    {
        // también cuántos médicos de planta tiene cada una (si es 0, sus externos tienen prioridad para contratar)
        return Especialidad::withCount(['medicos as medicos_planta' => fn ($consulta) => $consulta->where('tipo_vinculacion', 'planta')])
            ->orderBy('nombre')
            ->get();
    }

    // CREATE
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:255|unique:especialidades',
            'sueldo_planta' => 'required|numeric|min:0',
        ]);

        return Especialidad::create($datos);
    }

    // UPDATE
    public function update(Request $request, Especialidad $especialidad)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255', Rule::unique('especialidades')->ignore($especialidad->id)],
            'sueldo_planta' => 'required|numeric|min:0',
        ]);

        $especialidad->update($datos);

        return $especialidad;
    }

    // DELETE: no se borra si tiene médicos
    public function destroy(Especialidad $especialidad)
    {
        if ($especialidad->medicos()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: hay médicos con esta especialidad'], 409);
        }

        $especialidad->delete();

        return response()->json(['mensaje' => 'Especialidad eliminada']);
    }
}
