<?php

namespace Tests\Feature;

use App\Models\Tarea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TareaCrudTest extends TestCase
{
    use RefreshDatabase;

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'titulo' => 'Estudiar pruebas',
            'descripcion' => 'Repasar PHPUnit',
            'estado' => 'pendiente',
            'fecha_inicio' => '2026-11-20',
            'fecha_limite' => '2026-12-01',
        ], $cambios);
    }

    #[DataProvider('rutasProtegidas')]
    public function test_visitante_es_redirigido_al_login(string $metodo, string $ruta): void
    {
        // Arrange
        $tarea = Tarea::factory()->create();

        // Act
        $respuesta = $this->call($metodo, route($ruta, ['tarea' => $tarea]), $this->datos());

        // Assert
        $respuesta->assertRedirect('/login');
    }

    public static function rutasProtegidas(): array
    {
        return [
            'listado' => ['GET', 'tareas.index'],
            'formulario de creacion' => ['GET', 'tareas.create'],
            'guardar' => ['POST', 'tareas.store'],
            'consultar' => ['GET', 'tareas.show'],
            'formulario de edicion' => ['GET', 'tareas.edit'],
            'actualizar' => ['PUT', 'tareas.update'],
            'eliminar' => ['DELETE', 'tareas.destroy'],
        ];
    }

    public function test_el_listado_muestra_solo_las_tareas_del_usuario(): void
    {
        // Arrange
        $yo = User::factory()->create();
        Tarea::factory()->for($yo)->create(['titulo' => 'Mi tarea']);
        Tarea::factory()->create(['titulo' => 'Tarea ajena']);

        // Act
        $respuesta = $this->actingAs($yo)->get(route('tareas.index'));

        // Assert
        $respuesta->assertOk()
            ->assertSee('Mi tarea')
            ->assertDontSee('Tarea ajena');
    }

    public function test_el_listado_vacio_muestra_un_mensaje(): void
    {
        // Arrange
        $yo = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($yo)->get(route('tareas.index'));

        // Assert
        $respuesta->assertOk()->assertSee('Aún no tienes tareas.');
    }

    public function test_el_formulario_de_creacion_carga(): void
    {
        // Arrange
        $yo = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($yo)->get(route('tareas.create'));

        // Assert
        $respuesta->assertOk()->assertSee('name="titulo"', false);
    }

    public function test_crear_una_tarea_valida(): void
    {
        // Arrange
        $yo = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($yo)->post(route('tareas.store'), $this->datos());

        // Assert
        $respuesta->assertRedirect(route('tareas.index'))->assertSessionHas('status');
        $this->assertDatabaseHas('tareas', [
            'user_id' => $yo->id,
            'titulo' => 'Estudiar pruebas',
            'estado' => 'pendiente',
        ]);
    }

    // Regresión BUG-EXT-02
    public function test_un_campo_enviado_como_arreglo_no_rompe_el_formulario(): void
    {
        // Arrange
        $yo = User::factory()->create();
        $datos = $this->datos(['titulo' => ['x'], 'descripcion' => ['x'], 'fecha_inicio' => ['x']]);

        // Act
        $respuesta = $this->actingAs($yo)
            ->from(route('tareas.create'))
            ->followingRedirects()
            ->post(route('tareas.store'), $datos);

        // Assert
        $respuesta->assertOk()
            ->assertSee('El nombre de la tarea es obligatorio.')
            ->assertSee('La fecha de inicio es obligatoria.');
        $this->assertDatabaseCount('tareas', 0);
    }

    public function test_no_se_puede_crear_una_tarea_a_nombre_de_otro_usuario(): void
    {
        // Arrange
        $yo = User::factory()->create();
        $otro = User::factory()->create();

        // Act
        $this->actingAs($yo)->post(route('tareas.store'), $this->datos(['user_id' => $otro->id]));

        // Assert
        $this->assertDatabaseHas('tareas', ['titulo' => 'Estudiar pruebas', 'user_id' => $yo->id]);
        $this->assertDatabaseCount('tareas', 1);
    }

    #[DataProvider('datosInvalidos')]
    public function test_datos_invalidos_no_crean_la_tarea(array $cambios, string $campo): void
    {
        // Arrange
        $yo = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($yo)->post(route('tareas.store'), $this->datos($cambios));

        // Assert
        $respuesta->assertSessionHasErrors($campo);
        $this->assertDatabaseCount('tareas', 0);
    }

    public static function datosInvalidos(): array
    {
        return [
            'titulo vacio' => [['titulo' => ''], 'titulo'],
            'titulo de 256 caracteres' => [['titulo' => str_repeat('a', 256)], 'titulo'],
            'estado inventado' => [['estado' => 'inventado'], 'estado'],
            'fecha que no es fecha' => [['fecha_limite' => 'no-es-fecha'], 'fecha_limite'],
            'sin fecha de inicio' => [['fecha_inicio' => null], 'fecha_inicio'],
            'sin fecha de fin' => [['fecha_limite' => null], 'fecha_limite'],
        ];
    }

    public function test_la_descripcion_es_opcional(): void
    {
        // Arrange
        $yo = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($yo)->post(route('tareas.store'), $this->datos(['descripcion' => null]));

        // Assert
        $respuesta->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tareas', 1);
    }

    public function test_editar_muestra_el_formulario_con_los_datos(): void
    {
        // Arrange
        $yo = User::factory()->create();
        $tarea = Tarea::factory()->for($yo)->create(['titulo' => 'Titulo guardado']);

        // Act
        $respuesta = $this->actingAs($yo)->get(route('tareas.edit', $tarea));

        // Assert
        $respuesta->assertOk()->assertSee('Titulo guardado');
    }

    public function test_actualizar_una_tarea_propia(): void
    {
        // Arrange
        $yo = User::factory()->create();
        $tarea = Tarea::factory()->for($yo)->create();

        // Act
        $respuesta = $this->actingAs($yo)->put(
            route('tareas.update', $tarea),
            $this->datos(['titulo' => 'Nuevo titulo', 'estado' => 'completada'])
        );

        // Assert
        $respuesta->assertRedirect(route('tareas.index'));
        $this->assertDatabaseHas('tareas', ['id' => $tarea->id, 'titulo' => 'Nuevo titulo', 'estado' => 'completada']);
    }

    public function test_actualizar_con_datos_invalidos_no_cambia_la_tarea(): void
    {
        // Arrange
        $yo = User::factory()->create();
        $tarea = Tarea::factory()->for($yo)->create(['titulo' => 'Original']);

        // Act
        $respuesta = $this->actingAs($yo)->put(route('tareas.update', $tarea), $this->datos(['titulo' => '']));

        // Assert
        $respuesta->assertSessionHasErrors('titulo');
        $this->assertDatabaseHas('tareas', ['id' => $tarea->id, 'titulo' => 'Original']);
    }

    public function test_eliminar_una_tarea_propia(): void
    {
        // Arrange
        $yo = User::factory()->create();
        $tarea = Tarea::factory()->for($yo)->create();

        // Act
        $respuesta = $this->actingAs($yo)->delete(route('tareas.destroy', $tarea));

        // Assert
        $respuesta->assertRedirect(route('tareas.index'));
        $this->assertDatabaseMissing('tareas', ['id' => $tarea->id]);
    }

    public function test_no_se_puede_editar_la_tarea_de_otro_usuario(): void
    {
        // Arrange
        $tarea = Tarea::factory()->create();
        $intruso = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($intruso)->get(route('tareas.edit', $tarea));

        // Assert
        $respuesta->assertForbidden();
    }

    public function test_no_se_puede_actualizar_la_tarea_de_otro_usuario(): void
    {
        // Arrange
        $tarea = Tarea::factory()->create(['titulo' => 'Original']);
        $intruso = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($intruso)->put(route('tareas.update', $tarea), $this->datos(['titulo' => 'Hackeada']));

        // Assert
        $respuesta->assertForbidden();
        $this->assertDatabaseHas('tareas', ['id' => $tarea->id, 'titulo' => 'Original']);
    }

    public function test_no_se_puede_eliminar_la_tarea_de_otro_usuario(): void
    {
        // Arrange
        $tarea = Tarea::factory()->create();
        $intruso = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($intruso)->delete(route('tareas.destroy', $tarea));

        // Assert
        $respuesta->assertForbidden();
        $this->assertDatabaseHas('tareas', ['id' => $tarea->id]);
    }

    public function test_al_eliminar_un_usuario_se_eliminan_sus_tareas(): void
    {
        // Arrange
        $yo = User::factory()->create();
        Tarea::factory()->for($yo)->count(2)->create();

        // Act
        $yo->delete();

        // Assert
        $this->assertDatabaseCount('tareas', 0);
    }
}
