<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\Source;
use App\Models\User;
use App\Services\AI\GeminiException;
use App\Services\AI\GeminiService;
use Illuminate\Support\Facades\DB;

class FactVerificationService
{
    public const SINGLE_VALUE_CONFLICT_KEYS = [
        'business_name',
        'phone',
        'email',
        'address',
        'opening_hours',
        'city',
        'country',
        'website_url',
    ];

    public const ESSENTIAL_FACT_KEYS = [
        'phone' => 'Phone Number',
        'address' => 'Street Address',
        'opening_hours' => 'Opening Hours',
        'description' => 'Business Description',
    ];

    public function __construct(private readonly GeminiService $geminiService)
    {
    }

    /**
     * Extract facts from all successfully extracted text sources of a business.
     *
     * @return array{extracted_count: int, conflicts_count: int, errors: array<int, string>}
     */
    public function extractFactsForBusiness(Business $business): array
    {
        $sources = $business->sources()
            ->where('extraction_status', Source::STATUS_EXTRACTED)
            ->whereNotNull('extracted_text')
            ->get();

        $extractedCount = 0;
        $errors = [];

        foreach ($sources as $source) {
            try {
                $items = $this->geminiService->extractFactsFromSource($business, $source);
            } catch (GeminiException $e) {
                $errors[] = "{$source->label}: {$e->getMessage()}";
                break;
            }

            DB::transaction(function () use ($business, $source, $items, &$extractedCount): void {
                // Replace only unverified extracted facts from this exact source on re-run; keep confirmed/rejected history intact
                BusinessFact::where('business_id', $business->id)
                    ->where('source_id', $source->id)
                    ->where('verification_status', BusinessFact::VERIFICATION_UNVERIFIED)
                    ->delete();

                foreach ($items as $item) {
                    $alreadyConfirmed = BusinessFact::where('business_id', $business->id)
                        ->where('source_id', $source->id)
                        ->where('fact_key', $item['key'])
                        ->where('fact_value', $item['value'])
                        ->exists();

                    if ($alreadyConfirmed) {
                        continue;
                    }

                    BusinessFact::create([
                        'business_id' => $business->id,
                        'source_id' => $source->id,
                        'fact_key' => $item['key'],
                        'fact_label' => $item['label'],
                        'fact_value' => $item['value'],
                        'extraction_status' => BusinessFact::EXTRACTION_EXTRACTED,
                        'verification_status' => BusinessFact::VERIFICATION_UNVERIFIED,
                        'conflict_status' => BusinessFact::CONFLICT_NONE,
                    ]);

                    $extractedCount++;
                }
            });
        }

        $conflictsCount = $this->detectConflicts($business);
        $this->ensureRequiredFactPlaceholders($business);

        return [
            'extracted_count' => $extractedCount,
            'conflicts_count' => $conflictsCount,
            'errors' => $errors,
        ];
    }

    /**
     * Detect conflicting values across sources for single-value business facts.
     */
    public function detectConflicts(Business $business): int
    {
        $activeFacts = $business->facts()
            ->where('verification_status', '!=', BusinessFact::VERIFICATION_REJECTED)
            ->where('extraction_status', '!=', BusinessFact::EXTRACTION_MISSING)
            ->whereNotNull('fact_value')
            ->get()
            ->groupBy('fact_key');

        $conflictKeysCount = 0;

        foreach ($activeFacts as $key => $facts) {
            if (! in_array($key, self::SINGLE_VALUE_CONFLICT_KEYS, true)) {
                continue;
            }

            $distinctNormalized = $facts
                ->map(fn (BusinessFact $fact) => $this->normalizeForComparison($key, (string) $fact->fact_value))
                ->filter()
                ->unique();

            if ($distinctNormalized->count() > 1) {
                $conflictKeysCount++;
                BusinessFact::whereIn('id', $facts->pluck('id'))
                    ->update([
                        'conflict_status' => BusinessFact::CONFLICT_FOUND,
                        'conflict_group' => $key,
                    ]);
            } else {
                BusinessFact::whereIn('id', $facts->pluck('id'))
                    ->where('conflict_status', BusinessFact::CONFLICT_FOUND)
                    ->update([
                        'conflict_status' => BusinessFact::CONFLICT_RESOLVED,
                    ]);
            }
        }

        return $conflictKeysCount;
    }

    /**
     * Create missing-fact placeholders when essential business details are absent.
     */
    public function ensureRequiredFactPlaceholders(Business $business): void
    {
        $existingKeys = $business->facts()
            ->where('verification_status', '!=', BusinessFact::VERIFICATION_REJECTED)
            ->where(function ($q) {
                $q->where('extraction_status', '!=', BusinessFact::EXTRACTION_MISSING)
                    ->whereNotNull('fact_value');
            })
            ->pluck('fact_key')
            ->unique()
            ->all();

        foreach (self::ESSENTIAL_FACT_KEYS as $key => $label) {
            if (in_array($key, $existingKeys, true)) {
                BusinessFact::where('business_id', $business->id)
                    ->where('fact_key', $key)
                    ->where('extraction_status', BusinessFact::EXTRACTION_MISSING)
                    ->delete();
                continue;
            }

            BusinessFact::firstOrCreate(
                [
                    'business_id' => $business->id,
                    'fact_key' => $key,
                    'extraction_status' => BusinessFact::EXTRACTION_MISSING,
                ],
                [
                    'fact_label' => $label,
                    'fact_value' => null,
                    'verification_status' => BusinessFact::VERIFICATION_UNVERIFIED,
                    'conflict_status' => BusinessFact::CONFLICT_NONE,
                ]
            );
        }
    }

    public function confirmFact(BusinessFact $fact, User $user, ?string $editedValue = null): BusinessFact
    {
        return DB::transaction(function () use ($fact, $user, $editedValue): BusinessFact {
            $value = $editedValue !== null ? trim($editedValue) : $fact->fact_value;

            $wasConflict = $fact->conflict_status === BusinessFact::CONFLICT_FOUND;

            $fact->update([
                'fact_value' => $value,
                'extraction_status' => $fact->extraction_status === BusinessFact::EXTRACTION_MISSING
                    ? BusinessFact::EXTRACTION_MANUAL
                    : $fact->extraction_status,
                'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
                'conflict_status' => $wasConflict ? BusinessFact::CONFLICT_RESOLVED : BusinessFact::CONFLICT_NONE,
                'confirmed_by_user_id' => $user->id,
                'confirmed_at' => now(),
            ]);

            if ($wasConflict || in_array($fact->fact_key, self::SINGLE_VALUE_CONFLICT_KEYS, true)) {
                // Reject competing unchosen values for the same single-value key while preserving source history
                BusinessFact::where('business_id', $fact->business_id)
                    ->where('fact_key', $fact->fact_key)
                    ->where('id', '!=', $fact->id)
                    ->where('verification_status', '!=', BusinessFact::VERIFICATION_REJECTED)
                    ->update([
                        'verification_status' => BusinessFact::VERIFICATION_REJECTED,
                        'conflict_status' => BusinessFact::CONFLICT_RESOLVED,
                    ]);
            }

            $this->ensureRequiredFactPlaceholders($fact->business);

            return $fact->fresh();
        });
    }

    public function rejectFact(BusinessFact $fact): BusinessFact
    {
        return DB::transaction(function () use ($fact): BusinessFact {
            $fact->update([
                'verification_status' => BusinessFact::VERIFICATION_REJECTED,
                'conflict_status' => $fact->conflict_status === BusinessFact::CONFLICT_FOUND
                    ? BusinessFact::CONFLICT_RESOLVED
                    : $fact->conflict_status,
            ]);

            $this->detectConflicts($fact->business);
            $this->ensureRequiredFactPlaceholders($fact->business);

            return $fact->fresh();
        });
    }

    public function addManualFact(Business $business, User $user, array $data): BusinessFact
    {
        return DB::transaction(function () use ($business, $user, $data): BusinessFact {
            $key = trim($data['fact_key']);
            $label = trim($data['fact_label']);
            $value = trim($data['fact_value']);

            $fact = BusinessFact::create([
                'business_id' => $business->id,
                'source_id' => null,
                'fact_key' => $key,
                'fact_label' => $label,
                'fact_value' => $value,
                'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
                'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
                'conflict_status' => BusinessFact::CONFLICT_NONE,
                'confirmed_by_user_id' => $user->id,
                'confirmed_at' => now(),
            ]);

            if (in_array($key, self::SINGLE_VALUE_CONFLICT_KEYS, true)) {
                BusinessFact::where('business_id', $business->id)
                    ->where('fact_key', $key)
                    ->where('id', '!=', $fact->id)
                    ->where('verification_status', '!=', BusinessFact::VERIFICATION_REJECTED)
                    ->update([
                        'verification_status' => BusinessFact::VERIFICATION_REJECTED,
                        'conflict_status' => BusinessFact::CONFLICT_RESOLVED,
                    ]);
            }

            $this->ensureRequiredFactPlaceholders($business);

            return $fact;
        });
    }

    private function normalizeForComparison(string $key, string $value): string
    {
        $trimmed = strtolower(trim($value));
        $collapsed = preg_replace('/\s+/', ' ', $trimmed) ?? $trimmed;

        if ($key === 'phone') {
            return preg_replace('/[^\d+]/', '', $collapsed) ?? $collapsed;
        }

        if ($key === 'website_url') {
            return rtrim($collapsed, '/');
        }

        return $collapsed;
    }
}
