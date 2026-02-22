<?php
// ═══════════════════════════════════════════════════════════════
// app/Models/Plan.php
// ═══════════════════════════════════════════════════════════════
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug', 'name', 'target', 'description',
        'price_monthly', 'price_semester', 'price_annual',
        'currency', 'features', 'is_active',
    ];

    protected $casts = [
        'features'       => 'array',
        'is_active'      => 'boolean',
        'price_monthly'  => 'integer',
        'price_semester' => 'integer',
        'price_annual'   => 'integer',
    ];

    public function enrollees()
    {
        return $this->hasMany(Enrollee::class);
    }

    // Price in Naira (stored in kobo)
    public function getPriceMonthlyNgnAttribute(): ?float
    {
        return $this->price_monthly ? $this->price_monthly / 100 : null;
    }

    public function getPriceAnnualNgnAttribute(): float
    {
        return $this->price_annual / 100;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
