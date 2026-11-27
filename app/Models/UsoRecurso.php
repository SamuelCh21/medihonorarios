<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsoRecurso extends Model
{
    protected $table = 'usos_recurso';

    protected $fillable = ['medico_id', 'recurso_id', 'fecha_uso', 'horas', 'precio_base', 'descuento', 'precio_final'];

    protected $casts = [
        'fecha_uso' => 'date:Y-m-d',
        'horas' => 'float',
        'precio_base' => 'float',
        'descuento' => 'float',
        'precio_final' => 'float',
    ];

    public function medico()
    {
        return $this->belongsTo(Medico::class);
    }

    public function recurso()
    {
        return $this->belongsTo(Recurso::class);
    }

    // calcula cuánto paga el médico por esta solicitud, con el descuento por fidelidad
    public function calcularPrecio(): void
    {
        $desde = $this->fecha_uso->copy()->subDays(30);

        // cuántas veces rentó este médico en los 30 días anteriores (sin contar esta misma solicitud)
        $rentasPrevias = UsoRecurso::where('medico_id', $this->medico_id)
            ->whereBetween('fecha_uso', [$desde->toDateString(), $this->fecha_uso->toDateString()])
            ->when($this->exists, fn ($consulta) => $consulta->where('id', '!=', $this->id))
            ->count();

        // la regla con más rentas mínimas que el médico alcance
        $regla = ReglaDescuento::where('rentas_minimas', '<=', $rentasPrevias)
            ->orderByDesc('rentas_minimas')
            ->first();

        $this->precio_base = round($this->horas * $this->recurso->tarifa_hora, 2);
        $this->descuento = $regla ? $regla->porcentaje : 0;
        $this->precio_final = round($this->precio_base * (1 - $this->descuento / 100), 2);
    }
}
