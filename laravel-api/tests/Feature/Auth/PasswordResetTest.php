<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->postJson('/api/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->postJson('/api/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (object $notification) use ($user) {
            $response = $this->postJson('/api/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertStatus(200);

            return true;
        });
    }

    public function test_no_revela_si_un_email_tiene_cuenta(): void
    {
        Notification::fake();
        $usuario = User::factory()->create();

        $con = $this->postJson('/api/forgot-password', ['email' => $usuario->email])->assertOk();
        $sin = $this->postJson('/api/forgot-password', ['email' => 'nadie@example.com'])->assertOk();

        $repetida = $this->postJson('/api/forgot-password', ['email' => $usuario->email])->assertOk();

        $this->assertSame($con->content(), $sin->content());
        $this->assertSame($con->content(), $repetida->content());
    }

    public function test_el_enlace_lleva_a_la_web_y_cambiar_la_clave_cierra_las_sesiones(): void
    {
        Notification::fake();
        $usuario = User::factory()->create();
        $usuario->createToken('api');
        $this->postJson('/api/forgot-password', ['email' => $usuario->email]);

        Notification::assertSentTo($usuario, ResetPassword::class, function (ResetPassword $aviso) use ($usuario) {
            $this->assertStringStartsWith(config('app.frontend_url').'/nueva-contrasena/', $aviso->toMail($usuario)->actionUrl);
            $datos = ['email' => $usuario->email, 'password' => 'otra-clave-1', 'password_confirmation' => 'otra-clave-1'];
            $this->postJson('/api/reset-password', ['token' => 'falso'] + $datos)->assertUnprocessable();
            $this->postJson('/api/reset-password', ['token' => $aviso->token] + $datos)->assertOk();

            return true;
        });
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
