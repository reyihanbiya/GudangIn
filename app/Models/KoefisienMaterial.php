<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoefisienMaterial extends Model
{
    protected $table = 'koefisien_material';

    protected $fillable = [
        'jenis_pekerjaan_id',
        'nama_material',
        'barang_id',
        'koefisien',
        'satuan_koefisien',
        'persen_susut',
        'per_lapis',
        'sumber',
    ];

    protected function casts(): array
    {
        return [
            'koefisien' => 'decimal:6',
            'persen_susut' => 'decimal:3',
            'per_lapis' => 'boolean',
        ];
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
