<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Aviso ao docente quando o admin desativa ou reativa o site dele. */
class AvisoModeracao extends Mailable
{
    use Queueable;

    const ASSUNTOS = [
        'desativacao' => 'Seu site foi desativado',
        'reativacao' => 'Seu site foi reativado',
    ];

    public function __construct(
        public string $tipo,
        public string $nome,
        public ?string $motivo = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: self::ASSUNTOS[$this->tipo].' - '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.moderacao');
    }
}
