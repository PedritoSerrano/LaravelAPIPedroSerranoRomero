<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FincasTest extends TestCase
{
    use RefreshDatabase;

    private User $propietario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->propietario = User::factory()->create(['role' => 'propietario']);
    }

    /** PHP no lee archivos en un PATCH: el cliente envía un POST con _method=PATCH. */
    public function test_al_editar_se_guardan_los_datos_y_se_anaden_las_fotos(): void
    {
        Storage::fake('public');
        $finca = $this->finca(['imagenes' => ['/storage/fincas/antigua.jpg'], 'estado' => 'pausada']);

        $this->actingAs($this->propietario, 'sanctum')
            ->post("/api/mis-fincas/{$finca->id}", [
                '_method' => 'PATCH',
                'nombre' => 'Nombre nuevo',
                'imagenes' => [$this->png(), $this->png()],
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $finca->refresh();
        $this->assertSame('Nombre nuevo', $finca->nombre);
        $this->assertSame('pausada', $finca->estado);
        $this->assertSame('Badajoz, Extremadura', $finca->ubicacion);
        $this->assertCount(3, $finca->imagenes);
        $this->assertSame('/storage/fincas/antigua.jpg', $finca->imagenes[0]);
    }

    public static function busquedas(): array
    {
        return [
            'por nombre' => ['search=robledal', ['El Robledal']],
            'por ubicación' => ['search=toledo', ['Monte Verde']],
            'por provincia' => ['provincia=Badajoz', ['El Robledal']],
            'sin resultados' => ['search=zzzz', []],
            'los comodines no cuentan' => ['search=%25', []],
            'sin filtros' => ['', ['El Robledal', 'Monte Verde']],
        ];
    }

    #[DataProvider('busquedas')]
    public function test_el_buscador_filtra(string $consulta, array $esperadas): void
    {
        $this->finca();
        $this->finca(['nombre' => 'Monte Verde', 'ubicacion' => 'Toledo, Castilla-La Mancha']);

        $respuesta = $this->getJson("/api/fincas?$consulta")->assertOk();

        $this->assertSame($esperadas, array_column($respuesta->json('data'), 'nombre'));
    }

    public function test_se_puede_recorrer_el_catalogo_entero_por_paginas(): void
    {
        for ($i = 1; $i <= 17; $i++) {
            $this->finca(['nombre' => "Finca $i"]);
        }

        $primera = $this->getJson('/api/fincas?per_page=10')->assertOk()->assertJsonPath('last_page', 2);
        $segunda = $this->getJson('/api/fincas?per_page=10&page=2')->assertOk();

        $ids = array_column([...$primera->json('data'), ...$segunda->json('data')], 'id');
        $this->assertCount(17, array_unique($ids));
        $this->getJson('/api/fincas?per_page=100000')->assertUnprocessable();
    }

    public function test_el_publico_solo_ve_fincas_activas_y_el_administrador_todas(): void
    {
        $this->finca();
        $this->finca(['estado' => 'pausada']);
        $this->finca(['estado' => 'inactiva']);

        $this->getJson('/api/fincas')->assertJsonPath('total', 1);

        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum')
            ->getJson('/api/fincas')->assertJsonPath('total', 3);
    }

    public function test_los_estados_antiguos_se_guardan_con_un_unico_nombre(): void
    {
        $this->assertSame('activa', $this->finca(['estado' => 'activo'])->fresh()->estado);
        $this->assertSame('inactiva', $this->finca(['estado' => 'inactivo'])->fresh()->estado);
    }

    public function test_se_rechaza_un_estado_desconocido(): void
    {
        $finca = $this->finca();

        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum')
            ->putJson("/api/fincas/{$finca->id}", ['estado' => 'cualquiera'])
            ->assertUnprocessable();
    }

    private function finca(array $datos = []): Finca
    {
        return Finca::create($datos + [
            'id_propietario' => $this->propietario->id,
            'nombre' => 'El Robledal',
            'ubicacion' => 'Badajoz, Extremadura',
            'extension' => 100,
            'descripcion' => 'Finca de prueba',
            'precio_base' => 50,
            'estado' => 'activa',
        ]);
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('foto.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));
    }
}
