<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\User;
use Illuminate\Support\Str;

class BusinessService
{
    public function createBusiness(User $user, array $data): Business
    {
        $business = Business::create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'slug' => $this->generateUniqueSlug($data['name']),
            'category' => $data['category'] ?? null,
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
            'description' => $data['description'] ?? null,
        ]);

        $this->syncManualProfileFacts($business, $user);

        return $business;
    }

    public function updateBusiness(Business $business, User $user, array $data): Business
    {
        $business->update([
            'name' => $data['name'],
            'category' => $data['category'] ?? null,
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
            'description' => $data['description'] ?? null,
        ]);

        $this->syncManualProfileFacts($business, $user);

        return $business;
    }

    public function syncManualProfileFacts(Business $business, User $user): void
    {
        $profileFacts = [
            'business_name' => ['Business Name', $business->name],
            'category' => ['Business Category', $business->category],
            'city' => ['City', $business->city],
            'country' => ['Country', $business->country],
            'description' => ['Business Description', $business->description],
        ];

        foreach ($profileFacts as $key => [$label, $value]) {
            if (blank($value)) {
                continue;
            }

            BusinessFact::updateOrCreate(
                [
                    'business_id' => $business->id,
                    'source_id' => null,
                    'fact_key' => $key,
                    'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
                ],
                [
                    'fact_label' => $label,
                    'fact_value' => $value,
                    'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
                    'conflict_status' => BusinessFact::CONFLICT_NONE,
                    'confirmed_by_user_id' => $user->id,
                    'confirmed_at' => now(),
                ]
            );
        }
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'business';
        $slug = $base;
        $counter = 2;

        while (Business::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
