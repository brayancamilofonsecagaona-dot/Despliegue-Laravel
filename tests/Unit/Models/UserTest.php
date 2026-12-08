<?php

namespace Tests\Unit\Models;

use App\Models\Tarea;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class UserTest extends TestCase
{
    public function test_la_contrasena_y_el_token_no_se_exponen_al_serializar(): void
    {
        // Arrange
        $user = new User(['name' => 'Ana', 'email' => 'ana@test.local', 'password' => 'Clave1234']);
        $user->remember_token = 'token-recordar';

        // Act
        $datos = $user->toArray();

        // Assert
        $this->assertArrayHasKey('email', $datos);
        $this->assertArrayNotHasKey('password', $datos);
        $this->assertArrayNotHasKey('remember_token', $datos);
    }

    public function test_un_usuario_tiene_muchas_tareas(): void
    {
        // Arrange
        $user = new User;

        // Act
        $relacion = $user->tareas();

        // Assert
        $this->assertInstanceOf(HasMany::class, $relacion);
        $this->assertInstanceOf(Tarea::class, $relacion->getRelated());
        $this->assertSame('user_id', $relacion->getForeignKeyName());
    }
}
