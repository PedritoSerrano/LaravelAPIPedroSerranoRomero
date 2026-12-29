<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Models\Finca;
use App\Models\Reserva;
use App\Models\User;
use App\Notifications\AvisoReserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrganizadorTest extends TestCase
{
    use RefreshDatabase;

    private User $dueno;

    private User $cliente;

    private Finca $finca;

    private Evento $jornada;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->dueno = User::factory()->create(['role' => 'propietario', 'telefono' => '600111222']);
        $this->cliente = User::factory()->create(['role' => 'cazador', 'name' => 'Miguel']);
        $this->finca = $this->fincaDe($this->dueno, ['senal_porcentaje' => 30, 'dias_cancelacion' => 10, 'instrucciones_pago' => 'Bizum al 600']);
        $this->jornada = $this->jornadaEn($this->finca);
    }

    // Cada uno, lo suyo

    public function test_solo_ve_las_jornadas_y_reservas_de_sus_fincas(): void
    {
        $this->reserva();
        $this->reserva($this->jornadaEn($this->fincaDe(User::factory()->create())));

        $this->comoDueno()->getJson('/api/reservas')->assertOk()->assertJsonCount(1);
        $this->getJson('/api/eventos')->assertOk()->assertJsonCount(1);
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum')->getJson('/api/reservas')->assertJsonCount(2);
    }

    public function test_no_puede_tocar_nada_de_otro_organizador(): void
    {
        $fincaAjena = $this->fincaDe(User::factory()->create());
        $jornada = $this->jornadaEn($fincaAjena);
        $reserva = $this->reserva($jornada);
        $this->comoDueno();

        $this->getJson("/api/reservas/{$reserva->id}")->assertNotFound();
        $this->putJson("/api/reservas/{$reserva->id}", ['estado' => 'confirmada'])->assertNotFound();
        $this->deleteJson("/api/reservas/{$reserva->id}")->assertForbidden();
        $this->postJson('/api/reservas', ['id_evento' => $jornada->id, 'nombre_cliente' => 'Luis'])->assertNotFound();
        $this->getJson("/api/eventos/{$jornada->id}")->assertNotFound();
        $this->putJson("/api/eventos/{$jornada->id}", ['precio' => 1])->assertNotFound();
        $this->deleteJson("/api/eventos/{$jornada->id}")->assertNotFound();
        $this->postJson("/api/eventos/{$jornada->id}/cancelar")->assertNotFound();
        $this->getJson("/api/eventos/{$jornada->id}/asistentes")->assertNotFound();
        $this->postJson("/api/eventos/{$jornada->id}/sorteo", ['puestos' => ['1', '2']])->assertNotFound();
        $this->postJson('/api/eventos', $this->datosJornada($fincaAjena->id))->assertForbidden();
        $this->putJson("/api/eventos/{$this->jornada->id}", ['id_finca' => $fincaAjena->id])->assertForbidden();

        $this->assertSame('pendiente', $reserva->fresh()->estado);
        $this->assertSame('activo', $jornada->fresh()->estado);
    }

    public function test_un_cazador_con_finca_propia_tambien_gestiona_sus_jornadas(): void
    {
        $this->fincaDe($this->cliente);

        $this->actingAs($this->cliente, 'sanctum')->getJson('/api/eventos')->assertOk()->assertJsonCount(0);
    }

    // Jornadas

    public function test_publica_una_jornada_y_no_puede_repetirla(): void
    {
        $datos = $this->datosJornada($this->finca->id);

        $this->comoDueno()->postJson('/api/eventos', $datos)->assertCreated()->assertJsonPath('titulo', 'Rececho en El Robledal');
        $this->postJson('/api/eventos', $datos)->assertUnprocessable()->assertJsonValidationErrors('fecha_inicio');
    }

    public function test_no_baja_las_plazas_por_debajo_de_las_reservadas_ni_mueve_la_fecha(): void
    {
        $this->reserva(personas: 4);
        $ruta = "/api/eventos/{$this->jornada->id}";

        $this->comoDueno()->putJson($ruta, ['plazas_max' => 3])->assertUnprocessable()->assertJsonPath('message', 'Ya hay 4 plazas reservadas.');
        $this->putJson($ruta, ['fecha_inicio' => now()->addMonths(3)->toDateString()])->assertUnprocessable();
        $this->putJson($ruta, ['estado' => 'cancelado'])->assertUnprocessable();
        $this->deleteJson($ruta)->assertUnprocessable();
        $this->putJson($ruta, ['plazas_max' => 4, 'precio' => 90, 'fecha_inicio' => $this->jornada->fecha_inicio->toDateString()])->assertOk();
    }

    public function test_cancelar_una_jornada_cancela_y_avisa_a_todos(): void
    {
        $reserva = $this->reserva(estado: 'confirmada');
        $manual = $this->reserva(estado: 'confirmada', datos: ['id_usuario' => null, 'nombre_cliente' => 'Luis', 'email_cliente' => 'luis@example.com']);

        $this->comoDueno()->postJson("/api/eventos/{$this->jornada->id}/cancelar")->assertOk()->assertJsonPath('reservas_canceladas', 2);

        $this->assertSame(['cancelada', 'finca'], [$reserva->fresh()->estado, $manual->fresh()->cancelada_por]);
        $this->assertAvisado($this->cliente, 'cancelada');
        Notification::assertSentTo(new AnonymousNotifiable, AvisoReserva::class,
            fn ($aviso, $canales, $destino) => $destino->routes['mail'] === 'luis@example.com');
        $this->getJson("/api/fincas/{$this->finca->id}/jornadas")->assertJsonCount(0);
    }

    // Reservas

    public function test_reservar_avisa_a_la_finca_y_al_cliente(): void
    {
        $this->comoCliente()->postJson('/api/mis-reservas', [
            'finca_id' => $this->finca->id, 'fecha' => $this->jornada->fecha_inicio->toDateString(),
            'tipo_reserva' => 'monteria', 'numero_personas' => 2,
        ])->assertCreated()->assertJsonPath('reserva.senal', '60.00');

        $this->assertAvisado($this->dueno, 'recibida');
        $this->assertAvisado($this->cliente, 'solicitada');
    }

    public function test_confirmar_avisa_una_sola_vez_y_dice_como_pagar_la_senal(): void
    {
        $reserva = $this->reserva();
        $this->comoCliente()->getJson('/api/mis-reservas')->assertJsonPath('0.instrucciones_pago', null)->assertJsonPath('0.contacto', null);

        $this->comoDueno()->putJson("/api/reservas/{$reserva->id}", ['estado' => 'confirmada'])->assertOk();
        $this->putJson("/api/reservas/{$reserva->id}", ['estado' => 'confirmada', 'pagado' => 60])->assertOk();

        Notification::assertSentToTimes($this->cliente, AvisoReserva::class, 1);
        $correo = (new AvisoReserva($reserva->load('evento.finca'), 'confirmada'))->toMail($this->cliente)->render();
        $this->assertStringContainsString('Bizum al 600', $correo);
        $this->assertStringContainsString('60 €', $correo);

        $this->comoCliente()->getJson('/api/mis-reservas')
            ->assertJsonPath('0.instrucciones_pago', 'Bizum al 600')
            ->assertJsonPath('0.contacto.telefono', '600111222')
            ->assertJsonPath('0.pagado', '60.00');
    }

    public function test_no_se_puede_apuntar_mas_dinero_que_el_total(): void
    {
        $reserva = $this->reserva();

        $this->comoDueno()->putJson("/api/reservas/{$reserva->id}", ['pagado' => 201])->assertUnprocessable();
        $this->assertSame('0.00', $reserva->fresh()->pagado);
    }

    public function test_apunta_reservas_hechas_por_telefono_sin_pasarse_de_plazas(): void
    {
        $datos = ['id_evento' => $this->jornada->id, 'nombre_cliente' => 'Luis', 'numero_personas' => 6];

        $this->comoDueno()->postJson('/api/reservas', $datos)->assertCreated()->assertJsonPath('estado', 'confirmada');
        $this->postJson('/api/reservas', $datos)->assertUnprocessable()->assertJsonPath('message', 'Solo quedan 4 plazas para esta jornada.');
        $this->postJson('/api/reservas', ['id_usuario' => $this->cliente->id] + $datos)->assertUnprocessable();
    }

    public function test_solo_se_completa_una_jornada_ya_celebrada(): void
    {
        $reserva = $this->reserva(estado: 'confirmada');

        $this->comoDueno()->putJson("/api/reservas/{$reserva->id}", ['estado' => 'completada'])->assertUnprocessable();
        $this->jornada->update(['fecha_inicio' => today()->subDay()]);
        $this->putJson("/api/reservas/{$reserva->id}", ['estado' => 'completada'])->assertOk();
    }

    // Cancelaciones del cliente

    public function test_el_cliente_cancela_la_suya_y_libera_las_plazas(): void
    {
        $reserva = $this->reserva(personas: 10);

        $this->actingAs(User::factory()->create(), 'sanctum')->postJson("/api/mis-reservas/{$reserva->id}/cancelar")->assertNotFound();
        $this->comoCliente()->postJson("/api/mis-reservas/{$reserva->id}/cancelar")->assertOk()->assertJsonPath('estado', 'cancelada');
        $this->postJson("/api/mis-reservas/{$reserva->id}/cancelar")->assertUnprocessable();

        $this->assertSame(10, $this->jornada->plazasLibres());
        $this->assertAvisado($this->dueno, 'cancelada_por_cliente');
        $this->comoDueno()->putJson("/api/reservas/{$reserva->id}", ['estado' => 'confirmada'])->assertUnprocessable();
    }

    public function test_no_se_cancela_una_jornada_pasada(): void
    {
        $reserva = $this->reserva(estado: 'confirmada');
        $this->jornada->update(['fecha_inicio' => today()->subDay()]);

        $this->comoCliente()->postJson("/api/mis-reservas/{$reserva->id}/cancelar")->assertUnprocessable();
    }

    public function test_cada_reserva_conserva_las_condiciones_con_las_que_se_hizo(): void
    {
        $reserva = $this->reserva();
        $limite = $this->jornada->fecha_inicio->copy()->subDays(10)->toDateString();

        $this->comoDueno()->patchJson("/api/mis-fincas/{$this->finca->id}", ['dias_cancelacion' => 60, 'senal_porcentaje' => 100])
            ->assertOk()->assertJsonPath('finca.dias_cancelacion', 60);
        $reserva->fresh()->update(['estado' => 'confirmada']);

        $this->assertSame([$limite, '60.00'], [$reserva->fresh()->cancelable_hasta->toDateString(), $reserva->fresh()->senal]);
    }

    // Asistentes y puestos

    public function test_los_datos_de_los_asistentes_se_guardan_cifrados_y_solo_los_ve_quien_debe(): void
    {
        $reserva = $this->reserva(estado: 'confirmada');
        $asistentes = [['nombre' => 'Miguel', 'documento' => '12345678Z', 'licencia' => 'AN-1', 'seguro' => null]];

        $this->comoCliente()->patchJson("/api/mis-reservas/{$reserva->id}/asistentes", ['asistentes' => $asistentes])
            ->assertOk()->assertJsonPath('asistentes.0.documento', '12345678Z');
        $this->patchJson("/api/mis-reservas/{$reserva->id}/asistentes", ['asistentes' => array_fill(0, 3, $asistentes[0])])->assertUnprocessable();

        $this->assertStringNotContainsString('12345678Z', DB::table('reservas')->value('asistentes'));
        $this->comoDueno()->getJson('/api/reservas')->assertJsonMissing(['documento' => '12345678Z']);
        $this->getJson("/api/eventos/{$this->jornada->id}/asistentes")->assertOk()->assertJsonPath('reservas.0.asistentes.0.documento', '12345678Z');
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->patchJson("/api/mis-reservas/{$reserva->id}/asistentes", ['asistentes' => []])->assertNotFound();
    }

    public function test_el_sorteo_da_un_puesto_distinto_a_cada_persona(): void
    {
        $this->reserva(personas: 3, estado: 'confirmada');
        $this->reserva(personas: 2, estado: 'confirmada');
        $this->reserva(personas: 1);
        $ruta = "/api/eventos/{$this->jornada->id}/sorteo";

        $this->comoDueno()->postJson($ruta, ['puestos' => ['1', '2', '3', '4']])->assertUnprocessable();
        $this->postJson($ruta, ['puestos' => ['1', '1', '2', '3', '4']])->assertUnprocessable();
        $lista = $this->postJson($ruta, ['puestos' => ['1', '2', '3', '4', '5']])->assertOk()->json('reservas');

        $this->assertSame([3, 2], array_map(fn ($r) => count($r['puestos']), $lista));
        $this->assertEqualsCanonicalizing(['1', '2', '3', '4', '5'], array_merge(...array_column($lista, 'puestos')));
    }

    // Lo público

    public function test_las_paginas_publicas_no_revelan_datos_del_organizador_ni_de_los_clientes(): void
    {
        $this->dueno->update(['nombre_comercial' => 'Monterías Los Quejigos']);
        $this->reserva(personas: 4);

        $respuestas = [
            $this->getJson("/api/organizadores/{$this->dueno->id}")->assertOk()->assertJsonPath('nombre', 'Monterías Los Quejigos')->assertJsonPath('jornadas.0.plazas_libres', 6),
            $this->getJson('/api/jornadas?tipo=monteria')->assertOk()->assertJsonPath('data.0.finca.nombre', 'El Robledal'),
            $this->getJson("/api/fincas/{$this->finca->id}")->assertOk()->assertJsonPath('organizador.nombre', 'Monterías Los Quejigos'),
            $this->getJson('/api/fincas')->assertOk(),
        ];
        foreach ($respuestas as $respuesta) {
            foreach ([$this->dueno->email, '600111222', 'Miguel', 'Bizum'] as $privado) {
                $this->assertStringNotContainsString($privado, $respuesta->content());
            }
        }

        $this->getJson("/api/organizadores/{$this->cliente->id}")->assertNotFound();
        $this->getJson('/api/jornadas?tipo=rececho')->assertJsonCount(0, 'data');
        $this->finca->update(['estado' => 'pausada']);
        $this->getJson('/api/jornadas')->assertJsonCount(0, 'data');
    }

    public function test_el_whatsapp_es_opcional_y_se_guarda_como_lo_pide_wa_me(): void
    {
        $this->comoDueno();
        foreach (['600 11 12-13' => '34600111213', '+34 600111213' => '34600111213', '0034600111213' => '34600111213', '+351 912 345 678' => '351912345678'] as $escrito => $guardado) {
            $this->patchJson('/api/mi-perfil', ['whatsapp' => $escrito])->assertOk()->assertJsonPath('whatsapp', $guardado);
        }
        foreach (['123', 'llámame', '600111213 o 600111214', '+0 600111213'] as $malo) {
            $this->patchJson('/api/mi-perfil', ['whatsapp' => $malo])->assertUnprocessable()->assertJsonStructure(['errors' => ['whatsapp']]);
        }

        $this->getJson("/api/fincas/{$this->finca->id}")->assertJsonPath('organizador.whatsapp', '351912345678');
        $this->getJson("/api/organizadores/{$this->dueno->id}")->assertJsonPath('whatsapp', '351912345678');

        $this->patchJson('/api/mi-perfil', ['nombre' => 'Luis'])->assertJsonPath('whatsapp', '351912345678');
        $this->patchJson('/api/mi-perfil', ['whatsapp' => ''])->assertOk()->assertJsonPath('whatsapp', null);
    }

    public function test_una_finca_puede_admitir_solo_sus_jornadas_publicadas(): void
    {
        $this->finca->update(['admite_peticiones' => false]);
        $datos = ['finca_id' => $this->finca->id, 'tipo_reserva' => 'monteria', 'numero_personas' => 1];

        $this->comoCliente()->postJson('/api/mis-reservas', $datos + ['fecha' => now()->addMonths(2)->toDateString()])->assertUnprocessable();
        $this->postJson('/api/mis-reservas', $datos + ['fecha' => $this->jornada->fecha_inicio->toDateString()])->assertCreated();
        $this->assertDatabaseCount('eventos', 1);
    }

    // Bajas

    public function test_una_fecha_pedida_no_es_publica_hasta_que_la_finca_acepta(): void
    {
        $this->comoCliente()->postJson('/api/mis-reservas', [
            'finca_id' => $this->finca->id, 'fecha' => now()->addMonths(2)->toDateString(), 'tipo_reserva' => 'visita', 'numero_personas' => 2,
        ])->assertCreated();
        $reserva = Reserva::latest('id')->first();
        $publicas = fn () => $this->getJson('/api/jornadas?tipo=visita')->assertOk()->json('total');

        $this->assertSame(0, $publicas());

        $this->comoDueno()->putJson("/api/reservas/{$reserva->id}", ['estado' => 'confirmada'])->assertOk();
        $this->assertSame(1, $publicas());

        $this->putJson("/api/reservas/{$reserva->id}", ['estado' => 'cancelada'])->assertOk();
        $this->assertSame(0, $publicas());

        // Si la finca la guarda desde el panel, la publica.
        $this->putJson("/api/eventos/{$reserva->id_evento}", ['plazas_max' => 5])->assertOk();
        $this->assertSame(1, $publicas());
    }

    public function test_borrar_la_cuenta_cancela_lo_futuro_y_borra_los_datos_personales(): void
    {
        $futura = $this->reserva();
        $pasada = $this->reserva($this->jornadaEn($this->finca, ['fecha_inicio' => today()->subMonth()]), estado: 'completada');

        $this->comoCliente()->deleteJson('/api/mi-perfil', ['password' => 'mala'])->assertUnprocessable();
        $this->deleteJson('/api/mi-perfil', ['password' => 'password'])->assertNoContent();

        $this->assertModelMissing($this->cliente);
        $this->assertSame('cancelada', $futura->fresh()->estado);
        $this->assertSame([null, 'Cuenta eliminada', '200.00'], [$pasada->fresh()->id_usuario, $pasada->fresh()->nombre_cliente, $pasada->fresh()->precio_total]);
        $this->assertAvisado($this->dueno, 'cancelada_por_cliente');
    }

    public function test_una_finca_se_crea_y_se_edita_con_los_campos_opcionales_vacios(): void
    {
        $vacios = ['descripcion' => null, 'extension' => null, 'precio_base' => null, 'normas' => null];

        $id = $this->comoDueno()
            ->postJson('/api/mis-fincas', ['nombre' => 'Nueva', 'ubicacion' => 'Huelva'] + $vacios)
            ->assertCreated()->json('finca.id');
        $this->patchJson("/api/mis-fincas/{$id}", $vacios)->assertOk();
        $this->assertDatabaseHas('fincas', ['id' => $id, 'descripcion' => '', 'precio_base' => 0]);
    }

    public function test_no_desaparece_una_finca_con_reservas_por_delante(): void
    {
        $this->reserva(estado: 'confirmada');

        $this->comoDueno()->deleteJson("/api/mis-fincas/{$this->finca->id}")->assertUnprocessable();
        $this->deleteJson('/api/mi-perfil', ['password' => 'password'])->assertUnprocessable();
        $admin = $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum');
        $admin->deleteJson("/api/fincas/{$this->finca->id}")->assertUnprocessable();
        $admin->deleteJson("/api/usuarios/{$this->dueno->id}")->assertUnprocessable();

        $this->assertModelExists($this->finca);
    }

    public function test_la_tarea_diaria_recuerda_completa_y_borra_datos_antiguos(): void
    {
        $manana = $this->jornadaEn($this->finca, ['fecha_inicio' => today()->addDay(), 'tipo' => 'visita']);
        $this->reserva($manana, estado: 'confirmada');
        $ayer = $this->reserva($this->jornadaEn($this->finca, ['fecha_inicio' => today()->subDay()]), estado: 'confirmada', datos: ['asistentes' => [['nombre' => 'A']]]);
        $antigua = $this->reserva($this->jornadaEn($this->finca, ['fecha_inicio' => today()->subYears(2)]), estado: 'completada', datos: ['asistentes' => [['nombre' => 'A']]]);

        $this->artisan('reservas:diario')->assertSuccessful();

        $this->assertAvisado($this->cliente, 'recordatorio');
        $this->assertSame('completada', $ayer->fresh()->estado);
        $this->assertNotNull($ayer->fresh()->asistentes);
        $this->assertNull($antigua->fresh()->asistentes);
    }

    // La ficha de la jornada

    private const FICHA = [
        'especies' => ['Ciervo', 'Jabalí'], 'cupo' => '2 venados, jabalí libre', 'terreno' => 'cercado',
        'garantia' => 'Un venado tirado por puesto', 'incluye' => 'Desayuno y comida', 'ultimo_resultado' => '24 venados en 2025',
    ];

    public function test_la_ficha_se_publica_con_la_jornada(): void
    {
        $id = $this->comoDueno()->postJson('/api/eventos', self::FICHA + ['descripcion' => 'Nos vemos a las nueve.'] + $this->datosJornada($this->finca->id))
            ->assertCreated()->json('id');

        $publica = collect($this->getJson('/api/jornadas')->assertOk()->json('data'))->firstWhere('id', $id);
        $this->assertSame(self::FICHA, array_intersect_key($publica, self::FICHA));
        $this->assertSame('Nos vemos a las nueve.', $publica['detalles']);
    }

    public function test_sin_especies_elegidas_se_publican_las_de_la_finca(): void
    {
        $this->finca->update(['especies' => ['Gamo']]);
        $this->jornadaEn($this->finca, ['tipo' => 'visita']);

        $jornadas = collect($this->getJson("/api/fincas/{$this->finca->id}/jornadas")->assertOk()->json())->keyBy('tipo');

        $this->assertSame(['Gamo'], $jornadas['monteria']['especies']);
        $this->assertNull($jornadas['monteria']['detalles']);
        $this->assertSame([], $jornadas['visita']['especies']);
    }

    public function test_la_ficha_se_puede_vaciar_y_no_se_borra_sola(): void
    {
        $this->jornada->update(self::FICHA + ['descripcion' => 'Texto propio']);
        $ruta = "/api/eventos/{$this->jornada->id}";

        $this->comoDueno()->putJson($ruta, ['precio' => 120])->assertOk()->assertJsonPath('cupo', self::FICHA['cupo']);
        $this->putJson($ruta, ['cupo' => null, 'descripcion' => null, 'titulo' => null])->assertOk()
            ->assertJsonPath('cupo', null)->assertJsonPath('descripcion', 'Montería')->assertJsonPath('terreno', 'cercado');
        $this->putJson($ruta, ['tipo' => 'visita'])->assertOk()->assertJsonPath('terreno', null)->assertJsonPath('incluye', 'Desayuno y comida');
        $this->putJson($ruta, ['terreno' => 'otro'])->assertUnprocessable();
    }

    public function test_cambiar_las_condiciones_avisa_a_quien_ya_ha_reservado(): void
    {
        $this->reserva(estado: 'confirmada');
        $ruta = "/api/eventos/{$this->jornada->id}";

        $this->comoDueno()->putJson($ruta, ['precio' => 120, 'ultimo_resultado' => '10 venados'])->assertOk();
        Notification::assertNothingSent();

        $this->putJson($ruta, ['cupo' => '1 venado'])->assertOk();
        $this->assertAvisado($this->cliente, 'condiciones');

        $this->putJson($ruta, ['cupo' => '1 venado'])->assertOk();
        Notification::assertSentToTimes($this->cliente, AvisoReserva::class, 1);
    }

    private function assertAvisado(User $usuario, string $motivo): void
    {
        Notification::assertSentTo($usuario, AvisoReserva::class, function (AvisoReserva $aviso) use ($usuario, $motivo) {
            // Generar el correo comprueba también que cada texto encuentra sus datos.
            return $aviso->motivo === $motivo && $aviso->toMail($usuario)->render() != '';
        });
    }

    private function comoDueno(): static
    {
        return $this->actingAs($this->dueno, 'sanctum');
    }

    private function comoCliente(): static
    {
        return $this->actingAs($this->cliente, 'sanctum');
    }

    private function fincaDe(User $dueno, array $datos = []): Finca
    {
        return Finca::create($datos + [
            'id_propietario' => $dueno->id, 'nombre' => 'El Robledal', 'ubicacion' => 'Badajoz, Extremadura',
            'extension' => 100, 'descripcion' => 'Finca de prueba', 'precio_base' => 100, 'estado' => 'activa',
        ]);
    }

    private function jornadaEn(Finca $finca, array $datos = []): Evento
    {
        $fecha = $datos['fecha_inicio'] ?? today()->addMonth();

        return Evento::create($datos + [
            'id_finca' => $finca->id, 'tipo' => 'monteria', 'titulo' => 'Montería', 'descripcion' => 'Montería',
            'fecha_inicio' => $fecha, 'fecha_fin' => $fecha, 'precio' => 100, 'plazas_max' => 10, 'estado' => 'activo',
        ]);
    }

    private function datosJornada(int $finca): array
    {
        return ['id_finca' => $finca, 'tipo' => 'rececho', 'fecha_inicio' => now()->addMonths(2)->toDateString(), 'precio' => 80, 'plazas_max' => 4];
    }

    private function reserva(?Evento $jornada = null, int $personas = 2, string $estado = 'pendiente', array $datos = []): Reserva
    {
        return Reserva::create($datos + [
            'id_evento' => ($jornada ?? $this->jornada)->id, 'id_usuario' => $this->cliente->id, 'fecha_reserva' => today(),
            'estado' => $estado, 'metodo_pago' => 'directo', 'tipo_reserva' => 'monteria', 'numero_personas' => $personas,
        ])->fresh();
    }
}
