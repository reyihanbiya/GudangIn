<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenawaranItem extends Model
{
    protected $table = 'penawaran_item';

    protected $fillable = [
        'penawaran_id',
        'jenis_pekerjaan_id',
        'barang_id',
        'nama_material',
        'volume_input',
        'tebal_cm',
        'jumlah_lapis',
        'jumlah_hitung',
        'satuan_hitung',
        'jumlah_dibulatkan',
        'satuan_jual',
        'harga_satuan',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'volume_input' => 'decimal:6',
            'tebal_cm' => 'decimal:3',
            'jumlah_hitung' => 'decimal:6',
            'jumlah_dibulatkan' => 'decimal:3',
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'jumlah_lapis' => 'integer',
        ];
    }

    public function penawaran(): BelongsTo
    {
        return $this->belongsTo(Penawaran::class);
    }

    public function jenisPekerjaan(): BelongsTo
    {
        return $this->belongsTo(JenisPekerjaan::class);
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Persediaan::class, 'barang_id', 'id_persediaan');
    }
}
