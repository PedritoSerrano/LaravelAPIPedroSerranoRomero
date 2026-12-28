<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Models\Finca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportarJornadasTest extends TestCase
{
    use RefreshDatabase;

    private User $dueno;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dueno = User::factory()->create(['role' => 'propietario']);
        Finca::create([
            'id_propietario' => $this->dueno->id, 'nombre' => 'Peña Escrita', 'ubicacion' => 'Ciudad Real', 'estado' => 'activa',
            'senal_porcentaje' => 40, 'dias_cancelacion' => 7, 'instrucciones_pago' => 'Bizum al 600',
        ]);
        $this->actingAs($this->dueno, 'sanctum');
    }

    public function test_comprobar_dice_que_pasara_con_cada_fila_sin_guardar_nada(): void
    {
        $filas = [
            $this->fila(['finca' => 'PENA  escrita', 'ubicacion' => null]),
            $this->fila(),
            $this->fila(['fecha' => $this->dia(40)]),
            $this->fila(['precio' => 500]),
            $this->fila(['fecha' => $this->dia(-3), 'precio' => null]),
            $this->fila(['finca' => 'Otra', 'ubicacion' => null, 'precio' => null]),
        ];

        $res = $this->importar($filas, comprobar: true)->assertOk();

        $this->assertSame(['lista', 'lista', 'lista', 'repetida', 'pasada', 'error'], $res->json('filas.*.estado'));
        $this->assertSame([false, true, true, true, false, true], $res->json('filas.*.finca_nueva'));
        $this->assertSame(['Falta el precio.', 'La finca es nueva: escribe su provincia.'], $res->json('filas.5.errores'));
        $this->assertSame([1, 0], [Finca::count(), Evento::count()]);
    }

    public function test_publica_todas_y_da_de_alta_las_fincas_nuevas(): void
    {
        $this->importar([
            $this->fila(['finca' => 'Peña Escrita', 'cupo' => '2 venados', 'terreno' => 'cercado', 'detalles' => 'Junta a las 9.']),
            $this->fila(['especies' => ['Ciervo']]),
            $this->fila(['fecha' => $this->dia(40), 'especies' => ['Jabalí', 'Ciervo']]),
        ])->assertCreated()->assertJson(['publicadas' => 3]);

        $nueva = Finca::where('nombre', 'El Tajo')->sole();
        $this->assertSame([$this->dueno->id, 'Toledo', 40, 7, 'Bizum al 600', false, ['Ciervo', 'Jabalí']], [
            $nueva->id_propietario, $nueva->ubicacion, $nueva->senal_porcentaje, $nueva->dias_cancelacion,
            $nueva->instrucciones_pago, $nueva->admite_peticiones, $nueva->especies,
        ]);
        $this->assertSame(2, $nueva->eventos()->count());

        $publica = collect($this->getJson('/api/jornadas')->json('data'))->firstWhere('finca.nombre', 'Peña Escrita');
        $this->assertSame(['2 venados', 'cercado', 'Junta a las 9.'], [$publica['cupo'], $publica['terreno'], $publica['detalles']]);
    }

    public function test_si_una_falla_no_se_publica_ninguna(): void
    {
        $this->importar([$this->fila(), $this->fila(['fecha' => 'mañana'])])
            ->assertUnprocessable()->assertJsonPath('filas.1.errores', ['Falta la fecha.']);

        $this->assertSame([1, 0], [Finca::count(), Evento::count()]);
    }

    public function test_una_finca_ajena_con_el_mismo_nombre_no_se_toca(): void
    {
        $ajena = Finca::create(['id_propietario' => User::factory()->create()->id, 'nombre' => 'El Tajo', 'ubicacion' => 'Cuenca', 'estado' => 'activa']);

        $this->importar([$this->fila()])->assertCreated();

        $this->assertSame(0, $ajena->eventos()->count());
        $this->assertSame(2, Finca::where('nombre', 'El Tajo')->count());
    }

    public function test_avisa_de_una_finca_pausada_y_limita_el_tamano(): void
    {
        Finca::query()->update(['estado' => 'pausada']);
        $this->importar([$this->fila(['finca' => 'Peña Escrita'])], comprobar: true)->assertJsonPath('filas.0.estado', 'error');
        $this->importar([])->assertUnprocessable();
        $this->importar(array_fill(0, 201, $this->fila()))->assertUnprocessable();
        $this->importar([['finca' => ['x'], 'fecha' => ['y'], 'ubicacion' => ['z']]], comprobar: true)->assertJsonPath('filas.0.estado', 'error');
    }

    public function test_un_cliente_no_puede_importar(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'cazador']), 'sanctum');
        $this->importar([$this->fila()])->assertForbidden();
    }

    private function importar(array $filas, bool $comprobar = false)
    {
        return $this->postJson('/api/eventos/importar', ['jornadas' => $filas] + ($comprobar ? ['comprobar' => true] : []));
    }

    private function dia(int $dentroDe): string
    {
        return today()->addDays($dentroDe)->toDateString();
    }

    private function fila(array $datos = []): array
    {
        return $datos + ['finca' => 'El Tajo', 'ubicacion' => 'Toledo', 'fecha' => $this->dia(30), 'tipo' => 'monteria', 'precio' => 300, 'plazas_max' => 40];
    }
}
