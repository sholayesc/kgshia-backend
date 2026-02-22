<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrollee_id', 'amount', 'currency', 'reference',
        'paystack_id', 'method', 'status', 'metadata', 'verified_at',
    ];

    protected $casts = [
        'amount'      => 'integer',
        'metadata'    => 'array',
        'verified_at' => 'datetime',
    ];

    public function enrollee()
    {
        return $this->belongsTo(Enrollee::class);
    }

    public function getAmountNgnAttribute(): float
    {
        return $this->amount / 100;
    }
}
