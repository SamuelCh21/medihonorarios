<?php

namespace Tests\Feature;

use App\Models\Medico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// cada rol entra solo a lo suyo: 200 donde le toca, 403 donde no, 401 sin sesión
class PermisosTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true; // usa los datos del seeder (los mismos de la demo)

    private function usuario(string $email): User
    {
        return User::where('email', $email)->first();
    }

    public function test_login_correcto_e_incorrecto(): void
    {
        $this->postJson('/auth/login', ['email' => 'admin@test.com', 'password' => '1234'])->assertOk();
        $this->postJson('/auth/login', ['email' => 'admin@test.com', 'password' => 'mala'])->assertStatus(401);
    }

    public function test_sin_sesion_no_entra_a_nada(): void
    {
        $this->getJson('/api/contrataciones')->assertStatus(401);
        $this->getJson('/api/medicos')->assertStatus(401);
        $this->getJson('/api/mi/llamados')->assertStatus(401);
    }

    public function test_admin_entra_a_todo_menos_a_las_pantallas_del_medico(): void
    {
        $this->actingAs($this->usuario('admin@test.com'));

        foreach (['/api/contrataciones', '/api/fidelidad', '/api/estadisticas', '/api/medicos', '/api/usuarios', '/api/parametros', '/api/reglas-descuento'] as $ruta) {
            $this->getJson($ruta)->assertOk();
        }
        $this->getJson('/api/mi/llamados')->assertStatus(403);
    }

    public function test_gerencia_solo_ve_el_core_y_no_cambia_nada(): void
    {
        $this->actingAs($this->usuario('gerencia@test.com'));

        // puede ver
        foreach (['/api/contrataciones', '/api/fidelidad', '/api/estadisticas', '/api/reglas-descuento'] as $ruta) {
            $this->getJson($ruta)->assertOk();
        }

        // no puede administrar ni pasar a nadie a planta
        $lucia = Medico::where('nombre', 'Lucía Andrade')->first();
        $this->getJson('/api/medicos')->assertStatus(403);
        $this->getJson('/api/parametros')->assertStatus(403);
        $this->putJson('/api/parametros', [])->assertStatus(403);
        $this->postJson('/api/reglas-descuento', [])->assertStatus(403);
        $this->postJson("/api/contrataciones/{$lucia->id}/contratar")->assertStatus(403);
        $this->getJson('/api/mi/llamados')->assertStatus(403);

        // y Lucía sigue siendo externa
        $this->assertEquals('externo', $lucia->fresh()->tipo_vinculacion);
    }

    public function test_medico_solo_entra_a_sus_pantallas(): void
    {
        $this->actingAs($this->usuario('medico@test.com'));

        $this->getJson('/api/mi/llamados')->assertOk();
        $this->getJson('/api/mi/rentas')->assertOk();

        foreach (['/api/contrataciones', '/api/fidelidad', '/api/estadisticas', '/api/medicos', '/api/usos-recurso'] as $ruta) {
            $this->getJson($ruta)->assertStatus(403);
        }
    }
}
