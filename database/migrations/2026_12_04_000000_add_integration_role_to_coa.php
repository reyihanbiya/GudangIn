<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('coa')) {
            throw new RuntimeException('Migration peran COA membutuhkan tabel coa.');
        }

        if (! Schema::hasColumn('coa', 'peran_integrasi')) {
            Schema::table('coa', function (Blueprint $table): void {
                $table->string('peran_integrasi', 32)->nullable();
                $table->unique('peran_integrasi');
            });
        }

        $defaultMappings = [
            ['nama_akun' => 'Kas', 'jenis_akun' => 'Aset', 'posisi_normal' => 'DEBIT', 'role' => 'cash'],
            ['nama_akun' => 'Bank', 'jenis_akun' => 'Aset', 'posisi_normal' => 'DEBIT', 'role' => 'bank'],
            [
                'nama_akun' => 'Dana Dalam Proses Pembayaran Digital',
                'jenis_akun' => 'Aset',
                'posisi_normal' => 'DEBIT',
                'role' => 'digital_clearing',
            ],
            ['nama_akun' => 'Penjualan', 'jenis_akun' => 'Pendapatan', 'posisi_normal' => 'KREDIT', 'role' => 'sales_revenue'],
        ];

        foreach ($defaultMappings as $mapping) {
            $query = DB::table('coa')
                ->where('nama_akun', $mapping['nama_akun'])
                ->where('jenis_akun', $mapping['jenis_akun'])
                ->where('posisi_normal', $mapping['posisi_normal']);
            if ($query->count() !== 1) {
                continue;
            }

            $account = $query->first();
            if (
                $account->peran_integrasi === null
                && ! DB::table('coa')->where('peran_integrasi', $mapping['role'])->exists()
            ) {
                DB::table('coa')
                    ->where('kode_akun', $account->kode_akun)
                    ->update(['peran_integrasi' => $mapping['role']]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('coa') || ! Schema::hasColumn('coa', 'peran_integrasi')) {
            return;
        }

        Schema::table('coa', function (Blueprint $table): void {
            $table->dropUnique(['peran_integrasi']);
            $table->dropColumn('peran_integrasi');
        });
    }
};
