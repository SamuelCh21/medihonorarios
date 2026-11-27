<?php

namespace App\Http\Controllers;

use App\Models\Parametro;
use Illuminate\Http\Request;

// parámetros del análisis de contratación (es una sola fila, por eso solo hay ver y editar)
class ParametroController extends Controller
{
    public function show()
    {
        return Parametro::actual();
    }

    public function update(Request $request)
    {
        $datos = $request->validate([
            'margen_ahorro' => 'required|numeric|min:0|max:100',
            'llamados_minimos_mes' => 'required|integer|min:1',
            'meses_analisis' => 'required|integer|min:1|max:24',
        ]);

        $parametros = Parametro::actual();
        $parametros->update($datos);

        return $parametros;
    }
}
