<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Beneficiary extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrollee_id', 'first_name', 'last_name',
        'relationship', 'date_of_birth', 'nin',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
    ];

    protected $hidden = ['nin'];

    public function enrollee()
    {
        return $this->belongsTo(Enrollee::class);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}
