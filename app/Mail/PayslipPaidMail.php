<?php

namespace App\Mail;

use App\Models\Payslip;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PayslipPaidMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payslip $payslip) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Gaji Anda Telah Dibayarkan - '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.payslip-paid',
            with: [
                'payslipUrl' => route('guru.payslips.show', $this->payslip),
            ],
        );
    }
}
