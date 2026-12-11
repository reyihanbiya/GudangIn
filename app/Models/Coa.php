<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coa extends Model
{
    public const ACCOUNT_TYPES = [
        'Aset',
        'Liabilitas',
        'Ekuitas',
        'Pendapatan',
        'Beban',
    ];

    public const NORMAL_BALANCES = [
        'DEBIT',
        'KREDIT',
    ];

    public const INTEGRATION_ROLES = [
        'cash' => 'Kas',
        'bank' => 'Bank',
        'digital_clearing' => 'Dana dalam proses pembayaran digital',
        'accounts_receivable' => 'Piutang usaha',
        'inventory' => 'Persediaan barang dagang',
        'accounts_payable' => 'Utang usaha',
        'owner_equity' => 'Modal pemilik',
        'sales_revenue' => 'Pendapatan penjualan',
        'freight_revenue' => 'Pendapatan ongkos kirim',
        'cost_of_goods_sold' => 'Harga pokok penjualan',
    ];

    protected $table = 'coa';

    protected $primaryKey = 'kode_akun';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kode_akun',
        'nama_akun',
        'jenis_akun',
        'posisi_normal',
        'is_active',
        'peran_integrasi',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function journalDetails(): HasMany
    {
        return $this->hasMany(DetailJurnal::class, 'kode_akun', 'kode_akun');
    }

    public function legacyJournals(): HasMany
    {
        return $this->hasMany(JurnalUmum::class, 'kode_akun', 'kode_akun');
    }
}
