<?php

// app/Mail/VueloNotificationMail.php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class VueloNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $tipo;
    public $vuelo;
    public $alumno;

    public function __construct($tipo, $vuelo, $alumno)
    {
        $this->tipo = $tipo;
        $this->vuelo = $vuelo;
        $this->alumno = $alumno;
    }

    public function build()
    {
        $subject = $this->getSubject();
        
        return $this->subject($subject)
                    ->view('emails.vuelo-notification')
                    ->with([
                        'tipo' => $this->tipo,
                        'vuelo' => $this->vuelo,
                        'alumno' => $this->alumno,
                    ]);
    }

    private function getSubject()
    {
        switch ($this->tipo) {
            case 'asignado':
                return '✈️ Nuevo Vuelo Asignado';
            case 'modificado':
                return '📝 Vuelo Modificado';
            case 'cancelado':
                return '❌ Vuelo Cancelado';
            case 'recordatorio':
                return '⏰ Recordatorio de Vuelo';
            default:
                return 'Notificación de Vuelo';
        }
    }
}