<?php

namespace Tests\Feature;

use App\Models\Medico;
use App\Models\Recurso;
use App\Models\ReglaHonorario;
use App\Models\User;
use App\Models\UsoRecurso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// el core de decisiones da los valores de control del README
class CoreTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::where('email', 'admin@test.com')->first());
    }

    public function test_honorario_usa_la_regla_del_tipo_y_del_monto(): void
    {
        $reglas = ReglaHonorario::orderByDesc('umbral')->get();

        $this->assertEquals(480, ReglaHonorario::honorario($reglas, 'externo', 600)); // desde $400 -> 80 %
        $this->assertEquals(210, ReglaHonorario::honorario($reglas, 'planta', 600));  // desde $400 -> 35 %
        $this->assertEquals(36, ReglaHonorario::honorario($reglas, 'externo', 60));   // desde $50  -> 60 %
        $this->assertEquals(20, ReglaHonorario::honorario($reglas, 'externo', 40));   // desde $0   -> 50 %
    }

    public function test_contrataciones_da_los_valores_de_control(): void
    {
        $medicos = collect($this->getJson('/api/contrataciones')->assertOk()->json('medicos'))->keyBy('nombre');

        $lucia = $medicos['Lucía Andrade'];
        $this->assertEquals([10, 7280, 6185, 1095, 'contratar', 'alta'],
            [$lucia['llamados_mes'], $lucia['costo_externo'], $lucia['costo_planta'], $lucia['ahorro'], $lucia['decision'], $lucia['prioridad']]);

        $diego = $medicos['Diego Torres'];
        $this->assertEquals([9, 6240, 5230, 1010, 'contratar', 'normal'],
            [$diego['llamados_mes'], $diego['costo_externo'], $diego['costo_planta'], $diego['ahorro'], $diego['decision'], $diego['prioridad']]);

        $this->assertEquals('no_conviene', $medicos['Andrés Salazar']['decision']);
        $this->assertEquals('viene_poco', $medicos['Carlos Mena']['decision']);

        // solo se analizan externos: las dos médicas de planta no salen
        $this->assertCount(4, $medicos);
    }

    public function test_admin_pasa_a_planta_y_no_se_puede_dos_veces(): void
    {
        $lucia = Medico::where('nombre', 'Lucía Andrade')->first();

        $this->postJson("/api/contrataciones/{$lucia->id}/contratar")->assertOk();
        $this->assertEquals('planta', $lucia->fresh()->tipo_vinculacion);

        $this->postJson("/api/contrataciones/{$lucia->id}/contratar")->assertStatus(409);

        // ya no sale en el análisis de externos
        $nombres = collect($this->getJson('/api/contrataciones')->json('medicos'))->pluck('nombre');
        $this->assertNotContains('Lucía Andrade', $nombres);
    }

    public function test_descuento_segun_rentas_en_30_dias(): void
    {
        $this->assertEquals(0, UsoRecurso::descuentoPara(4));
        $this->assertEquals(5, UsoRecurso::descuentoPara(5));
        $this->assertEquals(10, UsoRecurso::descuentoPara(14));
        $this->assertEquals(15, UsoRecurso::descuentoPara(20));
    }

    public function test_nueva_solicitud_aplica_el_descuento_solo(): void
    {
        $carlos = Medico::where('nombre', 'Carlos Mena')->first();
        $quirofano = Recurso::where('nombre', 'Quirófano')->first();

        // Carlos rentó 16 veces en los últimos 30 días -> 15 %: 2 h x $40 = $80 -> $68
        $this->postJson('/api/usos-recurso', [
            'medico_id' => $carlos->id, 'recurso_id' => $quirofano->id,
            'fecha_uso' => now()->toDateString(), 'horas' => 2,
        ])->assertCreated()->assertJson(['precio_base' => 80, 'descuento' => 15, 'precio_final' => 68]);
    }

    public function test_no_se_cobra_renta_a_un_medico_de_planta(): void
    {
        $paola = Medico::where('nombre', 'Paola Vélez')->first();

        $this->postJson('/api/usos-recurso', [
            'medico_id' => $paola->id, 'recurso_id' => Recurso::first()->id,
            'fecha_uso' => now()->toDateString(), 'horas' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('medico_id');
    }

    public function test_cedula_invalida_se_rechaza_en_el_servidor(): void
    {
        $this->postJson('/api/medicos', [
            'nombre' => 'Prueba', 'cedula' => '1234567890',
            'especialidad_id' => 1, 'tipo_vinculacion' => 'externo',
        ])->assertStatus(422)->assertJsonValidationErrors('cedula');
    }

    public function test_estadisticas_suman_lo_del_periodo(): void
    {
        $datos = $this->getJson('/api/estadisticas?meses=12')->assertOk()->json();

        // con 12 meses entran todos los datos del seeder
        $this->assertEquals(135, $datos['resumen']['llamados']);
        $this->assertEquals(19, $datos['resumen']['rentas']);
        $this->assertCount(12, $datos['por_mes']);
        $this->assertEquals('Andrés Salazar', $datos['rankings']['llamados'][0]['nombre']); // 36 llamados
        $this->assertEquals('Carlos Mena', $datos['rankings']['rentas'][0]['nombre']);      // 16 rentas
    }
}
