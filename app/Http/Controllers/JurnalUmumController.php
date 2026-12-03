<?php

namespace App\Http\Controllers;

use App\Models\Coa;
use App\Models\DetailJurnal;
use App\Models\JurnalUmum;
use App\Services\CodeGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JurnalUmumController extends Controller
{
    public function index(Request $request): View
    {
        $toRules = ['nullable', 'date'];
        if ($request->filled('from')) {
            $toRules[] = 'after_or_equal:from';
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => $toRules,
            'status' => ['nullable', Rule::in(['all', JurnalUmum::STATUS_DRAFT, JurnalUmum::STATUS_POSTED])],
            'source' => ['nullable', Rule::in(['all', 'manual', 'pembelian', 'penjualan', 'legacy'])],
        ]);
        $status = $filters['status'] ?? 'all';
        $source = $filters['source'] ?? 'all';

        $journals = JurnalUmum::query()
            ->withCount('details')
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('nomor_jurnal', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->when($filters['from'] ?? null, fn ($query, string $date) => $query->whereDate('tanggal_jurnal', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, string $date) => $query->whereDate('tanggal_jurnal', '<=', $date))
            ->when($status !== 'all', fn ($query) => $query->where('status_jurnal', $status))
            ->when($source !== 'all', fn ($query) => $query->where('sumber_transaksi', $source))
            ->orderByDesc('tanggal_jurnal')
            ->orderByDesc('id_jurnal')
            ->paginate(15)
            ->withQueryString();

        return view('jurnal.index', [
            'journals' => $journals,
            'filters' => $filters,
            'status' => $status,
            'source' => $source,
            'routePrefix' => $this->routePrefix(),
        ]);
    }

    public function create(): View
    {
        return $this->form();
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateJournal($request);
        $this->ensureAccountsAreActive($data['details']);

        $journal = DB::transaction(function () use ($data): JurnalUmum {
            $totals = $this->totals($data['details']);
            $firstAccount = Coa::query()->findOrFail($data['details'][0]['kode_akun']);
            $journal = JurnalUmum::query()->create([
                'nomor_jurnal' => CodeGeneratorService::generate('jurnal_umum', now()->format('ym')),
                'tanggal_jurnal' => $data['tanggal_jurnal'],
                'keterangan' => $data['keterangan'],
                'sumber_transaksi' => 'manual',
                'total_debit' => $totals['debit'],
                'total_kredit' => $totals['kredit'],
                'status_jurnal' => JurnalUmum::STATUS_DRAFT,
                'source_event_key' => null,
                'kode_akun' => $firstAccount->kode_akun,
                'no_akun' => $firstAccount->kode_akun,
                'nama_akun' => $firstAccount->nama_akun,
                'debit' => $totals['debit'],
                'kredit' => $totals['kredit'],
            ]);

            $this->replaceDetails($journal, $data['details']);

            return $journal;
        });

        return redirect()
            ->route($this->routePrefix().'.show', $journal)
            ->with('status', 'Jurnal draft berhasil disimpan. Periksa keseimbangan sebelum mem-posting.');
    }

    public function show(JurnalUmum $jurnalUmum): View
    {
        $jurnalUmum->load('details.coa');

        return view('jurnal.show', [
            'journal' => $jurnalUmum,
            'routePrefix' => $this->routePrefix(),
        ]);
    }

    public function edit(JurnalUmum $jurnalUmum): View
    {
        abort_unless(
            $jurnalUmum->status_jurnal === JurnalUmum::STATUS_DRAFT
                && $jurnalUmum->sumber_transaksi === 'manual',
            409
        );

        return $this->form($jurnalUmum);
    }

    public function update(Request $request, JurnalUmum $jurnalUmum): RedirectResponse
    {
        abort_unless(
            $jurnalUmum->status_jurnal === JurnalUmum::STATUS_DRAFT
                && $jurnalUmum->sumber_transaksi === 'manual',
            409
        );

        $data = $this->validateJournal($request);
        $this->ensureAccountsAreActive($data['details']);

        DB::transaction(function () use ($jurnalUmum, $data): void {
            $journal = JurnalUmum::query()
                ->whereKey($jurnalUmum->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $journal->status_jurnal === JurnalUmum::STATUS_DRAFT
                    && $journal->sumber_transaksi === 'manual',
                409
            );

            $totals = $this->totals($data['details']);
            $firstAccount = Coa::query()->findOrFail($data['details'][0]['kode_akun']);
            $journal->update([
                'tanggal_jurnal' => $data['tanggal_jurnal'],
                'keterangan' => $data['keterangan'],
                'total_debit' => $totals['debit'],
                'total_kredit' => $totals['kredit'],
                'kode_akun' => $firstAccount->kode_akun,
                'no_akun' => $firstAccount->kode_akun,
                'nama_akun' => $firstAccount->nama_akun,
                'debit' => $totals['debit'],
                'kredit' => $totals['kredit'],
            ]);

            $this->replaceDetails($journal, $data['details']);
        });

        return redirect()
            ->route($this->routePrefix().'.show', $jurnalUmum)
            ->with('status', 'Jurnal draft berhasil diperbarui.');
    }

    public function post(JurnalUmum $jurnalUmum): RedirectResponse
    {
        DB::transaction(function () use ($jurnalUmum): void {
            $journal = JurnalUmum::query()
                ->whereKey($jurnalUmum->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($journal->status_jurnal !== JurnalUmum::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'journal' => 'Hanya jurnal draft yang dapat diposting.',
                ]);
            }

            $details = $journal->details()->get();
            if ($details->count() < 2) {
                throw ValidationException::withMessages([
                    'journal' => 'Jurnal harus memiliki minimal dua baris detail.',
                ]);
            }

            $debitCents = 0;
            $creditCents = 0;
            foreach ($details as $detail) {
                $debit = $this->toCents($detail->debit);
                $credit = $this->toCents($detail->kredit);
                if (($debit > 0) === ($credit > 0)) {
                    throw ValidationException::withMessages([
                        'journal' => 'Setiap baris harus berisi debit atau kredit saja dan nilainya harus positif.',
                    ]);
                }

                $debitCents += $debit;
                $creditCents += $credit;
            }

            if ($debitCents === 0 || $debitCents !== $creditCents) {
                throw ValidationException::withMessages([
                    'journal' => 'Total debit harus sama dengan total kredit sebelum jurnal diposting.',
                ]);
            }

            $this->ensureAccountsAreActive(
                $details->map(fn (DetailJurnal $detail): array => ['kode_akun' => $detail->kode_akun])->all()
            );

            $journal->update([
                'total_debit' => $this->fromCents($debitCents),
                'total_kredit' => $this->fromCents($creditCents),
                'debit' => $this->fromCents($debitCents),
                'kredit' => $this->fromCents($creditCents),
                'status_jurnal' => JurnalUmum::STATUS_POSTED,
            ]);
        });

        return redirect()
            ->route($this->routePrefix().'.show', $jurnalUmum)
            ->with('status', 'Jurnal berhasil diposting dan tidak dapat diubah.');
    }

    public function reverse(JurnalUmum $jurnalUmum): RedirectResponse
    {
        abort_unless($jurnalUmum->status_jurnal === JurnalUmum::STATUS_POSTED, 409);

        $reversalKey = 'reversal:jurnal:'.$jurnalUmum->getKey();
        $existing = JurnalUmum::query()->where('source_event_key', $reversalKey)->first();
        if ($existing) {
            return redirect()->route($this->routePrefix().'.show', $existing);
        }

        $reversal = DB::transaction(function () use ($jurnalUmum, $reversalKey): JurnalUmum {
            $original = JurnalUmum::query()
                ->whereKey($jurnalUmum->getKey())
                ->lockForUpdate()
                ->with('details.coa')
                ->firstOrFail();

            if ($original->status_jurnal !== JurnalUmum::STATUS_POSTED) {
                throw ValidationException::withMessages([
                    'journal' => 'Hanya jurnal posted yang dapat dibalik.',
                ]);
            }

            $existingReversal = JurnalUmum::query()->where('source_event_key', $reversalKey)->first();
            if ($existingReversal) {
                return $existingReversal;
            }

            $originalDetails = $original->details;
            if ($originalDetails->count() < 2) {
                throw ValidationException::withMessages([
                    'journal' => 'Jurnal tidak memiliki detail yang cukup untuk dibuatkan jurnal pembalik.',
                ]);
            }

            $firstDetail = $originalDetails->first();
            $account = $firstDetail->coa;
            $amount = $original->total_debit;
            $reversal = JurnalUmum::query()->create([
                'nomor_jurnal' => CodeGeneratorService::generate('jurnal_umum', now()->format('ym')),
                'tanggal_jurnal' => today()->toDateString(),
                'keterangan' => 'Jurnal pembalik dari '.$original->nomor_jurnal,
                'sumber_transaksi' => 'manual',
                'total_debit' => $amount,
                'total_kredit' => $amount,
                'status_jurnal' => JurnalUmum::STATUS_POSTED,
                'source_event_key' => $reversalKey,
                'kode_akun' => $firstDetail->kode_akun,
                'no_akun' => $firstDetail->kode_akun,
                'nama_akun' => $account?->nama_akun,
                'debit' => $amount,
                'kredit' => $amount,
            ]);

            foreach ($originalDetails as $detail) {
                $reversal->details()->create([
                    'kode_akun' => $detail->kode_akun,
                    'urutan' => $detail->urutan,
                    'debit' => $detail->kredit,
                    'kredit' => $detail->debit,
                    'keterangan' => 'Pembalik: '.($detail->keterangan ?? $original->nomor_jurnal),
                ]);
            }

            return $reversal;
        });

        return redirect()
            ->route($this->routePrefix().'.show', $reversal)
            ->with('status', 'Jurnal pembalik berhasil dibuat dan diposting.');
    }

    private function form(?JurnalUmum $journal = null): View
    {
        $journal?->load('details');

        return view('jurnal.form', [
            'journal' => $journal,
            'accounts' => Coa::query()->where('is_active', true)->orderBy('kode_akun')->get(),
            'routePrefix' => $this->routePrefix(),
        ]);
    }

    private function validateJournal(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'tanggal_jurnal' => ['required', 'date'],
            'keterangan' => ['required', 'string', 'max:2000'],
            'details' => ['required', 'array', 'min:2', 'max:100'],
            'details.*.kode_akun' => ['required', 'string', 'exists:coa,kode_akun'],
            'details.*.debit' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'details.*.kredit' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'details.*.keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            foreach ((array) $request->input('details', []) as $index => $detail) {
                if (! is_array($detail) || ! is_numeric($detail['debit'] ?? null) || ! is_numeric($detail['kredit'] ?? null)) {
                    continue;
                }

                $debit = $this->toCents($detail['debit']);
                $credit = $this->toCents($detail['kredit']);
                if (($debit > 0) === ($credit > 0)) {
                    $validator->errors()->add(
                        "details.{$index}.debit",
                        'Satu baris detail hanya boleh memiliki nominal debit atau kredit yang positif.'
                    );
                }
            }
        });

        return $validator->validate();
    }

    private function ensureAccountsAreActive(array $details): void
    {
        $codes = collect($details)->pluck('kode_akun')->unique()->values();
        $activeCodes = Coa::query()
            ->whereIn('kode_akun', $codes)
            ->where('is_active', true)
            ->pluck('kode_akun')
            ->all();

        if (count($activeCodes) !== $codes->count()) {
            throw ValidationException::withMessages([
                'details' => 'Semua akun detail harus masih aktif.',
            ]);
        }
    }

    private function replaceDetails(JurnalUmum $journal, array $details): void
    {
        $journal->details()->delete();
        foreach (array_values($details) as $index => $detail) {
            $journal->details()->create([
                'kode_akun' => $detail['kode_akun'],
                'urutan' => $index + 1,
                'debit' => $detail['debit'],
                'kredit' => $detail['kredit'],
                'keterangan' => $detail['keterangan'] ?? null,
            ]);
        }
    }

    private function totals(array $details): array
    {
        $debit = 0;
        $credit = 0;
        foreach ($details as $detail) {
            $debit += $this->toCents($detail['debit']);
            $credit += $this->toCents($detail['kredit']);
        }

        return [
            'debit' => $this->fromCents($debit),
            'kredit' => $this->fromCents($credit),
        ];
    }

    private function toCents(mixed $value): int
    {
        return (int) round((float) $value * 100);
    }

    private function fromCents(int $value): string
    {
        return number_format($value / 100, 2, '.', '');
    }

    private function routePrefix(): string
    {
        return request()->routeIs('owner.*') ? 'owner.jurnal' : 'employee.jurnal';
    }
}
