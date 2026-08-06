<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payslip extends Model
{
    use HasFactory;

    protected $fillable = [
        'guru_id',
        'bulan',
        'tahun',
        'total_kehadiran',
        'total_terlambat',
        'total_jtm',
        'total_gaji_bersih',
        'status', // DRAFT, APPROVED, PAID
        'submitted_at',
        'approved_by',
        'approved_at',
        'rejected_at',
        'rejection_note',
        'paid_at',
        'payment_proof_path',
        'payment_note',
        'payment_followed_up_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'paid_at' => 'datetime',
            'payment_followed_up_at' => 'datetime',
            'total_gaji_bersih' => 'decimal:2',
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(PayslipDetail::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function calculatedNetTotal(iterable $details): float
    {
        $total = 0.0;

        foreach ($details as $detail) {
            $nominal = (float) $detail->nominal;
            $total += $detail->jenis === 'POTONGAN' ? -$nominal : $nominal;
        }

        return round($total, 2);
    }

    public function synchronizeNetTotal(iterable $details): float
    {
        $total = $this->calculatedNetTotal($details);
        $this->update(['total_gaji_bersih' => $total]);

        return $total;
    }

    public static function configuredPaymentDay(): int
    {
        $day = (int) (Setting::query()
            ->where('key', 'salary_payment_day')
            ->value('value') ?? 25);

        return min(31, max(1, $day));
    }

    public function paymentDueDate(?int $paymentDay = null): Carbon
    {
        $period = Carbon::createFromDate((int) $this->tahun, (int) $this->bulan, 1);
        $day = min($paymentDay ?? self::configuredPaymentDay(), $period->daysInMonth);

        return $period->copy()->day($day)->endOfDay();
    }

    public function isPaymentDue(?int $paymentDay = null): bool
    {
        return now()->greaterThanOrEqualTo($this->paymentDueDate($paymentDay));
    }

    public function canBeFollowedUpByTeacher(?int $paymentDay = null): bool
    {
        return $this->status === 'APPROVED'
            && $this->paid_at === null
            && $this->payment_followed_up_at === null
            && $this->isPaymentDue($paymentDay);
    }
}
