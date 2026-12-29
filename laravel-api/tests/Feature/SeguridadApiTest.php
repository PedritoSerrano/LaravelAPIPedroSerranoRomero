<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SeguridadApiTest extends TestCase
{
    use RefreshDatabase;

    /** Rutas del panel, cerradas para quien no administra ni tiene fincas. */
    public static function rutasDeAdministracion(): array
    {
        $rutas = [];

        foreach (['usuarios', 'eventos', 'reservas', 'valoraciones', 'comprovantes'] as $recurso) {
            $rutas["listar $recurso"] = ['GET', "/api/$recurso"];
            $rutas["ver $recurso"] = ['GET', "/api/$recurso/1"];
        }

        foreach (['usuarios', 'fincas', 'eventos', 'reservas', 'valoraciones', 'comprovantes'] as $recurso) {
            $rutas["crear $recurso"] = ['POST', "/api/$recurso"];
            $rutas["editar $recurso"] = ['PUT', "/api/$recurso/1"];
            $rutas["borrar $recurso"] = ['DELETE', "/api/$recurso/1"];
        }

        return $rutas;
    }

    /** Las que tampoco puede usar un organizador. De las suyas se ocupa OrganizadorTest. */
    public static function rutasSoloDeAdministrador(): array
    {
        return array_filter(
            self::rutasDeAdministracion(),
            fn (array $ruta) => ! preg_match('#^/api/(eventos|reservas)#', $ruta[1])
        );
    }

    public static function rutasPersonales(): array
    {
        return [
            'mi usuario' => ['GET', '/api/user'],
            'mis fincas' => ['GET', '/api/mis-fincas'],
            'mis reservas' => ['GET', '/api/mis-reservas'],
            'mis valoraciones' => ['GET', '/api/mis-valoraciones'],
            'mi perfil' => ['PATCH', '/api/mi-perfil'],
        ];
    }

    #[DataProvider('rutasDeAdministracion')]
    public function test_sin_sesion_no_se_accede_a_la_administracion(string $metodo, string $ruta): void
    {
        $this->json($metodo, $ruta)->assertUnauthorized();
    }

    #[DataProvider('rutasDeAdministracion')]
    public function test_un_cazador_no_accede_al_panel(string $metodo, string $ruta): void
    {
        $this->actingAs(User::factory()->create(['role' => 'cazador']), 'sanctum')
            ->json($metodo, $ruta)
            ->assertForbidden();
    }

    #[DataProvider('rutasSoloDeAdministrador')]
    public function test_un_propietario_no_accede_a_la_administracion(string $metodo, string $ruta): void
    {
        $this->actingAs(User::factory()->create(['role' => 'propietario']), 'sanctum')
            ->json($metodo, $ruta)
            ->assertForbidden();
    }

    #[DataProvider('rutasPersonales')]
    public function test_las_rutas_personales_exigen_sesion(string $metodo, string $ruta): void
    {
        $this->json($metodo, $ruta)->assertUnauthorized();
    }

    #[DataProvider('rutasPersonales')]
    public function test_un_usuario_activo_accede_a_sus_rutas(string $metodo, string $ruta): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')->json($metodo, $ruta)->assertOk();
    }

    #[DataProvider('rutasPersonales')]
    public function test_un_usuario_suspendido_no_accede_a_sus_rutas(string $metodo, string $ruta): void
    {
        $this->actingAs(User::factory()->create(['estado' => 'suspendido']), 'sanctum')
            ->json($metodo, $ruta)
            ->assertForbidden();
    }

    public function test_sin_cabecera_accept_tambien_responde_401(): void
    {
        $this->get('/api/usuarios')->assertUnauthorized();
    }

    public function test_el_administrador_puede_listar_cada_recurso(): void
    {
        $this->actingAs($this->admin(), 'sanctum');

        foreach (['usuarios', 'eventos', 'reservas', 'valoraciones', 'comprovantes'] as $recurso) {
            $this->getJson("/api/$recurso")->assertOk();
        }
    }

    public function test_el_catalogo_de_fincas_es_publico(): void
    {
        $finca = $this->fincaDe(User::factory()->create());

        $this->getJson('/api/fincas')->assertOk()->assertJsonPath('total', 1);
        $this->getJson("/api/fincas/{$finca->id}")->assertOk();
        $this->getJson("/api/fincas/{$finca->id}/resenas")->assertOk();
    }

    public function test_nadie_puede_registrarse_como_administrador(): void
    {
        $this->registrar(['role' => 'admin'])->assertUnprocessable();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_el_registro_crea_un_visitante_por_defecto(): void
    {
        $this->registrar()->assertCreated()->assertJsonStructure(['token']);

        $this->assertDatabaseHas('users', ['email' => 'nuevo@example.com', 'role' => 'visitante']);
    }

    public function test_no_se_puede_subir_de_rol_editando_el_perfil(): void
    {
        $usuario = User::factory()->create(['role' => 'visitante']);

        $this->actingAs($usuario, 'sanctum')
            ->patchJson('/api/mi-perfil', ['nombre' => 'Ana', 'role' => 'admin', 'estado' => 'inactivo'])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $usuario->id, 'name' => 'Ana', 'role' => 'visitante', 'estado' => 'activo',
        ]);
    }

    public function test_un_usuario_suspendido_no_puede_iniciar_sesion(): void
    {
        $usuario = User::factory()->create(['estado' => 'suspendido']);

        $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonMissingPath('token');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_con_mala_contrasena_no_se_revela_que_la_cuenta_esta_suspendida(): void
    {
        $usuario = User::factory()->create(['estado' => 'suspendido']);

        $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'incorrecta'])
            ->assertUnprocessable();
    }

    public function test_suspender_a_un_usuario_cierra_sus_sesiones(): void
    {
        $usuario = User::factory()->create();
        $usuario->createToken('movil');

        $this->actingAs($this->admin(), 'sanctum')
            ->putJson("/api/usuarios/{$usuario->id}", ['estado' => 'suspendido'])
            ->assertOk();

        $this->assertSame(0, $usuario->tokens()->count());
    }

    public function test_eliminar_a_un_usuario_cierra_sus_sesiones(): void
    {
        $usuario = User::factory()->create();
        $usuario->createToken('movil');

        $this->actingAs($this->admin(), 'sanctum')
            ->deleteJson("/api/usuarios/{$usuario->id}")
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_un_administrador_no_puede_bloquearse_a_si_mismo(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'sanctum');

        $this->putJson("/api/usuarios/{$admin->id}", ['estado' => 'suspendido'])->assertUnprocessable();
        $this->putJson("/api/usuarios/{$admin->id}", ['role' => 'visitante'])->assertUnprocessable();
        $this->deleteJson("/api/usuarios/{$admin->id}")->assertUnprocessable();

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin', 'estado' => 'activo']);
    }

    public function test_solo_el_propietario_modifica_su_finca(): void
    {
        $finca = $this->fincaDe(User::factory()->create());
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->patchJson("/api/mis-fincas/{$finca->id}", ['nombre' => 'Robada'])->assertNotFound();
        $this->patchJson("/api/mis-fincas/{$finca->id}/estado", ['estado' => 'pausada'])->assertNotFound();
        $this->deleteJson("/api/mis-fincas/{$finca->id}")->assertNotFound();

        $this->assertDatabaseHas('fincas', ['id' => $finca->id, 'nombre' => 'El Robledal']);
    }

    /** @return array<string, array{bool}> */
    public static function formasDeEnviarFotos(): array
    {
        return ['imagenes[]' => [true], 'imagenes' => [false]];
    }

    #[DataProvider('formasDeEnviarFotos')]
    public function test_se_rechazan_archivos_que_no_son_imagenes(bool $comoLista): void
    {
        Storage::fake('public');
        $falsa = $this->archivo('<html><script>alert(1)</script></html>', 'foto.jpg');

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->post('/api/mis-fincas', [
                'nombre' => 'Con trampa',
                'imagenes' => $comoLista ? [$falsa] : $falsa,
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors']);

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertDatabaseCount('fincas', 0);
    }

    public function test_se_acepta_una_imagen_real(): void
    {
        Storage::fake('public');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->post('/api/mis-fincas', [
                'nombre' => 'Con foto',
                'imagenes' => [$this->archivo($png, 'foto.png')],
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonMissingPath('_debug_received');

        $this->assertCount(1, Storage::disk('public')->allFiles('fincas'));
    }

    public function test_el_comando_convierte_en_administrador_a_un_usuario_existente(): void
    {
        $usuario = User::factory()->create(['role' => 'visitante']);

        $this->artisan('usuario:hacer-admin', ['email' => $usuario->email])->assertSuccessful();
        $this->artisan('usuario:hacer-admin', ['email' => 'nadie@example.com'])->assertFailed();

        $this->assertTrue($usuario->fresh()->isAdmin());
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function fincaDe(User $propietario): Finca
    {
        return Finca::create([
            'id_propietario' => $propietario->id,
            'nombre' => 'El Robledal',
            'ubicacion' => 'Badajoz, Extremadura',
            'extension' => 100,
            'descripcion' => 'Finca de prueba',
            'precio_base' => 50,
            'estado' => 'activa',
        ]);
    }

    private function registrar(array $datos = [])
    {
        return $this->postJson('/api/register', $datos + [
            'name' => 'Nuevo',
            'email' => 'nuevo@example.com',
            'password' => 'contrasena-larga',
            'password_confirmation' => 'contrasena-larga',
        ]);
    }

    /** Archivo real en disco, para que Laravel detecte el tipo por su contenido y no por el nombre. */
    private function archivo(string $contenido, string $nombre): UploadedFile
    {
        $ruta = tempnam(sys_get_temp_dir(), 'fn');
        file_put_contents($ruta, $contenido);

        return new UploadedFile($ruta, $nombre, 'image/jpeg', null, true);
    }

    public function test_el_catalogo_solo_es_publico_sin_sesion(): void
    {
        $this->assertStringContainsString('public', $this->getJson('/api/fincas')->headers->get('Cache-Control'));

        $token = User::factory()->create(['role' => 'admin'])->createToken('prueba')->plainTextToken;
        $this->assertStringContainsString('private', $this->withToken($token)->getJson('/api/fincas')->headers->get('Cache-Control'));
    }

    public function test_el_registro_rechaza_a_quien_rellena_la_casilla_oculta(): void
    {
        $this->registrar(['no_rellenar' => 'https://spam.example'])->assertUnprocessable();
        $this->assertDatabaseCount('users', 0);

        $this->registrar(['no_rellenar' => ''])->assertCreated();
    }

    public function test_fallar_la_contrasena_no_impide_recuperarla(): void
    {
        foreach (range(1, 6) as $intento) {
            $this->postJson('/api/login', ['email' => 'nadie@example.com', 'password' => 'mal'])->assertUnprocessable();
        }

        $this->postJson('/api/forgot-password', ['email' => 'nadie@example.com'])->assertOk();
    }

    public function test_el_acceso_solo_existe_donde_hay_limite_de_intentos(): void
    {
        foreach (['login', 'register', 'forgot-password', 'reset-password'] as $ruta) {
            $this->postJson("/$ruta")->assertNotFound();
        }

        foreach (range(1, 5) as $vez) {
            $this->postJson('/api/forgot-password', ['email' => 'nadie@example.com'])->assertOk();
        }
        $this->postJson('/api/forgot-password', ['email' => 'nadie@example.com'])->assertTooManyRequests();
    }

    public function test_un_navegador_sin_sesion_recibe_un_401_y_no_un_error(): void
    {
        $this->get('/api/user')->assertUnauthorized();
    }

    public function test_con_https_se_pide_no_volver_a_conectar_sin_cifrar(): void
    {
        $this->getJson('https://localhost/api/fincas')->assertHeader('Strict-Transport-Security');
        $this->getJson('http://localhost/api/fincas')->assertHeaderMissing('Strict-Transport-Security')->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
