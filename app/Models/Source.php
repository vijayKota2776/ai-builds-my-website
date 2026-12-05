<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    use HasFactory;

    public const TYPE_WEBSITE = 'website';
    public const TYPE_SOCIAL = 'social';
    public const TYPE_GOOGLE_BUSINESS = 'google_business';
    public const TYPE_PDF = 'pdf';
    public const TYPE_PRICE_LIST = 'price_list';
    public const TYPE_IMAGE = 'image';
    public const TYPE_MANUAL = 'manual';

    public const STATUS_PENDING = 'pending';
    public const STATUS_EXTRACTED = 'extracted';
    public const STATUS_FAILED = 'failed';
    public const STATUS_RESTRICTED = 'restricted';

    protected $fillable = [
        'business_id',
        'type',
        'label',
        'url',
        'file_path',
        'mime_type',
        'file_size',
        'extraction_status',
        'extraction_error',
        'extracted_text',
        'metadata',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'extracted_at' => 'datetime',
            'file_size' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(BusinessFact::class);
    }
}
