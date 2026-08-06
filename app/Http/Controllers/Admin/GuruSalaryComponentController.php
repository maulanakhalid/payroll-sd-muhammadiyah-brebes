<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\GuruSalaryComponent;
use App\Models\SalaryComponent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuruSalaryComponentController extends Controller
{
    public function index(Request $request): View
    {
        $query = GuruSalaryComponent::query()->with(['guru.user', 'component']);
        $search = $request->string('q')->trim()->toString();

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query
                    ->whereHas('component', fn ($query) => $query->where('nama_komponen', 'like', "%{$search}%"))
                    ->orWhereHas('guru', function ($query) use ($search): void {
                        $query
                            ->where('kode_guru', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        if ($request->filled('guru_id')) {
            $request->validate(['guru_id' => ['integer', Rule::exists('gurus', 'id')]]);
            $query->where('guru_id', $request->integer('guru_id'));
        }

        if ($request->filled('salary_component_id')) {
            $request->validate([
                'salary_component_id' => ['integer', Rule::exists('salary_components', 'id')],
            ]);
            $query->where('salary_component_id', $request->integer('salary_component_id'));
        }

        $guruSalaryComponents = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.guru-salary-components.index', [
            'guruSalaryComponents' => $guruSalaryComponents,
            'gurus' => $this->guruOptions(),
            'components' => $this->componentOptions(),
        ]);
    }

    public function create(): View
    {
        return view('admin.guru-salary-components.create', [
            'gurus' => $this->guruOptions(),
            'components' => $this->componentOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        GuruSalaryComponent::query()->create($this->validatedData($request));

        return redirect()
            ->route('admin.guru-salary-components.index')
            ->with('success', 'Nominal khusus guru berhasil ditambahkan.');
    }

    public function edit(GuruSalaryComponent $guruSalaryComponent): View
    {
        return view('admin.guru-salary-components.edit', [
            'guruSalaryComponent' => $guruSalaryComponent,
            'gurus' => $this->guruOptions(),
            'components' => $this->componentOptions(),
        ]);
    }

    public function update(
        Request $request,
        GuruSalaryComponent $guruSalaryComponent,
    ): RedirectResponse {
        $guruSalaryComponent->update($this->validatedData($request, $guruSalaryComponent));

        return redirect()
            ->route('admin.guru-salary-components.index')
            ->with('success', 'Nominal khusus guru berhasil diperbarui.');
    }

    public function destroy(GuruSalaryComponent $guruSalaryComponent): RedirectResponse
    {
        $guruSalaryComponent->delete();

        return redirect()
            ->route('admin.guru-salary-components.index')
            ->with('success', 'Nominal khusus guru berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(
        Request $request,
        ?GuruSalaryComponent $guruSalaryComponent = null,
    ): array {
        return $request->validate([
            'guru_id' => ['required', 'integer', Rule::exists('gurus', 'id')],
            'salary_component_id' => [
                'required',
                'integer',
                Rule::exists('salary_components', 'id'),
                Rule::unique('guru_salary_components', 'salary_component_id')
                    ->where(fn ($query) => $query->where('guru_id', $request->input('guru_id')))
                    ->ignore($guruSalaryComponent?->id),
            ],
            'nominal_override' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
        ], [
            'salary_component_id.unique' => 'Guru tersebut sudah memiliki pengaturan untuk komponen ini.',
        ]);
    }

    private function guruOptions()
    {
        return Guru::query()->with('user')->orderBy('kode_guru')->get();
    }

    private function componentOptions()
    {
        return SalaryComponent::query()->orderBy('nama_komponen')->get();
    }
}
