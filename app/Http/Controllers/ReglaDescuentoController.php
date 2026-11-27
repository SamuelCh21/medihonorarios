<?php

namespace App\Http\Controllers;

use App\Models\ReglaDescuento;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReglaDescuentoController extends Controller
{
    // READ
    public function index()
    {
        return ReglaDescuento::orderBy('rentas_minimas')->get();
    }

    // CREATE
    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas(), $this->mensajes());

        return ReglaDescuento::create($datos);
    }

    // UPDATE
    public function update(Request $request, ReglaDescuento $regla)
    {
        $datos = $request->validate($this->reglas($regla), $this->mensajes());

        $regla->update($datos);

        return $regla;
    }

    // DELETE: si no quedan reglas, simplemente ya no hay descuentos
    public function destroy(ReglaDescuento $regla)
    {
        $regla->delete();

        return response()->json(['mensaje' => 'Regla de descuento eliminada']);
    }

    private function reglas(?ReglaDescuento $regla = null): array
    {
        return [
            'rentas_minimas' => ['required', 'integer', 'min:1', Rule::unique('reglas_descuento')->ignore($regla?->id)],
            'porcentaje' => 'required|numeric|min:0|max:100',
        ];
    }

    private function mensajes(): array
    {
        return [
            'rentas_minimas.unique' => 'Ya existe una regla para esa cantidad de rentas.',
        ];
    }
}
