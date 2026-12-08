<?php

namespace Tests\Unit\Models;

use App\Models\Tarea;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\TestCase;

class TareaTest extends TestCase
{
    public function test_user_id_no_se_puede_asignar_masivamente(): void
    {
        // Arrange
        $datos = ['titulo' => 'Mi tarea', 'user_id' => 99];

        // Act
        $tarea = new Tarea($datos);

        // Assert
        $this->assertSame('Mi tarea', $tarea->titulo);
        $this->assertNull($tarea->user_id);
    }

    public function test_las_fechas_se_convierten_a_objetos_de_fecha(): void
    {
        // Arrange
        $datos = ['fecha_inicio' => '2026-12-10', 'fecha_limite' => '2026-12-12'];

        // Act
        $tarea = new Tarea($datos);

        // Assert
        $this->assertInstanceOf(CarbonInterface::class, $tarea->fecha_inicio);
        $this->assertSame('2026-12-10', $tarea->fecha_inicio->toDateString());
        $this->assertSame('2026-12-12', $tarea->fecha_limite->toDateString());
    }

    public function test_los_estados_permitidos_son_tres(): void
    {
        // Act
        $estados = array_keys(Tarea::ESTADOS);

        // Assert
        $this->assertSame(['pendiente', 'en_progreso', 'completada'], $estados);
    }

    public function test_una_tarea_pertenece_a_un_usuario(): void
    {
        // Arrange
        $tarea = new Tarea;

        // Act
        $relacion = $tarea->user();

        // Assert
        $this->assertInstanceOf(BelongsTo::class, $relacion);
        $this->assertInstanceOf(User::class, $relacion->getRelated());
        $this->assertSame('user_id', $relacion->getForeignKeyName());
    }
}
