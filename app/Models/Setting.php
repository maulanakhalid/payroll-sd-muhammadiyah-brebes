<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value'];

    public function getDisplayNameAttribute(): string
    {
        return match ($this->key) {
            'school_latitude' => 'Latitude Sekolah',
            'school_longitude' => 'Longitude Sekolah',
            'attendance_radius_meters' => 'Radius Presensi',
            'late_penalty_per_incident' => 'Denda Terlambat',
            'attendance_start_time' => 'Jam Mulai Presensi',
            'attendance_end_time' => 'Batas Akhir Presensi',
            'attendance_work_days' => 'Hari Kerja Aktif',
            'attendance_late_tolerance_minutes' => 'Toleransi Keterlambatan',
            'face_match_threshold' => 'Ambang Batas Kecocokan Wajah',
            'alpa_penalty_per_day' => 'Potongan Alpa per Hari',
            'salary_payment_day' => 'Tanggal Gajian',
            'work_start_time' => 'Jam Masuk Kerja Resmi',
            'work_end_time' => 'Jam Selesai Kerja Resmi',
            default => str($this->key)->replace('_', ' ')->title()->toString(),
        };
    }

    public function getDescriptionAttribute(): string
    {
        return match ($this->key) {
            'school_latitude' => 'Titik lintang lokasi sekolah untuk validasi GPS.',
            'school_longitude' => 'Titik bujur lokasi sekolah untuk validasi GPS.',
            'attendance_radius_meters' => 'Jarak maksimal guru dari sekolah saat presensi.',
            'late_penalty_per_incident' => 'Potongan gaji untuk setiap keterlambatan.',
            'attendance_start_time' => 'Jam paling awal guru dapat mengirim presensi masuk.',
            'attendance_end_time' => 'Jam paling akhir guru dapat mengirim presensi masuk atau pulang.',
            'attendance_work_days' => 'Daftar hari kerja aktif dalam angka ISO: 1 Senin sampai 7 Minggu. Default Senin-Sabtu.',
            'attendance_late_tolerance_minutes' => 'Rentang menit sejak presensi dibuka sebelum presensi masuk dinilai Terlambat. Melewati toleransi tetap Terlambat, bukan Alpa.',
            'face_match_threshold' => 'Jarak maksimal antar sidik wajah agar presensi dianggap cocok. Makin kecil makin ketat.',
            'alpa_penalty_per_day' => 'Potongan gaji untuk setiap hari Alpa (tanpa kabar) saat payroll dihitung.',
            'salary_payment_day' => 'Tanggal jatuh tempo pembayaran gaji setiap bulan. Guru dapat follow up setelah tanggal ini jika slip sudah disetujui tetapi belum dibayar.',
            'work_start_time' => 'Jam masuk kerja resmi. Digunakan sebagai acuan status kehadiran dan deteksi pulang awal.',
            'work_end_time' => 'Jam selesai kerja resmi (8 jam dari jam masuk). Guru yang presensi pulang sebelum jam ini wajib memberikan keterangan.',
            default => 'Pengaturan sistem.',
        };
    }

    public function getValueLabelAttribute(): string
    {
        return match ($this->key) {
            'attendance_radius_meters' => 'Radius maksimal dalam meter',
            'late_penalty_per_incident' => 'Nominal denda',
            'attendance_start_time' => 'Jam mulai',
            'attendance_end_time' => 'Jam berakhir',
            'attendance_work_days' => 'Hari aktif',
            'attendance_late_tolerance_minutes' => 'Toleransi dalam menit',
            'face_match_threshold' => 'Ambang batas (0.3–0.6)',
            'alpa_penalty_per_day' => 'Nominal potongan per hari',
            'salary_payment_day' => 'Tanggal dalam bulan',
            'work_start_time' => 'Jam masuk kerja',
            'work_end_time' => 'Jam selesai kerja',
            default => 'Nilai',
        };
    }

    public function getValueHelperAttribute(): string
    {
        return match ($this->key) {
            'school_latitude' => 'Contoh: -6.200000',
            'school_longitude' => 'Contoh: 106.816666',
            'attendance_radius_meters' => 'Contoh: 100 berarti guru harus berada dalam radius 100 meter dari sekolah.',
            'late_penalty_per_incident' => 'Contoh: 10000 berarti potongan Rp10.000 setiap terlambat.',
            'attendance_start_time' => 'Contoh: 07:00 berarti presensi belum dapat dikirim sebelum pukul 07:00.',
            'attendance_end_time' => 'Contoh: 14:00 berarti presensi masuk dan pulang ditutup setelah pukul 14:00.',
            'attendance_work_days' => 'Contoh: 1,2,3,4,5,6 berarti Senin sampai Sabtu. Minggu adalah 7.',
            'attendance_late_tolerance_minutes' => 'Contoh: 30 berarti presensi masuk setelah 07:30 berstatus Terlambat jika presensi dibuka pukul 07:00.',
            'face_match_threshold' => 'Contoh: 0.5. Nilai lazim antara 0.3 (sangat ketat) hingga 0.6 (longgar).',
            'alpa_penalty_per_day' => 'Contoh: 50000 berarti potongan Rp50.000 per hari Alpa. Isi 0 untuk menonaktifkan.',
            'salary_payment_day' => 'Isi 1 sampai 31. Jika bulan lebih pendek, sistem memakai tanggal terakhir bulan itu.',
            'work_start_time' => 'Contoh: 07:00. Jam masuk kerja resmi sebagai acuan status Hadir/Terlambat dan deteksi pulang awal.',
            'work_end_time' => 'Contoh: 15:00. Jam selesai kerja resmi (biasanya 8 jam setelah jam masuk). Guru yang checkout sebelum jam ini wajib isi keterangan.',
            default => 'Isi nilai pengaturan.',
        };
    }
}
