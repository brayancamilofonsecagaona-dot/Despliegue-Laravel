<?php

namespace Tests\Feature;

use App\Models\Tarea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TareaReglasTest extends TestCase
{
    use RefreshDatabase;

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

    // CA-01
    public function test_crea_tarea_con_los_cinco_campos(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($user)->post(route('tareas.store'), $this->datos());

        // Assert
        $respuesta->assertRedirect(route('tareas.index'));
        $this->assertDatabaseHas('tareas', [
            'user_id' => $user->id,
            'titulo' => 'Entregar informe',
            'descripcion' => 'Informe final del sprint',
            'estado' => 'pendiente',
        ]);
    }

    // CA-02 y CA-11
    public function test_rechaza_fecha_fin_anterior_al_inicio_con_un_mensaje_claro(): void
    {
        // Arrange
        $user = User::factory()->create();
        $datos = $this->datos(['fecha_inicio' => '2026-12-12', 'fecha_limite' => '2026-12-10']);

        // Act
        $respuesta = $this->actingAs($user)->post(route('tareas.store'), $datos);

        // Assert
        $respuesta->assertSessionHasErrors(['fecha_limite' => 'La fecha de fin no puede ser anterior a la fecha de inicio.']);
        $this->assertDatabaseCount('tareas', 0);
    }

    // CA-02 (valor límite)
    public function test_acepta_fecha_fin_igual_al_inicio(): void
    {
        // Arrange
        $user = User::factory()->create();
        $datos = $this->datos(['fecha_inicio' => '2026-12-10', 'fecha_limite' => '2026-12-10']);

        // Act
        $respuesta = $this->actingAs($user)->post(route('tareas.store'), $datos);

        // Assert
        $respuesta->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tareas', 1);
    }

    // CA-02 y CA-11
    public function test_exige_nombre_y_fechas(): void
    {
        // Arrange
        $user = User::factory()->create();
        $datos = $this->datos(['titulo' => '', 'fecha_inicio' => '', 'fecha_limite' => '']);

        // Act
        $respuesta = $this->actingAs($user)->post(route('tareas.store'), $datos);

        // Assert
        $respuesta->assertSessionHasErrors(['titulo', 'fecha_inicio', 'fecha_limite']);
    }

    // CA-10
    public function test_rechaza_estado_no_permitido(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($user)->post(route('tareas.store'), $this->datos(['estado' => 'cancelada']));

        // Assert
        $respuesta->assertSessionHasErrors('estado');
    }

    // CA-04
    public function test_muestra_los_datos_completos_de_una_tarea(): void
    {
        // Arrange
        $user = User::factory()->create();
        $tarea = Tarea::factory()->for($user)->create([
            'titulo' => 'Preparar exposición',
            'descripcion' => 'Diapositivas y demo',
            'fecha_inicio' => '2026-12-01',
            'fecha_limite' => '2026-12-05',
            'estado' => 'en_progreso',
        ]);

        // Act
        $respuesta = $this->actingAs($user)->get(route('tareas.show', $tarea));

        // Assert
        $respuesta->assertOk()
            ->assertSee('Preparar exposición')
            ->assertSee('Diapositivas y demo')
            ->assertSee('01/12/2026')
            ->assertSee('05/12/2026')
            ->assertSee('En progreso');
    }

    public function test_no_puede_ver_la_tarea_de_otro_usuario(): void
    {
        // Arrange
        $tarea = Tarea::factory()->create();
        $intruso = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($intruso)->get(route('tareas.show', $tarea));

        // Assert
        $respuesta->assertForbidden();
    }

    // CA-12
    #[DataProvider('operaciones')]
    public function test_operar_sobre_una_tarea_inexistente_da_404(string $metodo, string $ruta): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $respuesta = $this->actingAs($user)->call($metodo, route($ruta, 9999), $this->datos());

        // Assert
        $respuesta->assertNotFound();
    }

    public static function operaciones(): array
    {
        return [
            'consultar' => ['GET', 'tareas.show'],
            'editar' => ['GET', 'tareas.edit'],
            'actualizar' => ['PUT', 'tareas.update'],
            'eliminar' => ['DELETE', 'tareas.destroy'],
        ];
    }

    // CA-09
    public function test_visitante_no_puede_consultar_una_tarea(): void
    {
        // Arrange
        $tarea = Tarea::factory()->create();

        // Act
        $respuesta = $this->get(route('tareas.show', $tarea));

        // Assert
        $respuesta->assertRedirect(route('login'));
    }

    // CA-03
    public function test_tarea_aparece_en_cada_dia_de_su_rango_en_el_calendario(): void
    {
        // Arrange
        $user = User::factory()->create();
        $tarea = Tarea::factory()->for($user)->create([
            'fecha_inicio' => '2026-12-10',
            'fecha_limite' => '2026-12-12',
        ]);

        // Act
        $respuesta = $this->actingAs($user)->get(route('tareas.index', ['mes' => '2026-12']));

        // Assert
        $respuesta->assertOk();
        $dias = collect($respuesta->viewData('semanas'))->flatten(1)
            ->filter(fn ($dia) => $dia['delMes'] && collect($dia['tareas'])->contains('id', $tarea->id));
        $this->assertCount(3, $dias);
    }

    // CA-03
    #[DataProvider('mesesDelRango')]
    public function test_un_rango_que_cruza_de_mes_se_ve_en_ambos_meses(string $mes, bool $debeVerse): void
    {
        // Arrange
        $user = User::factory()->create();
        Tarea::factory()->for($user)->create([
            'titulo' => 'Tarea cruzada',
            'fecha_inicio' => '2026-11-29',
            'fecha_limite' => '2026-12-02',
        ]);

        // Act
        $respuesta = $this->actingAs($user)->get(route('tareas.index', ['mes' => $mes]));

        // Assert
        $debeVerse ? $respuesta->assertSee('Tarea cruzada') : $respuesta->assertDontSee('Tarea cruzada');
    }

    public static function mesesDelRango(): array
    {
        return [
            'noviembre' => ['2026-11', true],
            'diciembre' => ['2026-12', true],
            'febrero' => ['2027-02', false],
        ];
    }

    // CA-06
    public function test_los_cambios_editados_se_reflejan_en_el_listado(): void
    {
        // Arrange
        $user = User::factory()->create();
        $tarea = Tarea::factory()->for($user)->create(['fecha_inicio' => '2026-12-10', 'fecha_limite' => '2026-12-12']);
        $this->actingAs($user)->put(route('tareas.update', $tarea), $this->datos(['titulo' => 'Nombre actualizado']));

        // Act
        $respuesta = $this->actingAs($user)->get(route('tareas.index', ['mes' => '2026-12']));

        // Assert
        $respuesta->assertSee('Nombre actualizado');
    }

    // CA-07
    public function test_el_boton_eliminar_pide_confirmacion(): void
    {
        // Arrange
        $user = User::factory()->create();
        Tarea::factory()->for($user)->create();

        // Act
        $respuesta = $this->actingAs($user)->get(route('tareas.index'));

        // Assert
        $respuesta->assertSee('confirm(', false);
    }

    // CA-08
    public function test_tarea_eliminada_deja_de_aparecer_en_el_listado(): void
    {
        // Arrange
        $user = User::factory()->create();
        $tarea = Tarea::factory()->for($user)->create([
            'titulo' => 'Se va a borrar',
            'fecha_inicio' => '2026-12-10',
            'fecha_limite' => '2026-12-12',
        ]);
        $this->actingAs($user)->delete(route('tareas.destroy', $tarea));

        // Act
        $respuesta = $this->actingAs($user)->get(route('tareas.index', ['mes' => '2026-12']));

        // Assert
        $respuesta->assertDontSee('Se va a borrar');
    }
}
