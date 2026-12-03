<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailJurnal extends Model
{
    protected $table = 'detail_jurnal';

    protected $primaryKey = 'id_detail_jurnal';

    public $timestamps = false;

    protected $fillable = [
        'id_jurnal',
        'kode_akun',
        'urutan',
        'debit',
        'kredit',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'kredit' => 'decimal:2',
        ];
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(JurnalUmum::class, 'id_jurnal', 'id_jurnal');
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'kode_akun', 'kode_akun');
    }
}
