<?php

namespace Tests\Feature;

use App\Models\BusinessFact;
use App\Models\User;
use App\Models\Website;
use App\Services\BusinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MultiLanguageWebsiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_generate_and_translate_website_into_another_language_and_publish(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-key']);

        $owner = User::factory()->create();
        $business = app(BusinessService::class)->createBusiness($owner, [
            'name' => 'Spice Garden',
            'city' => 'Pune',
        ]);

        BusinessFact::create([
            'business_id' => $business->id,
            'fact_key' => 'phone',
            'fact_label' => 'Phone',
            'fact_value' => '+91 9876543210',
            'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
            'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
        ]);

        // Initial deterministic English draft
        $this->actingAs($owner)
            ->post(route('businesses.websites.generate', $business), ['mode' => 'deterministic'])
            ->assertRedirect(route('businesses.websites.show', $business));

        $website = Website::where('business_id', $business->id)->firstOrFail();

        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'sections' => [
                            [
                                'type' => 'hero',
                                'heading' => 'स्पाइस गार्डन में आपका स्वागत है',
                                'content' => [
                                    'tagline' => 'पुणे का प्रामाणिक स्वाद',
                                    'description' => 'सत्यापित पारिवारिक रेस्तरां।',
                                    'cta_label' => 'संपर्क करें',
                                ],
                            ],
                            [
                                'type' => 'contact',
                                'heading' => 'संपर्क करें',
                                'content' => [
                                    'phone' => '+91 9876543210',
                                ],
                            ],
                        ],
                    ])]]],
                ]],
            ], 200),
        ]);

        // Translate website to Hindi
        $this->actingAs($owner)
            ->post(route('businesses.websites.translate', [$business, $website]), [
                'language' => 'hi',
            ])
            ->assertRedirect(route('businesses.websites.show', $business));

        $this->assertEquals('hi', $website->fresh()->language);

        // Publish and verify lang attribute + localized labels + preserved phone number
        $this->actingAs($owner)
            ->post(route('businesses.websites.publish', [$business, $website]), [
                'slug' => 'spice-garden-hi',
            ]);

        $this->get('/sites/spice-garden-hi')
            ->assertOk()
            ->assertSee('lang="hi"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('स्पाइस गार्डन में आपका स्वागत है')
            ->assertSee('+91 9876543210')
            ->assertSee('संपर्क करें');
    }

    public function test_arabic_language_renders_rtl_direction(): void
    {
        $owner = User::factory()->create();
        $business = app(BusinessService::class)->createBusiness($owner, ['name' => 'Al Noor']);

        BusinessFact::create([
            'business_id' => $business->id,
            'fact_key' => 'phone',
            'fact_label' => 'Phone',
            'fact_value' => '+971 501234567',
            'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
            'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
        ]);

        $this->actingAs($owner)
            ->post(route('businesses.websites.generate', $business), [
                'mode' => 'deterministic',
                'language' => 'ar',
            ]);

        $website = Website::where('business_id', $business->id)->firstOrFail();

        $this->actingAs($owner)
            ->get(route('businesses.websites.preview', [$business, $website]))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('تواصل معنا');
    }
}
