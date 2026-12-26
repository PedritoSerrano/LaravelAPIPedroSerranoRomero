<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Models\Reserva;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatosDeEjemploTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_datos_de_ejemplo_son_coherentes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Evento::where('fecha_inicio', '>', now())->exists());
        $this->assertTrue(Evento::where('fecha_inicio', '<', now())->exists());
        $this->assertSame(0, Reserva::where('precio_total', '<=', 0)->count());

        foreach (Evento::all() as $evento) {
            $ocupadas = $evento->reservas()->where('estado', '!=', 'cancelada')->sum('numero_personas');
            $this->assertLessThanOrEqual($evento->plazas_max, $ocupadas, $evento->titulo);
        }

        $this->getJson('/api/fincas')->assertOk()->assertJsonCount(7, 'data');
    }

    public function test_no_se_cargan_en_produccion_salvo_en_la_demo(): void
    {
        $this->app['env'] = 'production';

        try {
            $this->app->make(DatabaseSeeder::class)->run();
            $this->fail('Se han cargado datos de ejemplo en producción.');
        } catch (\RuntimeException) {
            $this->assertSame(0, User::count());
        }

        config(['app.demo' => true]);
        $this->app->make(DatabaseSeeder::class)->run();
        $this->assertGreaterThan(0, User::count());
    }
}
