<?php

namespace Tests\Unit;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserSecurityTest extends TestCase
{
    // CP-08 (CA-01.7)
    public function test_la_contrasena_se_almacena_con_hashing_seguro(): void
    {
        // Arrange
        $clave = 'Abcd1234';

        // Act
        $user = new User(['password' => $clave]);

        // Assert
        $this->assertNotSame($clave, $user->password);
        $this->assertTrue(Hash::check($clave, $user->password));
    }

    // CP-05 y CP-06 (CA-01.4)
    #[DataProvider('valoresLimite')]
    public function test_valores_limite_de_la_contrasena(string $clave, bool $esValida): void
    {
        // Arrange
        $reglas = ['password' => (new RegisterRequest)->rules()['password']];
        $validador = Validator::make(['password' => $clave, 'password_confirmation' => $clave], $reglas);

        // Act
        $pasa = $validador->passes();

        // Assert
        $this->assertSame($esValida, $pasa);
    }

    public static function valoresLimite(): array
    {
        return [
            'cp-05: 7 caracteres' => ['Abc1234', false],
            'cp-06: 8 caracteres' => ['Bbcd1234', true],
        ];
    }
}
