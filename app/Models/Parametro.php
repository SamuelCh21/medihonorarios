<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// una sola fila con los parámetros del análisis de contratación
class Parametro extends Model
{
    protected $table = 'parametros';

    protected $fillable = ['margen_ahorro', 'llamados_minimos_mes', 'meses_analisis'];

    protected $casts = [
        'margen_ahorro' => 'float',
        'llamados_minimos_mes' => 'integer',
        'meses_analisis' => 'integer',
    ];

    // devuelve la fila de parámetros (siempre hay una, la crea la migración)
    public static function actual(): self
    {
        return self::firstOrFail();
    }
}
