<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistroTest extends TestCase
{
    use RefreshDatabase;

    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'name' => 'Ana Pérez',
            'email' => 'ana@correo.com',
            'password' => 'Clave1234',
            'password_confirmation' => 'Clave1234',
        ], $cambios);
    }

    public function test_el_formulario_de_registro_carga(): void
    {
        // Act
        $respuesta = $this->get(route('register'));

        // Assert
        $respuesta->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    // BUG-EXT-03
    public function test_registro_valido_crea_la_cuenta_y_redirige_al_login(): void
    {
        // Arrange
        $datos = $this->datosValidos(['email' => 'Ana@Correo.COM']);

        // Act
        $respuesta = $this->post('/registro', $datos);

        // Assert
        $respuesta->assertRedirect(route('login'));
        $respuesta->assertSessionHas('status', '¡Cuenta creada con éxito! Ya puedes iniciar sesión.');
        $this->assertDatabaseHas('users', ['email' => 'ana@correo.com']);
    }

    // BUG-EXT-03
    public function test_tras_registrarse_el_login_muestra_el_mensaje_de_exito(): void
    {
        // Arrange
        $datos = $this->datosValidos();

        // Act
        $respuesta = $this->followingRedirects()->post('/registro', $datos);

        // Assert
        $respuesta->assertOk()
            ->assertSee('Iniciar sesion')
            ->assertSee('¡Cuenta creada con éxito! Ya puedes iniciar sesión.');
    }

    public function test_la_contrasena_se_guarda_cifrada(): void
    {
        // Arrange
        $datos = $this->datosValidos();

        // Act
        $this->post('/registro', $datos);

        // Assert
        $user = User::where('email', 'ana@correo.com')->firstOrFail();
        $this->assertNotSame('Clave1234', $user->password);
        $this->assertTrue(Hash::check('Clave1234', $user->password));
    }

    public function test_campos_vacios_muestran_errores_y_no_crean_usuario(): void
    {
        // Act
        $respuesta = $this->post('/registro', []);

        // Assert
        $respuesta->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_correo_duplicado_se_rechaza_sin_importar_mayusculas(): void
    {
        // Arrange
        User::factory()->create(['email' => 'ana@correo.com']);

        // Act
        $respuesta = $this->post('/registro', $this->datosValidos(['email' => 'ANA@correo.com']));

        // Assert
        $respuesta->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_correo_sin_punto_en_el_dominio_se_rechaza(): void
    {
        // Arrange
        $datos = $this->datosValidos(['email' => 'ana@correo']);

        // Act
        $respuesta = $this->post('/registro', $datos);

        // Assert
        $respuesta->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 0);
    }

    #[DataProvider('contrasenasInvalidas')]
    public function test_contrasenas_que_no_cumplen_las_reglas_no_crean_usuario(string $clave): void
    {
        // Arrange
        $datos = $this->datosValidos(['password' => $clave, 'password_confirmation' => $clave]);

        // Act
        $respuesta = $this->post('/registro', $datos);

        // Assert
        $respuesta->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public static function contrasenasInvalidas(): array
    {
        return [
            'siete caracteres' => ['Corta1A'],
            'sin mayuscula' => ['sinmayuscula1'],
            'sin minuscula' => ['SINMINUSCULA1'],
            'sin numero' => ['SinNumeros'],
        ];
    }

    public function test_la_confirmacion_debe_coincidir(): void
    {
        // Arrange
        $datos = $this->datosValidos(['password_confirmation' => 'Otra1234']);

        // Act
        $respuesta = $this->post('/registro', $datos);

        // Assert
        $respuesta->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }
}
