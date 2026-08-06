<?php

namespace App\Mail;

use App\Models\Guru;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GuruInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Guru $guru, public string $plainPassword) {}

    public function envelope(): Envelope
    {
        $accountType = $this->guru->user->role === 'kepsek' ? 'Kepala Sekolah' : 'Guru';

        return new Envelope(subject: "Undangan Akun {$accountType} - ".config('app.name'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.guru-invitation',
            with: [
                'loginUrl' => route('login'),
                'panelName' => 'Portal Payroll Sekolah',
                'accountName' => $this->guru->user->role === 'kepsek' ? 'Kepala Sekolah' : 'Guru',
            ],
        );
    }
}
