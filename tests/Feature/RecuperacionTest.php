<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RecuperacionTest extends TestCase
{
    use RefreshDatabase;

    private const MENSAJE_GENERICO = 'Si el correo electrónico coincide con una cuenta registrada, recibirás un enlace para restablecer tu contraseña.';

    private function usuario(): User
    {
        return User::factory()->create(['email' => 'ana@test.local', 'password' => 'ClaveVieja1']);
    }

    private function tokenGuardado(string $email, int $minutosAtras = 0): string
    {
        $token = 'token-de-prueba';

        DB::table('password_reset_tokens')->insert([
            'email' => $email,
            'token' => Hash::make($token),
            'created_at' => now()->subMinutes($minutosAtras),
        ]);

        return $token;
    }

    private function nuevaClave(string $token, string $clave = 'ClaveNueva1'): array
    {
        return [
            'token' => $token,
            'email' => 'ana@test.local',
            'password' => $clave,
            'password_confirmation' => $clave,
        ];
    }

    // CA-03.1
    public function test_la_vista_de_recuperacion_carga(): void
    {
        // Act
        $respuesta = $this->get(route('password.request'));

        // Assert
        $respuesta->assertOk()->assertViewIs('recuperacion');
    }

    // CP-15
    public function test_un_correo_registrado_recibe_el_enlace_con_el_token(): void
    {
        // Arrange
        Mail::fake();
        $this->usuario();

        // Act
        $respuesta = $this->post(route('password.email'), ['email' => 'ana@test.local']);

        // Assert
        $respuesta->assertSessionHas('status', self::MENSAJE_GENERICO);
        Mail::assertSent(ResetPasswordMail::class, fn ($correo) => $correo->hasTo('ana@test.local')
            && str_contains($correo->link, '/reset-password/'));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'ana@test.local']);
    }

    // CP-15
    public function test_el_token_se_guarda_cifrado(): void
    {
        // Arrange
        Mail::fake();
        $this->usuario();

        // Act
        $this->post(route('password.email'), ['email' => 'ana@test.local']);

        // Assert
        $enlace = Mail::sent(ResetPasswordMail::class)->first()->link;
        $token = basename(parse_url($enlace, PHP_URL_PATH));
        $guardado = DB::table('password_reset_tokens')->where('email', 'ana@test.local')->value('token');
        $this->assertNotSame($token, $guardado);
        $this->assertTrue(Hash::check($token, $guardado));
    }

    // CP-16
    public function test_un_correo_no_registrado_recibe_el_mismo_mensaje_y_no_se_envia_nada(): void
    {
        // Arrange
        Mail::fake();

        // Act
        $respuesta = $this->post(route('password.email'), ['email' => 'nadie@test.local']);

        // Assert
        $respuesta->assertSessionHas('status', self::MENSAJE_GENERICO);
        Mail::assertNothingSent();
    }

    public function test_un_token_valido_actualiza_la_contrasena_y_redirige_al_login(): void
    {
        // Arrange
        $user = $this->usuario();
        $token = $this->tokenGuardado($user->email);

        // Act
        $respuesta = $this->post(route('password.update'), $this->nuevaClave($token));

        // Assert
        $respuesta->assertRedirect('/login');
        $this->assertTrue(Hash::check('ClaveNueva1', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    // CP-17
    public function test_un_enlace_de_mas_de_30_minutos_ya_no_sirve(): void
    {
        // Arrange
        $user = $this->usuario();
        $token = $this->tokenGuardado($user->email, minutosAtras: 31);

        // Act
        $respuesta = $this->post(route('password.update'), $this->nuevaClave($token));

        // Assert
        $respuesta->assertSessionHasErrors(['email' => 'El enlace de recuperación es inválido o ha expirado (límite de 30 minutos).']);
        $this->assertTrue(Hash::check('ClaveVieja1', $user->fresh()->password));
    }

    // CP-18
    public function test_una_contrasena_sin_complejidad_se_rechaza(): void
    {
        // Arrange
        $user = $this->usuario();
        $token = $this->tokenGuardado($user->email);

        // Act
        $respuesta = $this->post(route('password.update'), $this->nuevaClave($token, 'sencilla'));

        // Assert
        $respuesta->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('ClaveVieja1', $user->fresh()->password));
    }

    // CP-19
    public function test_un_token_ya_usado_no_se_puede_reutilizar(): void
    {
        // Arrange
        $user = $this->usuario();
        $token = $this->tokenGuardado($user->email);
        $this->post(route('password.update'), $this->nuevaClave($token));

        // Act
        $respuesta = $this->post(route('password.update'), $this->nuevaClave($token, 'OtraClave2'));

        // Assert
        $respuesta->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('ClaveNueva1', $user->fresh()->password));
    }

    // CP-20
    public function test_tras_restablecer_la_contrasena_anterior_ya_no_funciona(): void
    {
        // Arrange
        $user = $this->usuario();
        $token = $this->tokenGuardado($user->email);
        $this->post(route('password.update'), $this->nuevaClave($token));

        // Act
        $respuesta = $this->post('/login', ['email' => 'ana@test.local', 'password' => 'ClaveVieja1']);

        // Assert
        $respuesta->assertSessionHasErrors('credenciales');
        $this->assertGuest();
    }
}
