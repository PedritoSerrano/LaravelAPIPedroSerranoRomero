<?php

namespace App\Notifications;

use App\Models\Evento;
use App\Models\Reserva;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** Todos los correos sobre una reserva. El motivo decide el asunto y el texto. */
class AvisoReserva extends Notification
{
    public function __construct(public Reserva $reserva, public string $motivo) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reserva = $this->reserva;
        $finca = $reserva->evento->finca;
        $dia = Carbon::parse($reserva->evento->fecha_inicio)->locale('es')->isoFormat('dddd D [de] MMMM');
        $personas = $reserva->numero_personas === 1 ? '1 persona' : "{$reserva->numero_personas} personas";
        $cliente = $reserva->nombreCliente();

        [$asunto, $texto] = match ($this->motivo) {
            'recibida' => ["Nueva reserva en {$finca->nombre}", "{$cliente} quiere reservar para {$personas}. Responde desde tu panel."],
            'solicitada' => ["Hemos recibido tu reserva en {$finca->nombre}", 'La finca tiene que confirmarla. Te avisaremos por correo.'],
            'confirmada' => ["Reserva confirmada en {$finca->nombre}", 'La finca ha confirmado tu reserva.'],
            'cancelada' => ["Reserva cancelada en {$finca->nombre}", 'La finca ha cancelado tu reserva. Si habías pagado algo, contacta con ella.'],
            'cancelada_por_cliente' => ["{$cliente} ha cancelado su reserva", 'Sus plazas vuelven a estar libres.'],
            'condiciones' => ["Cambian las condiciones de tu jornada en {$finca->nombre}", 'La finca ha cambiado los datos de la jornada. Revísalos y, si no te convencen, habla con ella.'],
            'recordatorio' => ["Mañana tienes jornada en {$finca->nombre}", 'Recuerda llevar tu documentación, la licencia y el seguro en vigor.'],
        };

        $mensaje = (new MailMessage)->subject($asunto)->greeting($asunto)->line($texto)
            ->line("**{$finca->nombre}**, {$finca->ubicacion}")
            ->line(ucfirst($dia).". {$personas}, ".self::euros($reserva->precio_total).'.');

        if (in_array($this->motivo, ['solicitada', 'confirmada', 'condiciones'], true)) {
            foreach (self::condiciones($reserva->evento) as $nombre => $valor) {
                $mensaje->line("{$nombre}: {$valor}");
            }
        }

        if ($this->motivo === 'confirmada' && $reserva->pendienteDeSenal() > 0) {
            $mensaje->line('Señal para guardar la plaza: **'.self::euros($reserva->pendienteDeSenal()).'**.');
            if ($finca->instrucciones_pago) {
                $mensaje->line("Cómo pagarla: {$finca->instrucciones_pago}");
            }
        }

        $paraOrganizador = in_array($this->motivo, ['recibida', 'cancelada_por_cliente'], true);
        if ($paraOrganizador || $reserva->id_usuario) {
            $mensaje->action('Ver la reserva', config('app.frontend_url').($paraOrganizador ? '/reservas' : '/mis-reservas'));
        }

        return $mensaje->salutation('Fuerza Natural');
    }

    /** @return array<string, string> */
    private static function condiciones(Evento $evento): array
    {
        return array_filter([
            'Especies' => implode(', ', $evento->especies ?? []),
            'Cupo' => $evento->cupo,
            'Terreno' => ['abierto' => 'Finca abierta', 'cercado' => 'Finca cercada'][$evento->terreno] ?? null,
            'Garantía' => $evento->garantia,
            'Incluye' => $evento->incluye,
        ]);
    }

    private static function euros(float|string $importe): string
    {
        $importe = (float) $importe;

        return number_format($importe, fmod($importe, 1.0) === 0.0 ? 0 : 2, ',', '.').' €';
    }
}
