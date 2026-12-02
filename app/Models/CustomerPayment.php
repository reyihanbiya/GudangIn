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
            ->where(function (Builder $payments): void {
                $payments->where(function (Builder $activePayments): void {
                    $activePayments->activeOnlineOrders()
                        ->where(function (Builder $activePayments): void {
                            $activePayments->whereIn('status', ['AWAITING_PAYMENT', 'AWAITING_VERIFICATION', 'PENDING', 'REJECTED'])
                                ->orWhere(function (Builder $paidPayments): void {
                                    $paidPayments->where('status', 'PAID')
                                        ->whereHas('penjualan', function (Builder $sales): void {
                                            $sales->where('jenis_pengiriman', 'pengiriman')
                                                ->where('status_pengiriman', 'DIPROSES');
                                        });
                                });
                        });
                })->orWhere(function (Builder $codPayments): void {
                    $codPayments->needsCodSettlement();
                });
            });
    }

    public function scopeNeedsCodSettlement(Builder $query): Builder
    {
        return $query
            ->where('method', 'cod')
            ->where('status', 'PENDING')
            ->whereHas('penjualan', function (Builder $sales): void {
                $sales->where('status_pengiriman', 'SELESAI');
            });
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class, 'customer_payment_id');
    }
}
