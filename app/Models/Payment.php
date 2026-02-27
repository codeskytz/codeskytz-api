<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'reference',
        'buyer_phone',
        'buyer_name',
        'buyer_email',
        'amount',
        'currency',
        'payment_status',
        'transaction_id',
        'channel',
        'msisdn',
        'purpose',
        'description',
        'metadata',
        'completed_at',
    ];

    protected $casts = [
        'metadata' => 'json',
        'completed_at' => 'datetime',
    ];

    public function paymentLink()
    {
        return $this->belongsTo(PaymentLink::class);
    }

    public function scopePending($query)
    {
        return $query->where('payment_status', 'PENDING');
    }

    public function scopeCompleted($query)
    {
        return $query->where('payment_status', 'COMPLETED');
    }

    public function scopeByPhone($query, $phone)
    {
        return $query->where('buyer_phone', $phone);
    }
}
