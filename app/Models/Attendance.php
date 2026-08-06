<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'guru_id',
        'tanggal',
        'jam_masuk',
        'jam_keluar',
        'status', // Hadir, Terlambat, Alpa, Izin, Sakit, Cuti
        'lat_masuk',
        'long_masuk',
        'lat_keluar',
        'long_keluar',
        'foto_masuk',
        'foto_keluar',
        'keterangan_terlambat',    // Catatan keterlambatan (diisi saat checkout)
        'keterangan_pulang_awal',  // Alasan pulang sebelum jam kerja selesai
        'bukti_pulang_awal',       // Path file bukti pulang awal
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'lat_masuk' => 'decimal:7',
            'long_masuk' => 'decimal:7',
            'lat_keluar' => 'decimal:7',
            'long_keluar' => 'decimal:7',
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }
}
