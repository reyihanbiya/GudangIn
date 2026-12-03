<?php

namespace Database\Seeders;

use App\Models\Coa;
use Illuminate\Database\Seeder;

class DefaultCoaSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['kode_akun' => '1000', 'nama_akun' => 'Kas', 'jenis_akun' => 'Aset', 'posisi_normal' => 'DEBIT', 'peran_integrasi' => 'cash'],
            ['kode_akun' => '1010', 'nama_akun' => 'Bank', 'jenis_akun' => 'Aset', 'posisi_normal' => 'DEBIT', 'peran_integrasi' => 'bank'],
            [
                'kode_akun' => '1020',
                'nama_akun' => 'Dana Dalam Proses Pembayaran Digital',
                'jenis_akun' => 'Aset',
                'posisi_normal' => 'DEBIT',
                'peran_integrasi' => 'digital_clearing',
            ],
            [
                'kode_akun' => '1200',
                'nama_akun' => 'Persediaan Barang Dagang',
                'jenis_akun' => 'Aset',
                'posisi_normal' => 'DEBIT',
            ],
            ['kode_akun' => '1300', 'nama_akun' => 'Perlengkapan', 'jenis_akun' => 'Aset', 'posisi_normal' => 'DEBIT'],
            ['kode_akun' => '4000', 'nama_akun' => 'Penjualan', 'jenis_akun' => 'Pendapatan', 'posisi_normal' => 'KREDIT', 'peran_integrasi' => 'sales_revenue'],
            ['kode_akun' => '5000', 'nama_akun' => 'Beban Operasional', 'jenis_akun' => 'Beban', 'posisi_normal' => 'DEBIT'],
        ];

        foreach ($accounts as $account) {
            Coa::query()->firstOrCreate(
                ['kode_akun' => $account['kode_akun']],
                [...$account, 'is_active' => true]
            );
        }
    }
}
