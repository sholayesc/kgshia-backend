<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Claim extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_ref',
        'enrollee_id',
        'hospital_id',
        'date_of_service',
        'diagnosis',
        'description',
        'amount',          // stored in kobo
        'status',          // submitted | under_review | approved | rejected | paid
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
        'paid_at',
        'documents',
    ];

    protected $casts = [
        'date_of_service' => 'date',
        'reviewed_at'     => 'datetime',
        'paid_at'         => 'datetime',
        'documents'       => 'array',
        'amount'          => 'integer',
    ];

    // ── Relationships ─────────────────────────────────────────

    public function enrollee()
    {
        return $this->belongsTo(Enrollee::class);
    }

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    // ── Helpers ──────────────────────────────────────────────

    public function getAmountNgnAttribute(): float
    {
        return $this->amount / 100;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'submitted'    => 'Submitted',
            'under_review' => 'Under Review',
            'approved'     => 'Approved',
            'rejected'     => 'Rejected',
            'paid'         => 'Paid',
            default        => ucfirst($this->status),
        };
    }

    // ── Scopes ───────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->whereIn('status', ['submitted', 'under_review']);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    // ── Generate unique claim reference ──────────────────────

    public static function generateRef(): string
    {
        $year   = now()->year;
        $count  = static::whereYear('created_at', $year)->count() + 1;
        return sprintf('CLM-%d-%05d', $year, $count);
    }
}
