<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Models\Finca;
use App\Models\Reserva;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MapaYJornadasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function entrarComoAdmin(): void
    {
        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail());
    }

    public function test_las_fincas_de_ejemplo_salen_en_el_mapa_y_sus_fotos_existen(): void
    {
        foreach ($this->getJson('/api/fincas')->assertOk()->json('data') as $finca) {
            $this->assertIsFloat($finca['latitud']);
            $this->assertIsFloat($finca['longitud']);
            foreach ($finca['imagenes'] as $foto) {
                $this->assertFileExists(public_path($foto));
            }
        }
    }

    public function test_media_coordenada_no_se_acepta(): void
    {
        $this->entrarComoAdmin();
        $id = Finca::firstOrFail()->id;

        $this->putJson("/api/fincas/$id", ['latitud' => 38.1])->assertStatus(422);
        $this->putJson("/api/fincas/$id", ['latitud' => 95, 'longitud' => 2])->assertStatus(422);
        $this->putJson("/api/fincas/$id", ['latitud' => 38.1, 'longitud' => -4.2])->assertOk()->assertJsonPath('latitud', 38.1);
    }

    public function test_las_jornadas_publicas_dan_plazas_libres_sin_datos_personales(): void
    {
        $evento = Evento::where('fecha_inicio', '>', now())->whereHas('reservas')->firstOrFail();
        Reserva::where('id_evento', $evento->id)->first()->update(['estado' => 'cancelada']);

        $jornadas = collect($this->getJson("/api/fincas/{$evento->id_finca}/jornadas")->assertOk()->json());
        $jornada = $jornadas->firstWhere('id', $evento->id);

        $this->assertSame($evento->plazasLibres(), $jornada['plazas_libres']);
        $this->assertSame(['id', 'tipo', 'fecha', 'precio', 'plazas_max', 'plazas_libres', 'especies', 'cupo', 'terreno', 'garantia', 'incluye', 'ultimo_resultado', 'detalles'], array_keys($jornada));
        $this->assertTrue($jornadas->every(fn ($j) => $j['fecha'] >= today()->toDateString()));
    }

    public function test_el_catalogo_dice_que_tipos_de_jornada_hay_por_delante(): void
    {
        $id = Finca::firstOrFail()->id;
        Evento::where('id_finca', $id)->update(['estado' => 'cancelado']);
        $datos = ['id_finca' => $id, 'titulo' => 'x', 'descripcion' => 'x', 'precio' => 90, 'plazas_max' => 6, 'estado' => 'activo'];
        foreach (['visita' => 5, 'rececho' => 0, 'monteria' => -5] as $tipo => $dias) {
            $fecha = today()->addDays($dias);
            Evento::create($datos + ['tipo' => $tipo, 'fecha_inicio' => $fecha, 'fecha_fin' => $fecha]);
        }

        $tipos = collect($this->getJson('/api/fincas')->assertOk()->json('data'))->firstWhere('id', $id)['tipos_proximos'];

        $this->assertEqualsCanonicalizing(['visita', 'rececho'], explode(',', $tipos));
    }

    public function test_el_propietario_ve_la_nota_de_sus_fincas(): void
    {
        $publica = collect($this->getJson('/api/fincas')->json('data'))->firstWhere('valoracion_count', '>', 0);
        Sanctum::actingAs(User::findOrFail($publica['id_propietario']));

        $mia = collect($this->getJson('/api/mis-fincas')->assertOk()->json())->firstWhere('id', $publica['id']);

        $this->assertEquals($publica['valoracion_avg'], $mia['valoracion_avg']);
        $this->assertGreaterThan(0, $mia['total_eventos']);
    }

    public function test_una_finca_pausada_no_ensena_sus_jornadas(): void
    {
        $finca = Finca::firstOrFail();
        $finca->update(['estado' => 'pausada']);

        $this->getJson("/api/fincas/{$finca->id}/jornadas")->assertNotFound();
    }

    public function test_no_se_crean_dos_jornadas_iguales_el_mismo_dia(): void
    {
        $this->entrarComoAdmin();
        $datos = [
            'id_finca' => Finca::firstOrFail()->id, 'tipo' => 'visita', 'titulo' => 'Visita', 'descripcion' => 'Visita guiada',
            'fecha_inicio' => today()->addDays(50)->toDateString(), 'fecha_fin' => today()->addDays(50)->toDateString(),
            'precio' => 90, 'plazas_max' => 6, 'estado' => 'activo',
        ];

        $this->postJson('/api/eventos', $datos)->assertCreated();
        $this->postJson('/api/eventos', $datos)->assertStatus(422)->assertJsonStructure(['errors' => ['fecha_inicio']]);
        $this->postJson('/api/eventos', ['tipo' => 'otra'] + $datos)->assertStatus(422);
    }
}
