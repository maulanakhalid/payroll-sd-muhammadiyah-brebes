<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $leaves = LeaveRequest::query()
            ->where('guru_id', $request->user()->guru->id)
            ->latest()
            ->paginate(10);

        return view('guru.leaves.index', compact('leaves'));
    }

    public function create(): View
    {
        return view('guru.leaves.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', Rule::in(['Izin', 'Sakit', 'Cuti'])],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'max:2000'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        $path = $request->file('lampiran')?->store('lampiran-izin', 'local');

        LeaveRequest::create([
            'guru_id' => $request->user()->guru->id,
            'jenis' => $validated['jenis'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'alasan' => $validated['alasan'],
            'lampiran_path' => $path,
            'status' => 'WAITING_APPROVAL',
        ]);

        return redirect()->route('guru.leaves.index')->with('success', 'Pengajuan izin berhasil dikirim.');
    }
}
