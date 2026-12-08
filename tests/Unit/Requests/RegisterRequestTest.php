<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\RegisterRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\PresenceVerifierInterface;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegisterRequestTest extends TestCase
{
    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'name' => 'Ana Pérez',
            'email' => 'ana@correo.com',
            'password' => 'Clave1234',
            'password_confirmation' => 'Clave1234',
        ], $cambios);
    }

    // La regla unique se resuelve con un mock: la prueba no toca la base de datos
    private function validador(array $datos, int $correosRegistrados = 0): \Illuminate\Validation\Validator
    {
        $request = new RegisterRequest;
        $validador = Validator::make($datos, $request->rules(), $request->messages());

        $verificador = Mockery::mock(PresenceVerifierInterface::class);
        $verificador->shouldReceive('getCount')->andReturn($correosRegistrados);
        $validador->setPresenceVerifier($verificador);

        return $validador;
    }

    public function test_datos_validos_pasan_la_validacion(): void
    {
        // Arrange
        $validador = $this->validador($this->datosValidos());

        // Act
        $falla = $validador->fails();

        // Assert
        $this->assertFalse($falla);
    }

    public function test_los_campos_vacios_son_obligatorios(): void
    {
        // Arrange
        $validador = $this->validador([]);

        // Act
        $errores = $validador->errors();

        // Assert
        $this->assertSame('El nombre es obligatorio.', $errores->first('name'));
        $this->assertSame('El correo electrónico es obligatorio.', $errores->first('email'));
        $this->assertSame('La contraseña es obligatoria.', $errores->first('password'));
    }

    public function test_un_correo_ya_registrado_se_rechaza(): void
    {
        // Arrange
        $validador = $this->validador($this->datosValidos(), correosRegistrados: 1);

        // Act
        $errores = $validador->errors();

        // Assert
        $this->assertSame('Este correo electrónico ya está registrado.', $errores->first('email'));
    }

    public function test_un_correo_sin_punto_en_el_dominio_se_rechaza(): void
    {
        // Arrange
        $validador = $this->validador($this->datosValidos(['email' => 'ana@correo']));

        // Act
        $errores = $validador->errors();

        // Assert
        $this->assertSame('El correo electrónico no tiene un formato válido.', $errores->first('email'));
    }

    #[DataProvider('contrasenasInvalidas')]
    public function test_las_contrasenas_que_no_cumplen_las_reglas_se_rechazan(string $clave): void
    {
        // Arrange
        $validador = $this->validador($this->datosValidos([
            'password' => $clave,
            'password_confirmation' => $clave,
        ]));

        // Act
        $errores = $validador->errors();

        // Assert
        $this->assertSame(
            'La contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número.',
            $errores->first('password')
        );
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
        $validador = $this->validador($this->datosValidos(['password_confirmation' => 'Otra1234']));

        // Act
        $errores = $validador->errors();

        // Assert
        $this->assertSame('La contraseña y su confirmación no coinciden.', $errores->first('password'));
    }

    public function test_normaliza_nombre_y_correo_antes_de_validar(): void
    {
        // Arrange
        $request = RegisterRequest::create('/registro', 'POST', [
            'name' => '  Ana Pérez  ',
            'email' => '  Ana@Correo.COM ',
        ]);

        // Act
        (fn () => $this->prepareForValidation())->call($request);

        // Assert
        $this->assertSame('Ana Pérez', $request->input('name'));
        $this->assertSame('ana@correo.com', $request->input('email'));
    }
}
