<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuruBankAccountController extends Controller
{
    public function index(Request $request): View
    {
        $query = Guru::query()->with('user');
        $search = $request->string('q')->trim()->toString();

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query
                    ->where('kode_guru', 'like', "%{$search}%")
                    ->orWhere('bank_name', 'like', "%{$search}%")
                    ->orWhere('bank_account_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($query) use ($search): void {
                        $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $filter = $request->input('filter');

        if ($filter === 'complete') {
            $query
                ->whereNotNull('bank_name')
                ->whereNotNull('bank_account_number')
                ->whereNotNull('bank_account_name');
        } elseif ($filter === 'empty') {
            $query->where(function ($query): void {
                $query
                    ->whereNull('bank_name')
                    ->orWhereNull('bank_account_number')
                    ->orWhereNull('bank_account_name');
            });
        }

        $gurus = $query
            ->orderBy('kode_guru')
            ->paginate(15)
            ->withQueryString();

        return view('admin.bank-accounts.index', compact('gurus'));
    }
}
