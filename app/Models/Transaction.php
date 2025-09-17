<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_code',
        'total_amount',
        'payment_amount',
        'change_amount',
        'notes',
        'transaction_date',
        'status',
        'cashier_name',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'payment_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'transaction_date' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaction) {
            $transaction->transaction_code = 'TRX-' . now()->format('Ymd') . '-' . str_pad(
                Transaction::whereDate('created_at', now())->count() + 1,
                4,
                '0',
                STR_PAD_LEFT
            );
            $transaction->cashier_name = auth()->user()->name ?? 'System';
            $transaction->status = 'completed';
        });
    }

    public function transactionDetails(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }

    public function getTotalItemsAttribute()
    {
        return $this->transactionDetails()->sum('quantity');
    }

    public function getFormattedTotalAttribute()
    {
        return 'Rp ' . number_format($this->total_amount, 0, ',', '.');
    }

    public function getFormattedPaymentAttribute()
    {
        return 'Rp ' . number_format($this->payment_amount, 0, ',', '.');
    }

    public function getFormattedChangeAttribute()
    {
        return 'Rp ' . number_format($this->change_amount, 0, ',', '.');
    }
}