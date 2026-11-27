<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReglaDescuento extends Model
{
    protected $table = 'reglas_descuento';

    protected $fillable = ['rentas_minimas', 'porcentaje'];

    protected $casts = [
        'rentas_minimas' => 'integer',
        'porcentaje' => 'float',
    ];
}
