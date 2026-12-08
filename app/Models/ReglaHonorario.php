<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReglaHonorario extends Model
{
    protected $table = 'reglas_honorarios';

    protected $fillable = ['tipo_vinculacion', 'umbral', 'porcentaje'];

    protected $casts = [
        'umbral' => 'float',
        'porcentaje' => 'float',
    ];

    // honorario de una atención: la regla de mayor umbral que alcance el monto, según el tipo.
    // $reglas debe venir ordenada de mayor a menor umbral (así la primera que alcanza es la buena).
    // La usan el core (ContratacionController) y las estadísticas, para que el cálculo esté en un solo lugar.
    public static function honorario($reglas, string $tipo, float $monto): float
    {
        $regla = $reglas->first(fn ($r) => $r->tipo_vinculacion === $tipo && $monto >= $r->umbral);

        return $monto * $regla->porcentaje / 100;
    }
}
