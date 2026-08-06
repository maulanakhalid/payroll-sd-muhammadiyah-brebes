<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class LeaveRequestController extends Controller
{
    private const TYPE_OPTIONS = ['Izin', 'Sakit', 'Cuti'];

    private const STATUS_OPTIONS = ['WAITING_APPROVAL', 'APPROVED', 'REJECTED'];

    public function index(Request $request): View
    {
        $query = LeaveRequest::query()->with(['guru.user', 'approver']);
        $search = $request->string('q')->trim()->toString();

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query
                    ->where('alasan', 'like', "%{$search}%")
                    ->orWhereHas('guru', function ($query) use ($search): void {
                        $query
                            ->where('kode_guru', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        if (in_array($request->input('status'), self::STATUS_OPTIONS, true)) {
            $query->where('status', $request->input('status'));
        }

        if (in_array($request->input('jenis'), self::TYPE_OPTIONS, true)) {
            $query->where('jenis', $request->input('jenis'));
        }

        $leaveRequests = $query->latest()->paginate(15)->withQueryString();

        return view('admin.leave-requests.index', [
            'leaveRequests' => $leaveRequests,
            'jenisOptions' => self::TYPE_OPTIONS,
            'statusOptions' => self::STATUS_OPTIONS,
        ]);
    }

    public function create(): View
    {
        return view('admin.leave-requests.create', [
            'gurus' => $this->guruOptions(),
            'jenisOptions' => self::TYPE_OPTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $attachmentPath = $request->file('lampiran')?->store('lampiran-izin', 'local');
        unset($validated['lampiran'], $validated['remove_lampiran']);

        try {
            LeaveRequest::query()->create([
                ...$validated,
                'lampiran_path' => $attachmentPath,
                'status' => 'WAITING_APPROVAL',
                'approved_by' => null,
                'approved_at' => null,
                'rejected_at' => null,
                'rejection_note' => null,
            ]);
        } catch (Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk('local')->delete($attachmentPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.leave-requests.index')
            ->with('success', 'Pengajuan izin berhasil dibuat.');
    }

    public function edit(LeaveRequest $leaveRequest): View
    {
        $this->assertWaiting($leaveRequest);
        $leaveRequest->load(['guru.user', 'approver']);

        return view('admin.leave-requests.edit', [
            'leaveRequest' => $leaveRequest,
            'gurus' => $this->guruOptions(),
            'jenisOptions' => self::TYPE_OPTIONS,
        ]);
    }

    public function update(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $this->assertWaiting($leaveRequest);
        $validated = $this->validatedData($request);
        unset($validated['lampiran'], $validated['remove_lampiran']);
        $oldAttachment = $leaveRequest->lampiran_path;
        $newAttachment = $oldAttachment;

        if ($request->boolean('remove_lampiran')) {
            $newAttachment = null;
        }

        if ($request->hasFile('lampiran')) {
            $newAttachment = $request->file('lampiran')->store('lampiran-izin', 'local');
        }

        try {
            DB::transaction(function () use ($leaveRequest, $validated, $newAttachment): void {
                $lockedRequest = LeaveRequest::query()->lockForUpdate()->findOrFail($leaveRequest->id);
                $this->assertWaiting($lockedRequest);
                $lockedRequest->update([
                    ...$validated,
                    'lampiran_path' => $newAttachment,
                ]);
            }, 3);
        } catch (Throwable $exception) {
            if ($newAttachment && $newAttachment !== $oldAttachment) {
                Storage::disk('local')->delete($newAttachment);
            }

            throw $exception;
        }

        if ($oldAttachment && $oldAttachment !== $newAttachment) {
            foreach (['local', 'public'] as $disk) {
                Storage::disk($disk)->delete($oldAttachment);
            }
        }

        return redirect()
            ->route('admin.leave-requests.index')
            ->with('success', 'Pengajuan izin berhasil diperbarui.');
    }

    public function destroy(LeaveRequest $leaveRequest): RedirectResponse
    {
        $attachment = $leaveRequest->lampiran_path;
        DB::transaction(function () use ($leaveRequest): void {
            $lockedRequest = LeaveRequest::query()->lockForUpdate()->findOrFail($leaveRequest->id);
            $this->assertWaiting($lockedRequest);
            $lockedRequest->delete();
        }, 3);

        if ($attachment) {
            foreach (['local', 'public'] as $disk) {
                Storage::disk($disk)->delete($attachment);
            }
        }

        return redirect()
            ->route('admin.leave-requests.index')
            ->with('success', 'Pengajuan izin berhasil dihapus.');
    }

    public function approve(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $leaveRequest): void {
            $lockedRequest = LeaveRequest::query()->lockForUpdate()->findOrFail($leaveRequest->id);
            $this->assertWaiting($lockedRequest);

            $lockedRequest->update([
                'status' => 'APPROVED',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'rejected_at' => null,
                'rejection_note' => null,
            ]);
        }, 3);

        return back()->with('success', 'Pengajuan izin berhasil disetujui.');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_note' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $leaveRequest, $validated): void {
            $lockedRequest = LeaveRequest::query()->lockForUpdate()->findOrFail($leaveRequest->id);
            $this->assertWaiting($lockedRequest);

            $lockedRequest->update([
                'status' => 'REJECTED',
                'approved_by' => $request->user()->id,
                'approved_at' => null,
                'rejected_at' => now(),
                'rejection_note' => $validated['rejection_note'],
            ]);
        }, 3);

        return back()->with('success', 'Pengajuan izin berhasil ditolak.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'guru_id' => ['required', 'integer', Rule::exists('gurus', 'id')],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'jenis' => ['required', Rule::in(self::TYPE_OPTIONS)],
            'alasan' => ['required', 'string', 'max:5000'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'remove_lampiran' => ['sometimes', 'boolean'],
        ]);
    }

    private function guruOptions()
    {
        return Guru::query()->with('user')->orderBy('kode_guru')->get();
    }

    private function assertWaiting(LeaveRequest $leaveRequest): void
    {
        if ($leaveRequest->status !== 'WAITING_APPROVAL') {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengajuan yang menunggu persetujuan yang dapat diproses.',
            ]);
        }
    }
}
