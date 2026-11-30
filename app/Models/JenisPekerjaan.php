<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisPekerjaan extends Model
{
    protected $table = 'jenis_pekerjaan';

    protected $fillable = [
        'nama',
        'satuan_volume',
        'butuh_tebal',
        'butuh_lapis',
        'deskripsi',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'butuh_tebal' => 'boolean',
            'butuh_lapis' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function koefisienMaterial(): HasMany
    {
        return $this->hasMany(KoefisienMaterial::class);
    }

    public function penawaranItems(): HasMany
    {
        return $this->hasMany(PenawaranItem::class);
    }
}
