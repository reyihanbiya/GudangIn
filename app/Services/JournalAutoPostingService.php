<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\DetailPenjualan;
use App\Models\JurnalUmum;
use App\Models\OrderEvent;
use App\Models\PenerimaanPembelian;
use App\Models\Penjualan;
use App\Models\XenditPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use OverflowException;

class JournalAutoPostingService
{
    public function postReceivedPurchase(PenerimaanPembelian $candidate): ?JurnalUmum
    {
        if (
            ! Schema::hasColumn('jurnal_umum', 'source_event_key')
            || ! Schema::hasColumn('coa', 'peran_integrasi')
            || ! Schema::hasTable('penerimaan_pembelian')
        ) {
            Log::warning('Jurnal pembelian otomatis dilewati karena skema jurnal belum tersedia.', [
                'id_penerimaan' => $candidate->getKey(),
            ]);

            return null;
        }

        return DB::transaction(function () use ($candidate): ?JurnalUmum {
            $receipt = PenerimaanPembelian::query()
                ->whereKey($candidate->getKey())
                ->lockForUpdate()
                ->with(['pembelian.detailPembelian', 'detailPenerimaan.detailPembelian'])
                ->firstOrFail();

            $eventKey = 'purchase:received:'.$receipt->getKey();
            $existing = JurnalUmum::query()->where('source_event_key', $eventKey)->first();
            if ($existing) {
                return $existing;
            }

            $totalCents = 0;
            foreach ($receipt->detailPenerimaan as $line) {
                $purchaseDetail = $line->detailPembelian;
                if (! $purchaseDetail) {
                    continue;
                }

                $lineCents = $this->toCents(
                    (float) $purchaseDetail->harga_beli * (float) $line->jumlah_datang
                );
                $totalCents += $lineCents;
            }

            if ($totalCents <= 0) {
                Log::warning('Jurnal pembelian otomatis dilewati karena nilai penerimaan tidak positif.', [
                    'id_penerimaan' => $receipt->getKey(),
                    'id_pembelian' => $receipt->id_pembelian,
                ]);

                return null;
            }

            $accounts = Coa::query()
                ->where('is_active', true)
                ->whereIn('peran_integrasi', ['inventory', 'accounts_payable'])
                ->get()
                ->keyBy('peran_integrasi');

            if (! $accounts->has('inventory') || ! $accounts->has('accounts_payable')) {
                Log::error('Jurnal pembelian otomatis tidak dibuat karena pemetaan akun COA belum lengkap.', [
                    'id_penerimaan' => $receipt->getKey(),
                    'required_roles' => ['inventory', 'accounts_payable'],
                ]);

                return null;
            }

            $inventoryAccount = $accounts->get('inventory');
            $payableAccount = $accounts->get('accounts_payable');
            $amount = $this->fromCents($totalCents);

            try {
                $journalNumber = CodeGeneratorService::generate('jurnal_umum', now()->format('ym'));
            } catch (OverflowException $exception) {
                Log::critical('Jurnal pembelian otomatis tidak dibuat karena nomor jurnal telah mencapai batas.', [
                    'id_penerimaan' => $receipt->getKey(),
                    'exception' => $exception->getMessage(),
                ]);

                return null;
            }

            $journal = JurnalUmum::query()->create([
                'nomor_jurnal' => $journalNumber,
                'tanggal_jurnal' => $receipt->created_at
                    ? $receipt->created_at->toDateString()
                    : ($receipt->pembelian?->tanggal ?? today()->toDateString()),
                'keterangan' => 'Penerimaan pembelian '.$receipt->id_pembelian,
                'sumber_transaksi' => 'pembelian',
                'id_pembelian' => $receipt->id_pembelian,
                'total_debit' => $amount,
                'total_kredit' => $amount,
                'status_jurnal' => JurnalUmum::STATUS_POSTED,
                'source_event_key' => $eventKey,
                'kode_akun' => $inventoryAccount->kode_akun,
                'no_akun' => $inventoryAccount->kode_akun,
                'nama_akun' => $inventoryAccount->nama_akun,
                'debit' => $amount,
                'kredit' => $amount,
            ]);

            $journal->details()->createMany([
                [
                    'kode_akun' => $inventoryAccount->kode_akun,
                    'urutan' => 1,
                    'debit' => $amount,
                    'kredit' => '0.00',
                    'keterangan' => 'Persediaan diterima.',
                ],
                [
                    'kode_akun' => $payableAccount->kode_akun,
                    'urutan' => 2,
                    'debit' => '0.00',
                    'kredit' => $amount,
                    'keterangan' => 'Utang atas penerimaan pembelian.',
                ],
            ]);

            return $journal;
        });
    }

    public function postCompletedSale(Penjualan $candidate): ?JurnalUmum
    {
        if (
            ! Schema::hasColumn('jurnal_umum', 'source_event_key')
            || ! Schema::hasColumn('coa', 'peran_integrasi')
            || ! Schema::hasTable('sys_sequences')
        ) {
            Log::warning('Jurnal penjualan otomatis dilewati karena migration jurnal belum diterapkan.', [
                'id_penjualan' => $candidate->getKey(),
            ]);

            return null;
        }

        return DB::transaction(function () use ($candidate): ?JurnalUmum {
            $sale = Penjualan::query()
                ->whereKey($candidate->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $sale->status_pengiriman !== 'SELESAI'
                || $sale->status_pembayaran !== 'TERBAYAR'
                || ! $sale->metode_pembayaran
            ) {
                return null;
            }

            $eventKey = 'sale:recognized:'.$sale->getKey();
            $existing = JurnalUmum::query()->where('source_event_key', $eventKey)->first();
            if ($existing) {
                return $existing;
            }

            $role = match ($sale->metode_pembayaran) {
                'store_cash' => 'cash',
                'bank_transfer' => 'bank',
                'qris', 'transfer_gateway' => 'digital_clearing',
                default => null,
            };

            if ($role === null) {
                Log::info('Jurnal penjualan otomatis dilewati untuk metode pembayaran yang belum dipetakan.', [
                    'id_penjualan' => $sale->getKey(),
                    'metode_pembayaran' => $sale->metode_pembayaran,
                ]);

                return null;
            }

            $totalCents = $this->toCents(
                (float) DetailPenjualan::query()
                    ->where('id_penjualan', $sale->getKey())
                    ->sum('subtotal')
                + (float) ($sale->biaya_pengiriman ?? 0)
            );
            if ($totalCents <= 0) {
                Log::warning('Jurnal penjualan otomatis dilewati karena total penjualan tidak positif.', [
                    'id_penjualan' => $sale->getKey(),
                ]);

                return null;
            }

            $paidCents = $this->confirmedPaymentCents($sale);
            if ($paidCents === null || $paidCents !== $totalCents) {
                Log::warning('Jurnal penjualan otomatis dilewati karena nominal pembayaran belum terverifikasi atau berbeda dari total transaksi.', [
                    'id_penjualan' => $sale->getKey(),
                    'total_cents' => $totalCents,
                    'paid_cents' => $paidCents,
                ]);

                return null;
            }

            $accounts = Coa::query()
                ->where('is_active', true)
                ->whereIn('peran_integrasi', [$role, 'sales_revenue'])
                ->get()
                ->keyBy('peran_integrasi');
            if (! $accounts->has($role) || ! $accounts->has('sales_revenue')) {
                Log::error('Jurnal penjualan otomatis tidak dibuat karena pemetaan akun COA aktif belum lengkap.', [
                    'id_penjualan' => $sale->getKey(),
                    'required_roles' => [$role, 'sales_revenue'],
                ]);

                return null;
            }

            $debitAccount = $accounts->get($role);
            $revenueAccount = $accounts->get('sales_revenue');
            $amount = $this->fromCents($totalCents);
            try {
                $journalNumber = CodeGeneratorService::generate('jurnal_umum', now()->format('ym'));
            } catch (OverflowException $exception) {
                Log::critical('Jurnal penjualan otomatis tidak dibuat karena nomor jurnal bulan ini telah mencapai batas.', [
                    'id_penjualan' => $sale->getKey(),
                    'exception' => $exception->getMessage(),
                ]);

                return null;
            }

            $journal = JurnalUmum::query()->create([
                'nomor_jurnal' => $journalNumber,
                'tanggal_jurnal' => $this->recognitionDate($sale),
                'keterangan' => 'Penjualan '.$sale->getKey(),
                'sumber_transaksi' => 'penjualan',
                'id_penjualan' => $sale->getKey(),
                'total_debit' => $amount,
                'total_kredit' => $amount,
                'status_jurnal' => JurnalUmum::STATUS_POSTED,
                'source_event_key' => $eventKey,
                'kode_akun' => $debitAccount->kode_akun,
                'no_akun' => $debitAccount->kode_akun,
                'nama_akun' => $debitAccount->nama_akun,
                'debit' => $amount,
                'kredit' => $amount,
            ]);

            $journal->details()->createMany([
                [
                    'kode_akun' => $debitAccount->kode_akun,
                    'urutan' => 1,
                    'debit' => $amount,
                    'kredit' => '0.00',
                    'keterangan' => 'Pembayaran diterima ('.$sale->metode_pembayaran.').',
                ],
                [
                    'kode_akun' => $revenueAccount->kode_akun,
                    'urutan' => 2,
                    'debit' => '0.00',
                    'kredit' => $amount,
                    'keterangan' => 'Pendapatan penjualan.',
                ],
            ]);

            return $journal;
        });
    }

    private function confirmedPaymentCents(Penjualan $sale): ?int
    {
        $payments = $sale->payments()->get();
        if ($payments->isNotEmpty()) {
            if ($payments->count() !== 1) {
                return null;
            }

            $payment = $payments->first();
            if (
                $payment->status !== 'PAID'
                || $payment->method !== $sale->metode_pembayaran
                || ! $payment->paid_at
            ) {
                return null;
            }

            return $this->toCents($payment->amount);
        }

        if ($sale->metode_pembayaran === 'store_cash') {
            return $this->toCents(
                (float) DetailPenjualan::query()
                    ->where('id_penjualan', $sale->getKey())
                    ->sum('subtotal')
                + (float) ($sale->biaya_pengiriman ?? 0)
            );
        }

        if ($sale->metode_pembayaran !== 'qris' || ! Schema::hasTable('xendit_payments')) {
            return null;
        }

        $providerPayments = XenditPayment::query()
            ->where('id_penjualan', $sale->getKey())
            ->where('status', 'SUCCEEDED')
            ->get();

        return $providerPayments->count() === 1
            ? $this->toCents($providerPayments->first()->amount)
            : null;
    }

    private function recognitionDate(Penjualan $sale): string
    {
        $dates = [];

        if (Schema::hasTable('order_events')) {
            $completedAt = OrderEvent::query()
                ->where('id_penjualan', $sale->getKey())
                ->where('event_type', 'DELIVERY_STATUS')
                ->where('status', 'SELESAI')
                ->max('created_at');
            if ($completedAt) {
                $dates[] = Carbon::parse($completedAt);
            }
        }

        $paidAt = $sale->payments()
            ->where('status', 'PAID')
            ->max('paid_at');
        if ($paidAt) {
            $dates[] = Carbon::parse($paidAt);
        } elseif ($sale->metode_pembayaran === 'qris' && Schema::hasTable('xendit_payments')) {
            $settledAt = XenditPayment::query()
                ->where('id_penjualan', $sale->getKey())
                ->where('status', 'SUCCEEDED')
                ->max('updated_at');
            if ($settledAt) {
                $dates[] = Carbon::parse($settledAt);
            }
        }

        if ($dates === []) {
            return Carbon::parse($sale->tanggal)->toDateString();
        }

        return collect($dates)
            ->sortBy(fn (Carbon $date): int => $date->getTimestamp())
            ->last()
            ->toDateString();
    }

    private function toCents(mixed $value): int
    {
        return (int) round((float) $value * 100);
    }

    private function fromCents(int $value): string
    {
        return number_format($value / 100, 2, '.', '');
    }
}
