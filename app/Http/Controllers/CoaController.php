<?php

namespace App\Http\Controllers;

use App\Models\Coa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CoaController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'active', 'inactive'])],
        ]);
        $search = $filters['search'] ?? null;
        $status = $filters['status'] ?? 'all';

        $accounts = Coa::query()
            ->when($search, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('kode_akun', 'like', "%{$search}%")
                        ->orWhere('nama_akun', 'like', "%{$search}%");
                });
            })
            ->when($status !== 'all', function ($query) use ($status): void {
                $query->where('is_active', $status === 'active');
            })
            ->orderBy('kode_akun')
            ->paginate(15)
            ->withQueryString();

        return view('coa.index', compact('accounts', 'search', 'status'));
    }

    public function create(): View
    {
        return $this->form();
    }

    public function store(Request $request): RedirectResponse
    {
        Coa::query()->create($this->validateAccount($request, true));

        return redirect()
            ->route($this->routeName('index'))
            ->with('status', 'Akun COA berhasil ditambahkan.');
    }

    public function edit(Coa $coa): View
    {
        return $this->form($coa);
    }

    public function update(Request $request, Coa $coa): RedirectResponse
    {
        $coa->update($this->validateAccount($request, false));

        return redirect()
            ->route($this->routeName('index'))
            ->with('status', 'Akun COA berhasil diperbarui.');
    }

    public function toggleStatus(Coa $coa): RedirectResponse
    {
        $coa->update(['is_active' => ! $coa->is_active]);

        return redirect()
            ->route($this->routeName('index'))
            ->with('status', $coa->is_active
                ? 'Akun COA berhasil diaktifkan.'
                : 'Akun COA berhasil dinonaktifkan.');
    }

    private function form(?Coa $coa = null): View
    {
        return view('coa.form', [
            'coa' => $coa,
            'accountTypes' => Coa::ACCOUNT_TYPES,
            'normalBalances' => Coa::NORMAL_BALANCES,
            'integrationRoles' => Coa::INTEGRATION_ROLES,
            'routePrefix' => $this->routeName(''),
        ]);
    }

    private function validateAccount(Request $request, bool $creating): array
    {
        $rules = [
            'nama_akun' => ['required', 'string', 'max:100'],
            'jenis_akun' => ['required', Rule::in(Coa::ACCOUNT_TYPES)],
            'posisi_normal' => ['required', Rule::in(Coa::NORMAL_BALANCES)],
            'peran_integrasi' => [
                'nullable',
                Rule::in(array_keys(Coa::INTEGRATION_ROLES)),
                Rule::unique('coa', 'peran_integrasi')->ignore($request->route('coa'), 'kode_akun'),
            ],
        ];

        if ($creating) {
            $rules['kode_akun'] = [
                'required',
                'string',
                'max:10',
                Rule::unique('coa', 'kode_akun'),
            ];
        }

        return $request->validate($rules);
    }

    private function routeName(string $name): string
    {
        $prefix = request()->routeIs('owner.*') ? 'owner.coa' : 'employee.coa';

        return $name === '' ? $prefix : "{$prefix}.{$name}";
    }
}
