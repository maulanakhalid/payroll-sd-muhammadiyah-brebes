<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Services\FaceMatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaceIdController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->guru->hasFaceId()) {
            return redirect()->route('portal');
        }

        return view('guru.face-id.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $guru = $request->user()->guru;

        if ($guru->hasFaceId()) {
            return redirect()->route('portal');
        }

        $decoded = json_decode((string) $request->input('descriptor'), true);
        $request->merge(['descriptor' => is_array($decoded) ? $decoded : null]);

        $validated = $request->validate([
            'descriptor' => ['required', 'array', 'size:'.FaceMatchService::DESCRIPTOR_LENGTH],
            'descriptor.*' => ['required', 'numeric'],
        ], [
            'descriptor.required' => 'Rekaman wajah belum lengkap. Ulangi pendaftaran.',
            'descriptor.array' => 'Data wajah yang ditangkap tidak valid. Coba ulangi pendaftaran.',
            'descriptor.size' => 'Data wajah yang ditangkap tidak valid. Coba ulangi pendaftaran.',
        ]);

        $guru->update([
            'face_descriptor' => $validated['descriptor'],
            'face_registered_at' => now(),
        ]);

        return redirect()
            ->route('portal')
            ->with('success', 'Face ID berhasil didaftarkan. Presensi Anda kini divalidasi wajah.');
    }
}
