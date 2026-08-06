<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryComponent extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_komponen', // e.g. Gaji Pokok, Tunjangan Istri, Tarif JTM, Potongan BPJS
        'jenis', // 'TETAP', 'VARIABEL_PER_HARI', 'VARIABEL_PER_JTM', 'POTONGAN', dll
        'default_nominal', // Jika ada
    ];
}
