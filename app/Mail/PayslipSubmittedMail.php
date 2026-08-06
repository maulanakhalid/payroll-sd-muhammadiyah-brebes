<?php

namespace App\Mail;

use App\Models\Payslip;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PayslipSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payslip $payslip) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Slip Gaji Menunggu Persetujuan - '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.payslip-submitted',
            with: [
                'reviewUrl' => route('kepsek.payslips.show', $this->payslip),
            ],
        );
    }
}
