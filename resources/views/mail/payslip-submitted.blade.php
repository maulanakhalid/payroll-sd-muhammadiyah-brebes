<x-mail::message>
# Slip gaji menunggu persetujuan

Administrator telah mengajukan slip gaji berikut untuk ditinjau:

- **Guru:** {{ $payslip->guru->user->name }} ({{ $payslip->guru->kode_guru }})
- **Periode:** {{ \Carbon\Carbon::createFromDate($payslip->tahun, $payslip->bulan, 1)->translatedFormat('F Y') }}
- **Gaji bersih:** Rp {{ number_format((float) $payslip->total_gaji_bersih, 0, ',', '.') }}

<x-mail::button :url="$reviewUrl">
Tinjau &amp; Proses Slip
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
