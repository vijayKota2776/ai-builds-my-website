<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\Source;
use App\Models\User;
use App\Services\BusinessService;
use App\Services\FactVerificationService;
use App\Services\WebsiteGenerationService;
use App\Services\WebsitePublishingService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with realistic demo businesses.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Demo Owner',
                'password' => 'password',
                'email_verified_at' => now(),
            ]
        );

        $businessService = app(BusinessService::class);
        $factService = app(FactVerificationService::class);
        $generationService = app(WebsiteGenerationService::class);
        $publishingService = app(WebsitePublishingService::class);

        // 1. Restaurant with a conflict to resolve (README example)
        if (! Business::where('slug', 'spice-garden-kitchen')->exists()) {
            $restaurant = $businessService->createBusiness($user, [
                'name' => 'Spice Garden Kitchen',
                'category' => 'Restaurant',
                'city' => 'Pune',
                'country' => 'India',
                'description' => 'Family-owned regional Indian restaurant serving wood-fired kebabs, biryanis, and seasonal thalis in Koregaon Park.',
            ]);

            $pdfSource = Source::create([
                'business_id' => $restaurant->id,
                'type' => Source::TYPE_PDF,
                'label' => 'Menu Brochure PDF',
                'extraction_status' => Source::STATUS_EXTRACTED,
                'extracted_text' => "Spice Garden Kitchen\nReservations: +91 9876543210\nMenu: Hyderabadi Biryani - Rs 340, Paneer Tikka - Rs 280, Mango Lassi - Rs 110",
                'extracted_at' => now(),
            ]);

            $webSource = Source::create([
                'business_id' => $restaurant->id,
                'type' => Source::TYPE_WEBSITE,
                'label' => 'Old Website',
                'url' => 'https://spicegarden.example',
                'extraction_status' => Source::STATUS_EXTRACTED,
                'extracted_text' => "Welcome to Spice Garden Kitchen, Lane 7 Koregaon Park, Pune. Contact: +91 9876501234. Email: hello@spicegarden.example",
                'extracted_at' => now(),
            ]);

            Source::create([
                'business_id' => $restaurant->id,
                'type' => Source::TYPE_SOCIAL,
                'label' => 'Instagram Profile',
                'url' => 'https://instagram.com/spicegardenpune',
                'extraction_status' => Source::STATUS_RESTRICTED,
                'extraction_error' => 'Automated access was restricted by Instagram. Please enter key details manually or upload a PDF.',
                'extracted_at' => now(),
            ]);

            // Conflicting phone numbers across PDF and Website
            BusinessFact::create([
                'business_id' => $restaurant->id,
                'source_id' => $pdfSource->id,
                'fact_key' => 'phone',
                'fact_label' => 'Phone Number',
                'fact_value' => '+91 9876543210',
                'extraction_status' => BusinessFact::EXTRACTION_EXTRACTED,
                'verification_status' => BusinessFact::VERIFICATION_UNVERIFIED,
            ]);

            BusinessFact::create([
                'business_id' => $restaurant->id,
                'source_id' => $webSource->id,
                'fact_key' => 'phone',
                'fact_label' => 'Phone Number',
                'fact_value' => '+91 9876501234',
                'extraction_status' => BusinessFact::EXTRACTION_EXTRACTED,
                'verification_status' => BusinessFact::VERIFICATION_UNVERIFIED,
            ]);

            BusinessFact::create([
                'business_id' => $restaurant->id,
                'source_id' => $webSource->id,
                'fact_key' => 'address',
                'fact_label' => 'Street Address',
                'fact_value' => 'Lane 7, Koregaon Park, Pune 411001',
                'extraction_status' => BusinessFact::EXTRACTION_EXTRACTED,
                'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
                'confirmed_by_user_id' => $user->id,
                'confirmed_at' => now(),
            ]);

            BusinessFact::create([
                'business_id' => $restaurant->id,
                'source_id' => $pdfSource->id,
                'fact_key' => 'menu_items',
                'fact_label' => 'Menu / Product Items',
                'fact_value' => "Hyderabadi Biryani - Rs 340\nPaneer Tikka - Rs 280\nMango Lassi - Rs 110",
                'extraction_status' => BusinessFact::EXTRACTION_EXTRACTED,
                'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
                'confirmed_by_user_id' => $user->id,
                'confirmed_at' => now(),
            ]);

            $factService->detectConflicts($restaurant);
            $factService->ensureRequiredFactPlaceholders($restaurant);
        }

        // 2. Fully verified & published business ready to inspect live
        if (! Business::where('slug', 'aroma-roasters-cafe')->exists()) {
            $cafe = $businessService->createBusiness($user, [
                'name' => 'Aroma Roasters Cafe',
                'category' => 'Coffee Shop',
                'city' => 'Bengaluru',
                'country' => 'India',
                'description' => 'Specialty single-origin espresso bar and artisan sourdough bakery in Indiranagar.',
            ]);

            $manualSource = Source::create([
                'business_id' => $cafe->id,
                'type' => Source::TYPE_MANUAL,
                'label' => 'Owner Verified Sheet',
                'extraction_status' => Source::STATUS_EXTRACTED,
                'extracted_text' => 'Phone: +91 8041234567 | Hours: Daily 7:30 AM - 10:00 PM | 12th Main, Indiranagar',
                'extracted_at' => now(),
            ]);

            foreach ([
                ['phone', 'Phone Number', '+91 8041234567'],
                ['email', 'Email Address', 'hello@aromaroasters.example'],
                ['address', 'Street Address', '100 Feet Road, 12th Main, Indiranagar'],
                ['opening_hours', 'Opening Hours', 'Daily 7:30 AM - 10:00 PM'],
                ['menu_items', 'Menu / Product Items', "Single-Origin Pour Over - Rs 220\nFlat White - Rs 190\nAlmond Croissant - Rs 180"],
            ] as [$key, $label, $value]) {
                BusinessFact::create([
                    'business_id' => $cafe->id,
                    'source_id' => $manualSource->id,
                    'fact_key' => $key,
                    'fact_label' => $label,
                    'fact_value' => $value,
                    'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
                    'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
                    'conflict_status' => BusinessFact::CONFLICT_NONE,
                    'confirmed_by_user_id' => $user->id,
                    'confirmed_at' => now(),
                ]);
            }

            $website = $generationService->generateWebsite($cafe, false, 'warm');
            $publishingService->publish($website, $user, 'aroma-roasters-cafe', 'Initial demo publish');
        }
    }
}
