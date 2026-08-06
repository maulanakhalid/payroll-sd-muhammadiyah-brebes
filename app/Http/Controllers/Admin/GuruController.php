<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\GuruInvitationMail;
use App\Models\Guru;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuruController extends Controller
{
    private const STATUS_OPTIONS = ['Tetap', 'Kontrak', 'Honorer'];

    private const JABATAN_OPTIONS = [
        'Kepala Sekolah',
        'Wali Kelas 1',
        'Wali Kelas 2',
        'Wali Kelas 3',
        'Wali Kelas 4',
        'Wali Kelas 5',
        'Wali Kelas 6',
        'Pengajar',
    ];

    public function index(Request $request): View
    {
        $query = Guru::query()->with('user');
        $search = $request->string('q')->trim()->toString();

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query
                    ->where('kode_guru', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($query) use ($search): void {
                        $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if (in_array($request->input('status_pegawai'), self::STATUS_OPTIONS, true)) {
            $query->where('status_pegawai', $request->input('status_pegawai'));
        }

        if (in_array($request->input('jabatan'), self::JABATAN_OPTIONS, true)) {
            $query->where('jabatan', $request->input('jabatan'));
        }

        $gurus = $query->orderByDesc('kode_guru')->paginate(15)->withQueryString();
        $statusCounts = Guru::query()
            ->selectRaw('status_pegawai, COUNT(*) AS total')
            ->groupBy('status_pegawai')
            ->pluck('total', 'status_pegawai');

        return view('admin.gurus.index', [
            'gurus' => $gurus,
            'statusCounts' => $statusCounts,
            'statusPegawaiOptions' => self::STATUS_OPTIONS,
            'jabatanOptions' => self::JABATAN_OPTIONS,
        ]);
    }

    public function create(): View
    {
        return view('admin.gurus.create', [
            'generatedCode' => Guru::generateKode(),
            'statusPegawaiOptions' => self::STATUS_OPTIONS,
            'jabatanOptions' => self::JABATAN_OPTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateGuru($request);
        $password = Str::password(12);

        $guru = DB::transaction(function () use ($validated, $password): Guru {
            $user = User::query()->create([
                'name' => $validated['nama_guru'],
                'email' => $validated['email'],
                'password' => $password,
                'role' => $this->roleForJabatan($validated['jabatan']),
            ]);

            return Guru::query()->create([
                'user_id' => $user->id,
                'kode_guru' => Guru::generateKode(),
                'status_pegawai' => $validated['status_pegawai'],
                'jabatan' => $validated['jabatan'],
                'alamat' => $validated['alamat'],
            ]);
        }, 3);

        Mail::to($guru->user->email)->send(new GuruInvitationMail($guru, $password));
        $guru->update(['invited_at' => now()]);

        return redirect()
            ->route('admin.gurus.index')
            ->with('success', 'Akun guru dibuat dan undangan berhasil dikirim.');
    }

    public function edit(Guru $guru): View
    {
        $guru->load('user');

        return view('admin.gurus.edit', [
            'guru' => $guru,
            'statusPegawaiOptions' => self::STATUS_OPTIONS,
            'jabatanOptions' => self::JABATAN_OPTIONS,
        ]);
    }

    public function update(Request $request, Guru $guru): RedirectResponse
    {
        $validated = $this->validateGuru($request, $guru);

        DB::transaction(function () use ($guru, $validated): void {
            $guru->user->update([
                'name' => $validated['nama_guru'],
                'email' => $validated['email'],
                'role' => $this->roleForJabatan($validated['jabatan']),
            ]);
            $guru->update([
                'status_pegawai' => $validated['status_pegawai'],
                'jabatan' => $validated['jabatan'],
                'alamat' => $validated['alamat'],
            ]);
        }, 3);

        return redirect()
            ->route('admin.gurus.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        DB::transaction(function () use ($guru): void {
            $guru->user()->firstOrFail()->delete();
        }, 3);

        return redirect()
            ->route('admin.gurus.index')
            ->with('success', 'Akun guru beserta data terkait berhasil dihapus.');
    }

    public function invite(Guru $guru): RedirectResponse
    {
        $guru->load('user');
        $password = Str::password(12);

        $guru->user->update(['password' => Hash::make($password)]);
        Mail::to($guru->user->email)->send(new GuruInvitationMail($guru, $password));
        $guru->update(['invited_at' => now()]);

        return back()->with('success', 'Undangan dan kata sandi sementara baru berhasil dikirim.');
    }

    /**
     * @return array{nama_guru: string, email: string, status_pegawai: string, jabatan: string, alamat: string}
     */
    private function validateGuru(Request $request, ?Guru $guru = null): array
    {
        return $request->validate([
            'nama_guru' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($guru?->user_id),
            ],
            'status_pegawai' => ['required', Rule::in(self::STATUS_OPTIONS)],
            'jabatan' => ['required', Rule::in(self::JABATAN_OPTIONS)],
            'alamat' => ['required', 'string', 'max:5000'],
        ]);
    }

    private function roleForJabatan(string $jabatan): string
    {
        return $jabatan === 'Kepala Sekolah' ? 'kepsek' : 'guru';
    }
}
