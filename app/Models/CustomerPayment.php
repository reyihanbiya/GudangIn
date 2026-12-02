<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerPayment extends Model
{
    protected $table = 'customer_payments';

    protected $fillable = [
        'id_penjualan',
        'method',
        'provider',
        'reference_id',
        'provider_order_id',
        'provider_transaction_id',
        'checkout_url',
        'amount',
        'status',
        'proof_path',
        'metadata',
        'verified_by',
        'verified_by_type',
        'verified_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'metadata' => 'array',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'id_penjualan', 'id_penjualan');
    }

    public function scopeActiveOnlineOrders(Builder $query): Builder
    {
        return $query->whereHas('penjualan', function (Builder $sales): void {
            $sales->whereNotIn('status_pengiriman', ['SELESAI', 'DIBATALKAN']);
        });
    }

    public function scopeNeedsOnlineOrderNotification(Builder $query): Builder
    {
        return $query
            ->activeOnlineOrders()
            ->whereIn('status', ['AWAITING_PAYMENT', 'AWAITING_VERIFICATION', 'PENDING', 'REJECTED']);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class, 'customer_payment_id');
    }
}
