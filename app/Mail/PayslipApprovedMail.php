<?php

namespace App\Mail;

use App\Models\Payslip;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PayslipApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payslip $payslip) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Slip Gaji Anda Telah Disetujui - '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.payslip-approved',
            with: [
                'payslipUrl' => route('guru.payslips.show', $this->payslip),
            ],
        );
    }
}
