<x-mail::message>
# Slip gaji Anda disetujui

Halo {{ $payslip->guru->user->name }},

Slip gaji Anda untuk periode **{{ \Carbon\Carbon::createFromDate($payslip->tahun, $payslip->bulan, 1)->translatedFormat('F Y') }}** telah disetujui kepala sekolah dengan nilai bersih **Rp {{ number_format((float) $payslip->total_gaji_bersih, 0, ',', '.') }}**.

Pembayaran akan diproses oleh administrator. Anda akan menerima email lagi setelah gaji dibayarkan.

<x-mail::button :url="$payslipUrl">
Lihat Slip Gaji
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
