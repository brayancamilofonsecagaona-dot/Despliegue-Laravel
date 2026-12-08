<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        return User::factory()->create([
            'email' => 'ana@test.local',
            'password' => 'Password123',
        ]);
    }

    private function intentosFallidos(int $veces): void
    {
        for ($i = 0; $i < $veces; $i++) {
            $this->post('/login', ['email' => 'ana@test.local', 'password' => 'ClaveErronea999']);
        }
    }

    // CA-02.1
    public function test_el_formulario_de_login_carga_correctamente(): void
    {
        // Act
        $respuesta = $this->get('/login');

        // Assert
        $respuesta->assertOk()
            ->assertSee('Correo electrónico')
            ->assertSee('Contraseña');
    }

    // CA-02.6
    public function test_visitante_no_autenticado_es_redirigido_al_login(): void
    {
        // Act
        $respuesta = $this->get('/privada');

        // Assert
        $respuesta->assertRedirect('/login');
    }

    // CA-02.4
    public function test_no_permite_iniciar_sesion_con_campos_vacios(): void
    {
        // Act
        $respuesta = $this->post('/login', ['email' => '', 'password' => '']);

        // Assert
        $respuesta->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    // CA-02.3
    public function test_credenciales_incorrectas_muestran_error_generico(): void
    {
        // Arrange
        $this->usuario();

        // Act
        $respuesta = $this->post('/login', ['email' => 'ana@test.local', 'password' => 'ClaveErronea999']);

        // Assert
        $respuesta->assertSessionHasErrors('credenciales');
        $this->assertGuest();
    }

    // CA-02.2 y CA-02.5
    public function test_usuario_puede_iniciar_sesion_y_es_redirigido_a_area_privada(): void
    {
        // Arrange
        $user = $this->usuario();

        // Act
        $respuesta = $this->post('/login', ['email' => 'ana@test.local', 'password' => 'Password123']);

        // Assert
        $respuesta->assertRedirect('/privada');
        $this->assertAuthenticatedAs($user);
    }

    // HU-05
    public function test_cada_intento_fallido_indica_los_intentos_restantes(): void
    {
        // Arrange
        $this->usuario();

        // Act
        $respuesta = $this->post('/login', ['email' => 'ana@test.local', 'password' => 'ClaveErronea999']);

        // Assert
        $respuesta->assertSessionHasErrors([
            'credenciales' => 'Correo o contraseña incorrectos. Te quedan 4 intentos antes del bloqueo temporal.',
        ]);
    }

    // HU-05 (CA-05.1 y CA-05.2)
    public function test_el_quinto_intento_fallido_bloquea_la_cuenta(): void
    {
        // Arrange
        $this->usuario();
        $this->intentosFallidos(4);

        // Act
        $respuesta = $this->post('/login', ['email' => 'ana@test.local', 'password' => 'ClaveErronea999']);

        // Assert
        $respuesta->assertSessionHasErrors([
            'credenciales' => 'Correo o contraseña incorrectos. Tu cuenta ha sido bloqueada temporalmente por 15 minutos.',
        ]);
    }

    // HU-05 (CA-05.3)
    public function test_con_la_cuenta_bloqueada_ni_la_clave_correcta_permite_entrar(): void
    {
        // Arrange
        $this->usuario();
        $this->intentosFallidos(5);

        // Act
        $respuesta = $this->post('/login', ['email' => 'ana@test.local', 'password' => 'Password123']);

        // Assert
        $respuesta->assertSessionHasErrors('credenciales');
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('credenciales'));
        $this->assertGuest();
    }

    // HU-05 (CA-05.4)
    public function test_el_bloqueo_se_levanta_pasados_15_minutos(): void
    {
        // Arrange
        $user = $this->usuario();
        $this->intentosFallidos(5);
        $this->travel(16)->minutes();

        // Act
        $respuesta = $this->post('/login', ['email' => 'ana@test.local', 'password' => 'Password123']);

        // Assert
        $respuesta->assertRedirect('/privada');
        $this->assertAuthenticatedAs($user);
    }

    // HU-05 (CA-05.5)
    public function test_un_inicio_de_sesion_exitoso_reinicia_el_contador(): void
    {
        // Arrange
        $this->usuario();
        $this->intentosFallidos(4);
        $this->post('/login', ['email' => 'ana@test.local', 'password' => 'Password123']);

        // Act
        $respuesta = $this->post('/login', ['email' => 'ana@test.local', 'password' => 'ClaveErronea999']);

        // Assert
        $respuesta->assertSessionHasErrors([
            'credenciales' => 'Correo o contraseña incorrectos. Te quedan 4 intentos antes del bloqueo temporal.',
        ]);
    }
}
