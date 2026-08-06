<x-mail::message>
# Gaji Anda telah dibayarkan

Halo {{ $payslip->guru->user->name }},

Gaji Anda untuk periode **{{ \Carbon\Carbon::createFromDate($payslip->tahun, $payslip->bulan, 1)->translatedFormat('F Y') }}** sebesar **Rp {{ number_format((float) $payslip->total_gaji_bersih, 0, ',', '.') }}** telah dibayarkan pada {{ $payslip->paid_at?->translatedFormat('d F Y H:i') }}.

Bukti transfer dapat dilihat pada halaman slip gaji Anda di portal.

<x-mail::button :url="$payslipUrl">
Lihat Slip Gaji
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
