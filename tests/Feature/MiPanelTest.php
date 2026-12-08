<?php

namespace Tests\Feature;

use App\Models\Medico;
use App\Models\Recurso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// pantallas del médico: cada uno ve y pide solo lo suyo
class MiPanelTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::where('email', 'medico@test.com')->first()); // enlazado a Carlos Mena
    }

    public function test_ve_solo_sus_llamados_con_su_honorario(): void
    {
        $datos = $this->getJson('/api/mi/llamados')->assertOk()->json();
        $carlos = Medico::where('nombre', 'Carlos Mena')->first();

        $this->assertEquals('Carlos Mena', $datos['medico']['nombre']);
        $this->assertCount(12, $datos['llamados']);
        foreach ($datos['llamados'] as $llamado) {
            $this->assertEquals($carlos->id, $llamado['medico_id']);
        }
        // 4 x ($600 -> $480 + $1500 -> $1200 + $60 -> $36)
        $this->assertEquals(6864, $datos['resumen']['honorario_total']);
    }

    public function test_ve_su_fidelidad_y_sus_rentas(): void
    {
        $datos = $this->getJson('/api/mi/rentas')->assertOk()->json();

        $this->assertEquals(16, $datos['fidelidad']['rentas_30_dias']);
        $this->assertEquals(15, $datos['fidelidad']['descuento_proxima']);
        $this->assertNull($datos['fidelidad']['siguiente_nivel']); // ya está en el máximo
        $this->assertCount(16, $datos['rentas']);
    }

    public function test_pide_una_renta_y_queda_a_su_nombre_aunque_mande_otro_medico(): void
    {
        $lucia = Medico::where('nombre', 'Lucía Andrade')->first();
        $carlos = Medico::where('nombre', 'Carlos Mena')->first();

        $this->postJson('/api/mi/rentas', [
            'medico_id' => $lucia->id, // intento de pedir a nombre de otra: se ignora
            'recurso_id' => Recurso::where('nombre', 'Quirófano')->first()->id,
            'fecha_uso' => now()->toDateString(),
            'horas' => 2,
        ])->assertCreated()->assertJson(['medico_id' => $carlos->id, 'precio_base' => 80, 'descuento' => 15, 'precio_final' => 68]);
    }

    public function test_no_puede_pedir_una_renta_en_fecha_pasada(): void
    {
        $this->postJson('/api/mi/rentas', [
            'recurso_id' => Recurso::first()->id,
            'fecha_uso' => now()->subDay()->toDateString(),
            'horas' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('fecha_uso');
    }

    public function test_medico_de_planta_no_pide_rentas(): void
    {
        $usuario = User::create(['name' => 'Paola', 'email' => 'paola@test.com', 'password' => '1234', 'role' => 'medico']);
        Medico::where('nombre', 'Paola Vélez')->update(['user_id' => $usuario->id]);

        $this->actingAs($usuario)->postJson('/api/mi/rentas', [
            'recurso_id' => Recurso::first()->id, 'fecha_uso' => now()->toDateString(), 'horas' => 1,
        ])->assertStatus(422);
    }

    public function test_usuario_medico_sin_medico_enlazado_recibe_404(): void
    {
        $usuario = User::create(['name' => 'Suelto', 'email' => 'suelto@test.com', 'password' => '1234', 'role' => 'medico']);

        $this->actingAs($usuario)->getJson('/api/mi/llamados')->assertStatus(404);
    }
}
