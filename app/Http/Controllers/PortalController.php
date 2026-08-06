<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return match ($request->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'kepsek' => redirect()->route('kepsek.dashboard'),
            'guru' => redirect()->route('guru.dashboard'),
            default => abort(403, 'Akun ini tidak memiliki akses portal.'),
        };
    }
}
