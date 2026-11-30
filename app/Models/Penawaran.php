<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penawaran extends Model
{
    protected $table = 'penawaran';

    protected $fillable = [
        'kode',
        'nama_pelanggan',
        'no_telepon',
        'alamat_pengiriman',
        'status',
        'total',
        'catatan',
        'pekerjaan',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'pekerjaan' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PenawaranItem::class);
    }
}
