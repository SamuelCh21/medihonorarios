<?php

namespace App\Models;

use Carbon\Carbon;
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

    // cuántas veces rentó un médico en los 30 días antes de una fecha (sin contar la solicitud $excluirId)
    public static function rentasPrevias(int $medicoId, Carbon $fecha, ?int $excluirId = null): int
    {
        return UsoRecurso::where('medico_id', $medicoId)
            ->whereBetween('fecha_uso', [$fecha->copy()->subDays(30)->toDateString(), $fecha->toDateString()])
            ->when($excluirId, fn ($consulta) => $consulta->where('id', '!=', $excluirId))
            ->count();
    }

    // % de descuento que corresponde: la regla con más rentas mínimas que el médico alcance
    public static function descuentoPara(int $rentasPrevias): float
    {
        $regla = ReglaDescuento::where('rentas_minimas', '<=', $rentasPrevias)
            ->orderByDesc('rentas_minimas')
            ->first();

        return $regla ? $regla->porcentaje : 0;
    }

    // calcula cuánto paga el médico por esta solicitud, con el descuento por fidelidad
    public function calcularPrecio(): void
    {
        $rentas = self::rentasPrevias($this->medico_id, $this->fecha_uso, $this->id);
        $tarifa = Recurso::findOrFail($this->recurso_id)->tarifa_hora;

        $this->precio_base = round($this->horas * $tarifa, 2);
        $this->descuento = self::descuentoPara($rentas);
        $this->precio_final = round($this->precio_base * (1 - $this->descuento / 100), 2);
    }
}
