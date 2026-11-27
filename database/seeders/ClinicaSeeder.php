<?php

namespace Database\Seeders;

use App\Models\Atencion;
use App\Models\Especialidad;
use App\Models\Medico;
use App\Models\Recurso;
use App\Models\ReglaDescuento;
use App\Models\ReglaHonorario;
use App\Models\User;
use App\Models\UsoRecurso;
use Illuminate\Database\Seeder;

class ClinicaSeeder extends Seeder
{
    public function run(): void
    {
        // especialidades con su sueldo de planta de referencia
        $general = Especialidad::create(['nombre' => 'Medicina General', 'sueldo_planta' => 1500]);
        $cardio = Especialidad::create(['nombre' => 'Cardiología', 'sueldo_planta' => 3000]);
        $trauma = Especialidad::create(['nombre' => 'Traumatología', 'sueldo_planta' => 2800]);
        $gineco = Especialidad::create(['nombre' => 'Ginecología', 'sueldo_planta' => 2500]);
        $pediatria = Especialidad::create(['nombre' => 'Pediatría', 'sueldo_planta' => 2000]);

        // reglas de honorarios: el de planta cobra menos porque ya tiene sueldo
        $reglas = [[0, 50, 20], [50, 60, 25], [150, 70, 30], [400, 80, 35]];
        foreach ($reglas as [$umbral, $externo, $planta]) {
            ReglaHonorario::create(['tipo_vinculacion' => 'externo', 'umbral' => $umbral, 'porcentaje' => $externo]);
            ReglaHonorario::create(['tipo_vinculacion' => 'planta', 'umbral' => $umbral, 'porcentaje' => $planta]);
        }

        // descuentos por fidelidad: rentas en los últimos 30 días -> % de descuento
        ReglaDescuento::create(['rentas_minimas' => 5, 'porcentaje' => 5]);
        ReglaDescuento::create(['rentas_minimas' => 10, 'porcentaje' => 10]);
        ReglaDescuento::create(['rentas_minimas' => 15, 'porcentaje' => 15]);

        // recursos de la clínica
        $quirofano = Recurso::create(['nombre' => 'Quirófano', 'tarifa_hora' => 40]);
        $procedimientos = Recurso::create(['nombre' => 'Sala de procedimientos', 'tarifa_hora' => 25]);
        $ecografia = Recurso::create(['nombre' => 'Sala de ecografía', 'tarifa_hora' => 30]);

        // médicos (las cédulas son válidas)
        $carlos = Medico::create([
            'nombre' => 'Carlos Mena', 'cedula' => '1710340652', 'especialidad_id' => $trauma->id,
            'tipo_vinculacion' => 'externo', 'user_id' => User::where('email', 'medico@test.com')->value('id'),
        ]);
        $lucia = Medico::create(['nombre' => 'Lucía Andrade', 'cedula' => '1723456719', 'especialidad_id' => $cardio->id, 'tipo_vinculacion' => 'externo']);
        $andres = Medico::create(['nombre' => 'Andrés Salazar', 'cedula' => '0926687856', 'especialidad_id' => $general->id, 'tipo_vinculacion' => 'externo']);
        $diego = Medico::create(['nombre' => 'Diego Torres', 'cedula' => '1104567894', 'especialidad_id' => $gineco->id, 'tipo_vinculacion' => 'externo']);
        $paola = Medico::create(['nombre' => 'Paola Vélez', 'cedula' => '1801234566', 'especialidad_id' => $pediatria->id, 'tipo_vinculacion' => 'planta']);
        $marcela = Medico::create(['nombre' => 'Marcela Rivas', 'cedula' => '0134567817', 'especialidad_id' => $gineco->id, 'tipo_vinculacion' => 'planta']);

        // llamados del hospital en los últimos 3 meses (cada caso está pensado para la demo)
        // Lucía: cardióloga externa, la llamamos mucho y en cardiología no hay nadie de planta -> contratar, prioridad alta
        $this->llamados($lucia, 30, [
            ['Cirugía cardíaca menor', 1200], ['Cateterismo cardíaco', 900], ['Ecocardiograma con estrés', 650],
            ['Implante de marcapasos', 1100], ['Prueba de esfuerzo', 700],
        ]);
        // Diego: ginecólogo externo, viene seguido, pero ya hay una ginecóloga de planta -> contratar, prioridad normal
        $this->llamados($diego, 27, [
            ['Cesárea', 1000], ['Parto normal', 800], ['Histeroscopia', 600], ['Laparoscopia ginecológica', 1100],
        ]);
        // Andrés: viene mucho pero son consultas baratas -> no conviene contratarlo
        $this->llamados($andres, 36, [
            ['Consulta general', 25], ['Control de presión', 20], ['Certificado médico', 15], ['Curación', 40],
        ]);
        // Carlos: cirugías caras pero viene poco -> no cumple la frecuencia mínima
        $this->llamados($carlos, 12, [
            ['Reducción de fractura', 600], ['Artroscopia', 1500], ['Consulta traumatológica', 60],
        ]);
        // médicas de planta (cobran con las reglas de planta)
        $this->llamados($paola, 15, [['Consulta pediátrica', 40], ['Control de niño sano', 35], ['Vacunación', 20]]);
        $this->llamados($marcela, 15, [['Consulta ginecológica', 50], ['Ecografía obstétrica', 90], ['Papanicolaou', 30]]);

        // solicitudes de médicos que vienen a rentar por su cuenta (en orden de fecha, para que el descuento se calcule bien)
        // Carlos renta el quirófano cada 2 días -> va subiendo de descuento
        for ($dias = 30; $dias >= 0; $dias -= 2) {
            $this->solicitud($carlos, $quirofano, $dias, 2);
        }
        $this->solicitud($lucia, $ecografia, 20, 1);
        $this->solicitud($lucia, $ecografia, 8, 1);
        $this->solicitud($andres, $procedimientos, 15, 1.5);
    }

    // reparte los llamados de un médico en los últimos 3 meses (del día 2 al 87 hacia atrás)
    private function llamados(Medico $medico, int $cantidad, array $servicios): void
    {
        for ($i = 0; $i < $cantidad; $i++) {
            [$servicio, $monto] = $servicios[$i % count($servicios)];
            Atencion::create([
                'medico_id' => $medico->id,
                'fecha_atencion' => now()->subDays(2 + intdiv($i * 86, $cantidad))->toDateString(),
                'servicio' => $servicio,
                'monto_cobrado' => $monto,
            ]);
        }
    }

    // registra una solicitud de recurso calculando su precio con el descuento que le toque
    private function solicitud(Medico $medico, Recurso $recurso, int $hace, float $horas): void
    {
        $uso = new UsoRecurso([
            'medico_id' => $medico->id,
            'recurso_id' => $recurso->id,
            'fecha_uso' => now()->subDays($hace)->toDateString(),
            'horas' => $horas,
        ]);
        $uso->calcularPrecio();
        $uso->save();
    }
}
