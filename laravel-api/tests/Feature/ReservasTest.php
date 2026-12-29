<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Models\Finca;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ReservasTest extends TestCase
{
    use RefreshDatabase;

    private Finca $finca;

    private string $fecha;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fecha = now()->addMonth()->toDateString();
        $this->finca = Finca::create([
            'id_propietario' => User::factory()->create(['role' => 'propietario'])->id,
            'nombre' => 'El Robledal',
            'ubicacion' => 'Badajoz, Extremadura',
            'extension' => 100,
            'descripcion' => 'Finca de prueba',
            'precio_base' => 50,
            'estado' => 'activa',
        ]);
    }

    public function test_no_se_venden_mas_plazas_de_las_que_hay(): void
    {
        $this->reservar(20)->assertCreated();
        $this->reservar(10)->assertCreated();
        $this->reservar(1)->assertUnprocessable()->assertJsonStructure(['message']);

        $this->assertDatabaseCount('eventos', 1);
        $this->assertEquals(30, Reserva::sum('numero_personas'));
    }

    public function test_la_capacidad_de_la_finca_limita_sus_jornadas(): void
    {
        $this->actingAs($this->finca->propietario)
            ->patchJson("/api/mis-fincas/{$this->finca->id}", ['capacidad' => 8])
            ->assertOk()
            ->assertJsonPath('finca.capacidad', 8);

        $this->reservar(8)->assertCreated();
        $this->reservar(1)->assertUnprocessable();
    }

    public function test_el_listado_de_administracion_incluye_la_finca(): void
    {
        $this->reservar(2)->assertCreated();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson('/api/reservas')
            ->assertOk()
            ->assertJsonPath('0.evento.finca.nombre', 'El Robledal');
    }

    public function test_el_aviso_indica_las_plazas_que_quedan(): void
    {
        $this->reservar(28)->assertCreated();

        $this->reservar(5)->assertUnprocessable()->assertJsonPath('message', 'Solo quedan 2 plazas para esta jornada.');
    }

    public function test_se_respetan_las_plazas_de_un_evento_ya_creado(): void
    {
        $this->evento(['plazas_max' => 4]);

        $this->reservar(5)->assertUnprocessable();
        $this->reservar(4)->assertCreated();

        $this->assertDatabaseCount('eventos', 1);
    }

    public function test_una_reserva_cancelada_libera_sus_plazas(): void
    {
        $this->reservar(30)->assertCreated();
        Reserva::first()->update(['estado' => 'cancelada']);

        $this->reservar(30)->assertCreated();
    }

    public function test_no_se_reserva_en_una_finca_que_no_esta_activa(): void
    {
        $this->finca->update(['estado' => 'pausada']);

        $this->reservar(1)->assertUnprocessable();

        $this->assertDatabaseCount('eventos', 0);
        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_no_se_reserva_en_un_evento_cancelado(): void
    {
        $this->evento(['estado' => 'cancelado']);

        $this->reservar(1)->assertUnprocessable();
    }

    public function test_se_guardan_las_notas_el_total_y_la_fecha_en_que_se_reserva(): void
    {
        $this->reservar(3, ['notas' => 'Llegamos la noche anterior'])
            ->assertCreated()
            ->assertJsonPath('reserva.notas', 'Llegamos la noche anterior')
            ->assertJsonPath('reserva.precio_total', '150.00');

        $this->assertTrue(Reserva::first()->fecha_reserva->isToday());
    }

    public function test_cambiar_el_precio_del_evento_no_altera_las_reservas_hechas(): void
    {
        $this->reservar(2)->assertCreated();
        Evento::first()->update(['precio' => 999]);

        Reserva::first()->update(['estado' => 'confirmada']);

        $this->assertSame('100.00', Reserva::first()->precio_total);
    }

    public function test_el_administrador_no_puede_reactivar_una_reserva_sin_plazas(): void
    {
        $this->reservar(30)->assertCreated();
        $cancelada = Reserva::first();
        $cancelada->update(['estado' => 'cancelada']);
        $this->reservar(30)->assertCreated();

        $this->comoAdmin()
            ->putJson("/api/reservas/{$cancelada->id}", ['estado' => 'confirmada'])
            ->assertUnprocessable();

        $this->assertSame('cancelada', $cancelada->fresh()->estado);
    }

    public function test_el_administrador_puede_aprobar_una_reserva_aunque_el_evento_este_lleno(): void
    {
        $this->reservar(30)->assertCreated();

        $this->comoAdmin()
            ->putJson('/api/reservas/'.Reserva::first()->id, ['estado' => 'confirmada'])
            ->assertOk();
    }

    public function test_el_administrador_tampoco_puede_crear_reservas_de_mas(): void
    {
        $evento = $this->evento(['plazas_max' => 2]);

        $this->comoAdmin()->postJson('/api/reservas', [
            'id_evento' => $evento->id,
            'id_usuario' => User::factory()->create()->id,
            'fecha_reserva' => now()->toDateString(),
            'estado' => 'confirmada',
            'metodo_pago' => 'efectivo',
            'numero_personas' => 3,
        ])->assertUnprocessable();
    }

    public function test_solo_opina_quien_ha_ido(): void
    {
        $cliente = User::factory()->create();
        $evento = $this->evento();
        $opinar = function (string $estado) use ($cliente, $evento) {
            $reserva = Reserva::create(['id_evento' => $evento->id, 'id_usuario' => $cliente->id, 'fecha_reserva' => today(), 'estado' => $estado, 'metodo_pago' => 'directo', 'tipo_reserva' => $evento->tipo]);

            return $this->actingAs($cliente)->postJson('/api/mis-valoraciones', ['id_reserva' => $reserva->id, 'puntuacion' => 1]);
        };
        $evento->forceFill(['fecha_inicio' => today()->subDay(), 'fecha_fin' => today()->subDay()])->save();

        $opinar('pendiente')->assertUnprocessable();
        $opinar('cancelada')->assertUnprocessable();
        $opinar('completada')->assertCreated();
    }

    private function reservar(int $personas, array $datos = []): TestResponse
    {
        return $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/mis-reservas', $datos + [
            'finca_id' => $this->finca->id,
            'fecha' => $this->fecha,
            'tipo_reserva' => 'monteria',
            'numero_personas' => $personas,
        ]);
    }

    private function evento(array $datos = []): Evento
    {
        return Evento::create($datos + [
            'id_finca' => $this->finca->id,
            'tipo' => 'monteria',
            'titulo' => 'Montería',
            'descripcion' => 'Montería de prueba',
            'fecha_inicio' => $this->fecha,
            'fecha_fin' => $this->fecha,
            'precio' => 50,
            'plazas_max' => 10,
            'estado' => 'activo',
        ]);
    }

    private function comoAdmin(): static
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum');
    }
}
