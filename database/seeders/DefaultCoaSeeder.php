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
            ['kode_akun' => '1100', 'nama_akun' => 'Piutang Usaha', 'jenis_akun' => 'Aset', 'posisi_normal' => 'DEBIT', 'peran_integrasi' => 'accounts_receivable'],
            [
                'kode_akun' => '1200',
                'nama_akun' => 'Persediaan Barang Dagang',
                'jenis_akun' => 'Aset',
                'posisi_normal' => 'DEBIT',
                'peran_integrasi' => 'inventory',
            ],
            ['kode_akun' => '1300', 'nama_akun' => 'Perlengkapan', 'jenis_akun' => 'Aset', 'posisi_normal' => 'DEBIT'],
            ['kode_akun' => '2000', 'nama_akun' => 'Utang Usaha', 'jenis_akun' => 'Liabilitas', 'posisi_normal' => 'KREDIT', 'peran_integrasi' => 'accounts_payable'],
            ['kode_akun' => '3000', 'nama_akun' => 'Modal Pemilik', 'jenis_akun' => 'Ekuitas', 'posisi_normal' => 'KREDIT', 'peran_integrasi' => 'owner_equity'],
            ['kode_akun' => '4000', 'nama_akun' => 'Penjualan', 'jenis_akun' => 'Pendapatan', 'posisi_normal' => 'KREDIT', 'peran_integrasi' => 'sales_revenue'],
            ['kode_akun' => '4010', 'nama_akun' => 'Pendapatan Ongkos Kirim', 'jenis_akun' => 'Pendapatan', 'posisi_normal' => 'KREDIT', 'peran_integrasi' => 'freight_revenue'],
            ['kode_akun' => '5000', 'nama_akun' => 'Beban Operasional', 'jenis_akun' => 'Beban', 'posisi_normal' => 'DEBIT'],
            ['kode_akun' => '5010', 'nama_akun' => 'Harga Pokok Penjualan', 'jenis_akun' => 'Beban', 'posisi_normal' => 'DEBIT', 'peran_integrasi' => 'cost_of_goods_sold'],
        ];

        foreach ($accounts as $account) {
            Coa::query()->updateOrCreate(
                ['kode_akun' => $account['kode_akun']],
                [...$account, 'is_active' => true]
            );
        }
    }
}
