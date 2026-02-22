<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Hospital extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'lga', 'address', 'phone', 'email',
        'type', 'services', 'hours', 'is_accredited',
        'lat', 'lng', 'accredited_at',
    ];

    protected $casts = [
        'type'          => 'array',
        'services'      => 'array',
        'is_accredited' => 'boolean',
        'accredited_at' => 'datetime',
        'lat'           => 'float',
        'lng'           => 'float',
    ];

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }

    public function scopeAccredited($query)
    {
        return $query->where('is_accredited', true);
    }

    public function scopeByLga($query, string $lga)
    {
        return $query->where('lga', 'like', "%{$lga}%");
    }

    public function scopeByType($query, string $type)
    {
        return $query->whereJsonContains('type', $type);
    }

    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name',    'like', "%{$search}%")
              ->orWhere('lga',   'like', "%{$search}%")
              ->orWhere('address','like', "%{$search}%");
        });
    }
}
