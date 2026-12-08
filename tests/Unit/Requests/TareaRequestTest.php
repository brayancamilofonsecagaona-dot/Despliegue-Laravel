<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\TareaRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TareaRequestTest extends TestCase
{
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'titulo' => 'Entregar informe',
            'descripcion' => 'Informe final del sprint',
            'estado' => 'pendiente',
            'fecha_inicio' => '2026-12-10',
            'fecha_limite' => '2026-12-12',
        ], $cambios);
    }

    private function validador(array $datos): \Illuminate\Validation\Validator
    {
        $request = new TareaRequest;

        return Validator::make($datos, $request->rules(), $request->messages());
    }

    public function test_datos_validos_pasan_la_validacion(): void
    {
        // Arrange
        $validador = $this->validador($this->datos());

        // Act
        $falla = $validador->fails();

        // Assert
        $this->assertFalse($falla);
    }

    public function test_nombre_y_fechas_son_obligatorios(): void
    {
        // Arrange
        $validador = $this->validador($this->datos(['titulo' => null, 'fecha_inicio' => null, 'fecha_limite' => null]));

        // Act
        $errores = $validador->errors();

        // Assert
        $this->assertSame('El nombre de la tarea es obligatorio.', $errores->first('titulo'));
        $this->assertSame('La fecha de inicio es obligatoria.', $errores->first('fecha_inicio'));
        $this->assertSame('La fecha de fin es obligatoria.', $errores->first('fecha_limite'));
    }

    #[DataProvider('limitesDelNombre')]
    public function test_valores_limite_del_nombre(int $largo, bool $esValido): void
    {
        // Arrange
        $validador = $this->validador($this->datos(['titulo' => str_repeat('a', $largo)]));

        // Act
        $pasa = $validador->passes();

        // Assert
        $this->assertSame($esValido, $pasa);
    }

    public static function limitesDelNombre(): array
    {
        return [
            '255 caracteres' => [255, true],
            '256 caracteres' => [256, false],
        ];
    }

    public function test_la_descripcion_es_opcional(): void
    {
        // Arrange
        $validador = $this->validador($this->datos(['descripcion' => null]));

        // Act
        $falla = $validador->fails();

        // Assert
        $this->assertFalse($falla);
    }

    public function test_la_descripcion_no_puede_superar_1000_caracteres(): void
    {
        // Arrange
        $validador = $this->validador($this->datos(['descripcion' => str_repeat('a', 1001)]));

        // Act
        $errores = $validador->errors();

        // Assert
        $this->assertSame('La descripción no puede superar 1000 caracteres.', $errores->first('descripcion'));
    }

    #[DataProvider('estados')]
    public function test_solo_se_aceptan_los_estados_permitidos(string $estado, bool $esValido): void
    {
        // Arrange
        $validador = $this->validador($this->datos(['estado' => $estado]));

        // Act
        $pasa = $validador->passes();

        // Assert
        $this->assertSame($esValido, $pasa);
    }

    public static function estados(): array
    {
        return [
            'pendiente' => ['pendiente', true],
            'en progreso' => ['en_progreso', true],
            'completada' => ['completada', true],
            'cancelada' => ['cancelada', false],
        ];
    }

    public function test_la_fecha_de_fin_no_puede_ser_anterior_al_inicio(): void
    {
        // Arrange
        $validador = $this->validador($this->datos(['fecha_inicio' => '2026-12-12', 'fecha_limite' => '2026-12-10']));

        // Act
        $errores = $validador->errors();

        // Assert
        $this->assertSame('La fecha de fin no puede ser anterior a la fecha de inicio.', $errores->first('fecha_limite'));
    }

    public function test_la_fecha_de_fin_puede_ser_igual_al_inicio(): void
    {
        // Arrange
        $validador = $this->validador($this->datos(['fecha_inicio' => '2026-12-10', 'fecha_limite' => '2026-12-10']));

        // Act
        $falla = $validador->fails();

        // Assert
        $this->assertFalse($falla);
    }

    public function test_una_fecha_que_no_es_fecha_se_rechaza(): void
    {
        // Arrange
        $validador = $this->validador($this->datos(['fecha_limite' => 'no-es-fecha']));

        // Act
        $errores = $validador->errors();

        // Assert
        $this->assertSame('La fecha de fin no es válida.', $errores->first('fecha_limite'));
    }

    // Regresión BUG-EXT-02
    public function test_los_campos_enviados_como_arreglo_se_descartan(): void
    {
        // Arrange
        $request = TareaRequest::create('/tareas', 'POST', $this->datos([
            'descripcion' => ['x'],
            'fecha_inicio' => ['x'],
        ]));

        // Act
        (fn () => $this->prepareForValidation())->call($request);

        // Assert
        $this->assertNull($request->input('descripcion'));
        $this->assertNull($request->input('fecha_inicio'));
        $this->assertSame('Entregar informe', $request->input('titulo'));
    }
}
