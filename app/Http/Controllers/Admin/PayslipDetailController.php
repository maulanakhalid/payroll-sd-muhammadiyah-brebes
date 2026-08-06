<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payslip;
use App\Models\PayslipDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PayslipDetailController extends Controller
{
    private const TYPE_OPTIONS = ['PENAMBAHAN', 'POTONGAN'];

    public function index(Request $request): View
    {
        $query = PayslipDetail::query()->with('payslip.guru.user');
        $search = $request->string('q')->trim()->toString();

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query
                    ->where('nama_komponen', 'like', "%{$search}%")
                    ->orWhereHas('payslip.guru', function ($query) use ($search): void {
                        $query
                            ->where('kode_guru', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        if (in_array($request->input('jenis'), self::TYPE_OPTIONS, true)) {
            $query->where('jenis', $request->input('jenis'));
        }

        if ($request->filled('payslip_id')) {
            $request->validate(['payslip_id' => ['integer', Rule::exists('payslips', 'id')]]);
            $query->where('payslip_id', $request->integer('payslip_id'));
        }

        $payslipDetails = $query->latest()->paginate(20)->withQueryString();

        return view('admin.payslip-details.index', [
            'payslipDetails' => $payslipDetails,
            'jenisOptions' => self::TYPE_OPTIONS,
        ]);
    }

    public function create(): View
    {
        return view('admin.payslip-details.create', [
            'payslips' => $this->payslipOptions(),
            'jenisOptions' => self::TYPE_OPTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);

        DB::transaction(function () use ($validated): void {
            $payslip = Payslip::query()->lockForUpdate()->findOrFail($validated['payslip_id']);
            $this->assertEditablePayslip($payslip);
            PayslipDetail::query()->create($validated);
            $payslip->synchronizeNetTotal($payslip->details()->lockForUpdate()->get());
        }, 3);

        return redirect()
            ->route('admin.payslip-details.index')
            ->with('success', 'Rincian slip gaji berhasil ditambahkan.');
    }

    public function edit(PayslipDetail $payslipDetail): View
    {
        $this->assertEditablePayslip($payslipDetail->payslip);

        return view('admin.payslip-details.edit', [
            'payslipDetail' => $payslipDetail,
            'payslips' => $this->payslipOptions(),
            'jenisOptions' => self::TYPE_OPTIONS,
        ]);
    }

    public function update(Request $request, PayslipDetail $payslipDetail): RedirectResponse
    {
        $validated = $this->validatedData($request);

        DB::transaction(function () use ($payslipDetail, $validated): void {
            $payslipIds = array_values(array_unique([
                (int) $payslipDetail->payslip_id,
                (int) $validated['payslip_id'],
            ]));
            sort($payslipIds);
            $payslips = Payslip::query()
                ->whereIn('id', $payslipIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($payslipIds as $payslipId) {
                $payslip = $payslips->get($payslipId);

                if (! $payslip) {
                    abort(404);
                }

                $this->assertEditablePayslip($payslip);
            }

            $lockedDetail = PayslipDetail::query()->lockForUpdate()->findOrFail($payslipDetail->id);

            if (! in_array((int) $lockedDetail->payslip_id, $payslipIds, true)) {
                throw ValidationException::withMessages([
                    'payslip_id' => 'Rincian berubah saat diproses. Silakan muat ulang halaman.',
                ]);
            }

            $lockedDetail->update($validated);

            foreach ($payslips as $lockedPayslip) {
                $lockedPayslip->synchronizeNetTotal(
                    $lockedPayslip->details()->lockForUpdate()->get(),
                );
            }
        }, 3);

        return redirect()
            ->route('admin.payslip-details.index')
            ->with('success', 'Rincian slip gaji berhasil diperbarui.');
    }

    public function destroy(PayslipDetail $payslipDetail): RedirectResponse
    {
        DB::transaction(function () use ($payslipDetail): void {
            $payslip = Payslip::query()->lockForUpdate()->findOrFail($payslipDetail->payslip_id);
            $this->assertEditablePayslip($payslip);
            $lockedDetail = PayslipDetail::query()->lockForUpdate()->findOrFail($payslipDetail->id);
            $lockedDetail->delete();
            $payslip->synchronizeNetTotal($payslip->details()->lockForUpdate()->get());
        }, 3);

        return redirect()
            ->route('admin.payslip-details.index')
            ->with('success', 'Rincian slip gaji berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'payslip_id' => ['required', 'integer', Rule::exists('payslips', 'id')],
            'nama_komponen' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::in(self::TYPE_OPTIONS)],
            'nominal' => ['required', 'numeric', 'min:0.01', 'max:9999999999999.99'],
        ]);
    }

    private function payslipOptions()
    {
        return Payslip::query()
            ->with('guru.user')
            ->whereIn('status', ['DRAFT', 'REJECTED'])
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->limit(500)
            ->get();
    }

    private function assertEditablePayslip(Payslip $payslip): void
    {
        if (! in_array($payslip->status, ['DRAFT', 'REJECTED'], true)) {
            throw ValidationException::withMessages([
                'payslip_id' => 'Rincian hanya dapat diubah pada slip draft atau yang ditolak.',
            ]);
        }
    }
}
