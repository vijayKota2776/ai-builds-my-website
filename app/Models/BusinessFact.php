<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessFact extends Model
{
    use HasFactory;

    public const EXTRACTION_EXTRACTED = 'extracted';
    public const EXTRACTION_MANUAL = 'manual';
    public const EXTRACTION_MISSING = 'missing';

    public const VERIFICATION_UNVERIFIED = 'unverified';
    public const VERIFICATION_CONFIRMED = 'confirmed';
    public const VERIFICATION_REJECTED = 'rejected';

    public const CONFLICT_NONE = 'none';
    public const CONFLICT_FOUND = 'conflict';
    public const CONFLICT_RESOLVED = 'resolved';

    protected $fillable = [
        'business_id',
        'source_id',
        'fact_key',
        'fact_label',
        'fact_value',
        'extraction_status',
        'verification_status',
        'conflict_status',
        'conflict_group',
        'confirmed_by_user_id',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_user_id');
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::VERIFICATION_CONFIRMED
            && $this->conflict_status !== self::CONFLICT_FOUND;
    }
}
