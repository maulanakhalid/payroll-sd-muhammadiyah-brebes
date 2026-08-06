<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SalaryComponent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalaryComponentController extends Controller
{
    private const TYPE_OPTIONS = ['TETAP', 'PER_HARI', 'PER_JTM', 'POTONGAN'];

    public function index(Request $request): View
    {
        $query = SalaryComponent::query();
        $search = $request->string('q')->trim()->toString();

        if ($search !== '') {
            $query->where('nama_komponen', 'like', "%{$search}%");
        }

        if (in_array($request->input('jenis'), self::TYPE_OPTIONS, true)) {
            $query->where('jenis', $request->input('jenis'));
        }

        $salaryComponents = $query
            ->orderBy('nama_komponen')
            ->paginate(15)
            ->withQueryString();

        return view('admin.salary-components.index', [
            'salaryComponents' => $salaryComponents,
            'jenisOptions' => self::TYPE_OPTIONS,
        ]);
    }

    public function create(): View
    {
        return view('admin.salary-components.create', [
            'jenisOptions' => self::TYPE_OPTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        SalaryComponent::query()->create($this->validatedData($request));

        return redirect()
            ->route('admin.salary-components.index')
            ->with('success', 'Komponen gaji berhasil ditambahkan.');
    }

    public function edit(SalaryComponent $salaryComponent): View
    {
        return view('admin.salary-components.edit', [
            'salaryComponent' => $salaryComponent,
            'jenisOptions' => self::TYPE_OPTIONS,
        ]);
    }

    public function update(Request $request, SalaryComponent $salaryComponent): RedirectResponse
    {
        $salaryComponent->update($this->validatedData($request));

        return redirect()
            ->route('admin.salary-components.index')
            ->with('success', 'Komponen gaji berhasil diperbarui.');
    }

    public function destroy(SalaryComponent $salaryComponent): RedirectResponse
    {
        $salaryComponent->delete();

        return redirect()
            ->route('admin.salary-components.index')
            ->with('success', 'Komponen gaji berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'nama_komponen' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::in(self::TYPE_OPTIONS)],
            'default_nominal' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ]);
    }
}
