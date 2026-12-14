<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('coa', 'peran_integrasi')) {
            throw new RuntimeException('Jalankan migration peran COA sebelum memetakan akun persediaan.');
        }

        $accounts = DB::table('coa')
            ->where('nama_akun', 'Persediaan Barang Dagang')
            ->where('jenis_akun', 'Aset')
            ->where('posisi_normal', 'DEBIT')
            ->get();

        if ($accounts->count() !== 1) {
            throw new RuntimeException(
                'Pemetaan otomatis membutuhkan tepat satu COA Aset bernama Persediaan Barang Dagang; tidak ada akun baru yang dibuat.'
            );
        }

        $account = $accounts->first();
        $roleOwner = DB::table('coa')->where('peran_integrasi', 'inventory')->first();
        if ($roleOwner !== null && $roleOwner->kode_akun !== $account->kode_akun) {
            throw new RuntimeException('Peran COA inventory sudah dipakai akun lain; pemetaan tidak diubah.');
        }

        if ($account->peran_integrasi === null) {
            DB::table('coa')
                ->where('kode_akun', $account->kode_akun)
                ->update(['peran_integrasi' => 'inventory']);
        } elseif ($account->peran_integrasi !== 'inventory') {
            throw new RuntimeException('Akun Persediaan Barang Dagang memiliki peran integrasi lain; pemetaan tidak diubah.');
        }
    }

    public function down(): void
    {
        // Keep the COA mapping because existing journals may depend on it.
    }
};
