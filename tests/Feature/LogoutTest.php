<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    // CA-04.1
    public function test_usuario_autenticado_ve_la_opcion_de_cerrar_sesion(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($user)->get('/privada');

        // Assert
        $respuesta->assertOk()
            ->assertViewIs('privada')
            ->assertSee('Cerrar sesión');
    }

    // CA-04.2 y CA-04.3
    public function test_cerrar_sesion_invalida_la_sesion_y_redirige_al_login(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($user)->post(route('logout'));

        // Assert
        $respuesta->assertRedirect('/login');
        $this->assertGuest();
    }

    // CA-04.4
    public function test_despues_de_cerrar_sesion_no_se_puede_entrar_al_area_privada(): void
    {
        // Arrange
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('logout'));

        // Act
        $respuesta = $this->get('/privada');

        // Assert
        $respuesta->assertRedirect('/login');
    }
}
