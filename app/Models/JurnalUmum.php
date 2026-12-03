<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JurnalUmum extends Model
{
    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_POSTED = 'POSTED';

    protected $table = 'jurnal_umum';

    protected $primaryKey = 'id_jurnal';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = [
        'nomor_jurnal',
        'tanggal_jurnal',
        'keterangan',
        'sumber_transaksi',
        'id_pembelian',
        'id_penjualan',
        'total_debit',
        'total_kredit',
        'status_jurnal',
        'source_event_key',
        'kode_akun',
        'no_akun',
        'nama_akun',
        'debit',
        'kredit',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_jurnal' => 'date',
            'total_debit' => 'decimal:2',
            'total_kredit' => 'decimal:2',
            'debit' => 'decimal:2',
            'kredit' => 'decimal:2',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailJurnal::class, 'id_jurnal', 'id_jurnal')
            ->orderBy('urutan');
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'kode_akun', 'kode_akun');
    }

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class, 'id_pembelian', 'id_pembelian');
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'id_penjualan', 'id_penjualan');
    }
}
