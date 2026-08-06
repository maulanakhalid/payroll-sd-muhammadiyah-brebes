<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Slip Gaji {{ $payslip->guru->user->name }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; padding: 28px 34px; }
        .kop { border-bottom: 3px double #17233c; padding-bottom: 14px; }
        .kop table { width: 100%; }
        .kop .logo { width: 58px; height: 58px; background: #17233c; color: #ffbe3f; text-align: center; vertical-align: middle; font-size: 20px; font-weight: bold; border-radius: 8px; }
        .kop h1 { font-size: 18px; color: #17233c; }
        .kop p { font-size: 10px; color: #64748b; margin-top: 3px; }
        .title { text-align: center; margin: 18px 0 4px; }
        .title h2 { font-size: 15px; text-transform: uppercase; letter-spacing: 2px; color: #17233c; text-decoration: underline; }
        .title p { font-size: 11px; color: #475569; margin-top: 4px; }
        .meta { width: 100%; margin-top: 14px; }
        .meta td { padding: 2.5px 0; font-size: 11.5px; vertical-align: top; }
        .meta .label { width: 130px; color: #64748b; }
        .meta .sep { width: 10px; }
        .details { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .details th { background: #17233c; color: #ffffff; font-size: 10.5px; text-transform: uppercase; letter-spacing: 1px; padding: 7px 10px; text-align: left; }
        .details th.num, .details td.num { text-align: right; }
        .details td { border-bottom: 1px solid #e2e8f0; padding: 7px 10px; font-size: 11.5px; }
        .details .potongan { color: #dc2626; }
        .total-row td { border-top: 2px solid #17233c; border-bottom: none; font-weight: bold; font-size: 13px; padding-top: 10px; color: #17233c; }
        .footer { margin-top: 26px; width: 100%; }
        .footer td { width: 50%; vertical-align: top; font-size: 11px; }
        .sign { text-align: center; }
        .sign .space { height: 58px; }
        .sign .name { font-weight: bold; text-decoration: underline; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 10px; font-weight: bold; }
        .badge-paid { background: #dcfce7; color: #166534; }
        .badge-approved { background: #fef9c3; color: #854d0e; }
        .note { margin-top: 22px; font-size: 9.5px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="kop">
        <table>
            <tr>
                <td style="width:70px;"><div class="logo"><br>PS</div></td>
                <td>
                    <h1>{{ config('app.name') }}</h1>
                    <p>Portal Payroll Sekolah &mdash; Dokumen slip gaji resmi yang diterbitkan sistem</p>
                </td>
                <td style="text-align:right; vertical-align:top;">
                    <span class="badge {{ $payslip->status === 'PAID' ? 'badge-paid' : 'badge-approved' }}">
                        {{ $payslip->status === 'PAID' ? 'SUDAH DIBAYAR' : 'DISETUJUI' }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <div class="title">
        <h2>Slip Gaji</h2>
        <p>Periode {{ \Carbon\Carbon::createFromDate($payslip->tahun, $payslip->bulan, 1)->translatedFormat('F Y') }} &mdash; Slip #{{ $payslip->id }}</p>
    </div>

    <table class="meta">
        <tr><td class="label">Nama</td><td class="sep">:</td><td><strong>{{ $payslip->guru->user->name }}</strong></td>
            <td class="label">Total Kehadiran</td><td class="sep">:</td><td>{{ $payslip->total_kehadiran }} hari</td></tr>
        <tr><td class="label">Kode Guru</td><td class="sep">:</td><td>{{ $payslip->guru->kode_guru }}</td>
            <td class="label">Total Terlambat</td><td class="sep">:</td><td>{{ $payslip->total_terlambat }} kali</td></tr>
        <tr><td class="label">Jabatan</td><td class="sep">:</td><td>{{ $payslip->guru->jabatan }}</td>
            <td class="label">Total JTM</td><td class="sep">:</td><td>{{ $payslip->total_jtm }} jam</td></tr>
        <tr><td class="label">Status Pegawai</td><td class="sep">:</td><td>{{ $payslip->guru->status_pegawai }}</td>
            <td class="label">Tanggal Terbit</td><td class="sep">:</td><td>{{ now()->translatedFormat('d F Y') }}</td></tr>
    </table>

    <table class="details">
        <thead>
            <tr>
                <th style="width:40px;">No</th>
                <th>Komponen</th>
                <th style="width:110px;">Jenis</th>
                <th class="num" style="width:130px;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($payslip->details as $detail)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $detail->nama_komponen }}</td>
                    <td>{{ $detail->jenis === 'POTONGAN' ? 'Potongan' : 'Penambahan' }}</td>
                    <td class="num {{ $detail->jenis === 'POTONGAN' ? 'potongan' : '' }}">
                        {{ $detail->jenis === 'POTONGAN' ? '-' : '' }} Rp {{ number_format((float) $detail->nominal, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="3">Gaji Bersih Diterima</td>
                <td class="num">Rp {{ number_format((float) $payslip->total_gaji_bersih, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="footer">
        <tr>
            <td>
                @if ($payslip->status === 'PAID' && $payslip->paid_at)
                    Dibayarkan pada {{ $payslip->paid_at->translatedFormat('d F Y H:i') }}.<br>
                @endif
                @if ($payslip->payment_note)
                    Catatan pembayaran: {{ $payslip->payment_note }}
                @endif
            </td>
            <td class="sign">
                Brebes, {{ ($payslip->approved_at ?? now())->translatedFormat('d F Y') }}<br>
                Kepala Sekolah
                <div class="space"></div>
                <span class="name">{{ $payslip->approver?->name ?? '(..............................)' }}</span>
            </td>
        </tr>
    </table>

    <p class="note">
        Dokumen ini diterbitkan otomatis oleh sistem {{ config('app.name') }} pada {{ now()->translatedFormat('d F Y H:i') }} dan sah tanpa tanda tangan basah.
    </p>
</body>
</html>
