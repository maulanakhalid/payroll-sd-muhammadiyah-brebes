<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guru extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'kode_guru',
        'status_pegawai',
        'jabatan',
        'alamat',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'invited_at',
        'face_descriptor',
        'face_registered_at',
    ];

    protected function casts(): array
    {
        return [
            'invited_at' => 'datetime',
            'face_descriptor' => 'array',
            'face_registered_at' => 'datetime',
        ];
    }

    public function hasFaceId(): bool
    {
        return ! empty($this->face_descriptor);
    }

    public function hasBankAccount(): bool
    {
        return filled($this->bank_name)
            && filled($this->bank_account_number)
            && filled($this->bank_account_name);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function generateKode(): string
    {
        $prefix = 'GR-'.now()->format('Y').'-';
        $lastCode = static::query()->where('kode_guru', 'like', $prefix.'%')
            ->orderByDesc('kode_guru')->value('kode_guru');
        $lastNumber = $lastCode ? (int) str($lastCode)->afterLast('-')->toString() : 0;

        return $prefix.str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }
}
