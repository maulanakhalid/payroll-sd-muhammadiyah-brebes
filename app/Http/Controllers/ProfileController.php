<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()->load('guru')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($request->user()->id),
            ],
        ];

        if ($request->user()->guru) {
            $rules += [
                'bank_name' => ['nullable', 'string', 'max:100', 'required_with:bank_account_number,bank_account_name'],
                'bank_account_number' => ['nullable', 'string', 'max:50', 'regex:/^[0-9 .-]+$/', 'required_with:bank_name,bank_account_name'],
                'bank_account_name' => ['nullable', 'string', 'max:255', 'required_with:bank_name,bank_account_number'],
            ];
        }

        $validated = $request->validate($rules, [
            'bank_name.required_with' => 'Nama bank wajib diisi jika data rekening lain diisi.',
            'bank_account_number.required_with' => 'Nomor rekening wajib diisi jika data rekening lain diisi.',
            'bank_account_number.regex' => 'Nomor rekening hanya boleh berisi angka, spasi, titik, atau tanda hubung.',
            'bank_account_name.required_with' => 'Nama pemilik rekening wajib diisi jika data rekening lain diisi.',
        ]);

        $request->user()->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if ($request->user()->guru) {
            $request->user()->guru->update([
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_account_name' => $validated['bank_account_name'] ?? null,
            ]);
        }

        return back()->with('success', 'Profil dan data rekening berhasil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
