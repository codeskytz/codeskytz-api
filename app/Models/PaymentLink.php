<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class PaymentLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'token',
        'amount',
        'currency',
        'purpose',
        'description',
        'buyer_email',
        'max_uses',
        'used_count',
        'expires_at',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'json',
        'expires_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (!$model->token) {
                $model->token = Str::random(32);
            }
        });
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function isMaxUsesReached(): bool
    {
        if (!$this->max_uses) return false;
        return $this->used_count >= $this->max_uses;
    }

    public function isValid(): bool
    {
        return !$this->isExpired() && !$this->isMaxUsesReached();
    }
}
