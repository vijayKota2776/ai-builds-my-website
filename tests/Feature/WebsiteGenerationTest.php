<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebsiteGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_structured_website_with_gemini_and_prevents_xss(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-key']);

        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Green Leaf Cafe',
            'slug' => 'green-leaf-cafe',
            'city' => 'Pune',
        ]);

        BusinessFact::create([
            'business_id' => $business->id,
            'fact_key' => 'business_name',
            'fact_label' => 'Business Name',
            'fact_value' => 'Green Leaf Cafe',
            'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
            'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
            'conflict_status' => BusinessFact::CONFLICT_NONE,
        ]);

        BusinessFact::create([
            'business_id' => $business->id,
            'fact_key' => 'phone',
            'fact_label' => 'Phone Number',
            'fact_value' => '+91 9876543210',
            'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
            'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
            'conflict_status' => BusinessFact::CONFLICT_NONE,
        ]);

        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'sections' => [
                            [
                                'type' => 'hero',
                                'heading' => 'Welcome to Green Leaf Cafe<script>alert(1)</script>',
                                'content' => [
                                    'tagline' => 'Fresh & Local',
                                    'description' => 'Serving Pune.',
                                ],
                            ],
                            [
                                'type' => 'contact',
                                'heading' => 'Contact Us',
                                'content' => [
                                    'phone' => '+91 9876543210',
                                ],
                            ],
                        ],
                    ])]]],
                ]],
            ], 200),
        ]);

        $this->actingAs($user)
            ->post(route('businesses.websites.generate', $business), [
                'mode' => 'ai',
                'theme' => 'warm',
            ])
            ->assertRedirect(route('businesses.websites.show', $business));

        $website = Website::where('business_id', $business->id)->firstOrFail();
        $this->assertEquals('warm', $website->theme);

        $hero = $website->sections()->where('type', 'hero')->firstOrFail();
        $this->assertEquals('Welcome to Green Leaf Cafealert(1)', $hero->heading);
        $this->assertStringNotContainsString('<script>', $hero->heading);

        $this->actingAs($user)
            ->get(route('businesses.websites.preview', [$business, $website]))
            ->assertOk()
            ->assertSee('Draft Preview Mode')
            ->assertSee('+91 9876543210');
    }

    public function test_generation_is_blocked_when_conflicts_exist(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Conflict Biz',
            'slug' => 'conflict-biz',
        ]);

        BusinessFact::create([
            'business_id' => $business->id,
            'fact_key' => 'phone',
            'fact_label' => 'Phone',
            'fact_value' => '111',
            'conflict_status' => BusinessFact::CONFLICT_FOUND,
            'verification_status' => BusinessFact::VERIFICATION_UNVERIFIED,
        ]);

        $this->actingAs($user)
            ->post(route('businesses.websites.generate', $business), ['mode' => 'deterministic'])
            ->assertRedirect(route('businesses.websites.show', $business))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('websites', 0);
    }

    public function test_regenerating_single_section_preserves_other_approved_and_edited_sections(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Ocean Bakery',
            'slug' => 'ocean-bakery',
        ]);

        foreach ([
            ['business_name', 'Business Name', 'Ocean Bakery'],
            ['description', 'Description', 'Artisan breads baked daily.'],
            ['phone', 'Phone', '+91 9999988888'],
        ] as [$key, $label, $value]) {
            BusinessFact::create([
                'business_id' => $business->id,
                'fact_key' => $key,
                'fact_label' => $label,
                'fact_value' => $value,
                'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
                'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
                'conflict_status' => BusinessFact::CONFLICT_NONE,
            ]);
        }

        // Initial deterministic build
        $this->actingAs($user)
            ->post(route('businesses.websites.generate', $business), ['mode' => 'deterministic'])
            ->assertRedirect(route('businesses.websites.show', $business));

        $website = Website::firstOrFail();
        $aboutSection = WebsiteSection::where('website_id', $website->id)->where('type', 'about')->firstOrFail();
        $heroSection = WebsiteSection::where('website_id', $website->id)->where('type', 'hero')->firstOrFail();

        // Owner edits and approves the About section
        $this->actingAs($user)
            ->patch(route('businesses.websites.sections.update', [$business, $website, $aboutSection]), [
                'heading' => 'Our Bakery Story',
                'description' => 'Hand-crafted custom copy approved by owner.',
                'is_visible' => '1',
                'is_approved' => '1',
            ])
            ->assertRedirect(route('businesses.websites.show', $business));

        // Regenerate ONLY the Hero section
        $this->actingAs($user)
            ->post(route('businesses.websites.sections.regenerate', [$business, $website, $heroSection]), [
                'mode' => 'deterministic',
            ])
            ->assertRedirect(route('businesses.websites.show', $business));

        $aboutSection->refresh();
        $this->assertEquals('Our Bakery Story', $aboutSection->heading);
        $this->assertEquals('Hand-crafted custom copy approved by owner.', $aboutSection->content['description']);
        $this->assertTrue($aboutSection->is_approved);

        // Full regeneration also preserves approved About section
        $this->actingAs($user)
            ->post(route('businesses.websites.generate', $business), ['mode' => 'deterministic'])
            ->assertRedirect(route('businesses.websites.show', $business));

        $aboutSection->refresh();
        $this->assertEquals('Our Bakery Story', $aboutSection->heading);
        $this->assertEquals('Hand-crafted custom copy approved by owner.', $aboutSection->content['description']);
    }

    public function test_owner_can_switch_theme_and_reorder_sections(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Botanical Spa',
            'slug' => 'botanical-spa',
            'city' => 'Bengaluru',
        ]);

        foreach ([
            ['business_name', 'Business Name', 'Botanical Spa'],
            ['description', 'Description', 'Holistic wellness therapies.'],
            ['services', 'Services', 'Deep Tissue Massage - Rs 2500'],
            ['address', 'Address', 'Indiranagar, Bengaluru'],
        ] as [$key, $label, $value]) {
            BusinessFact::create([
                'business_id' => $business->id,
                'fact_key' => $key,
                'fact_label' => $label,
                'fact_value' => $value,
                'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
                'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
                'conflict_status' => BusinessFact::CONFLICT_NONE,
            ]);
        }

        $this->actingAs($user)
            ->post(route('businesses.websites.generate', $business), ['mode' => 'deterministic']);

        $website = Website::where('business_id', $business->id)->firstOrFail();

        $this->actingAs($user)
            ->patch(route('businesses.websites.theme.update', [$business, $website]), [
                'theme' => 'emerald',
            ])
            ->assertRedirect(route('businesses.websites.show', $business));

        $this->assertEquals('emerald', $website->fresh()->theme);

        $firstSection = $website->sections()->orderBy('sort_order')->firstOrFail();
        $secondSection = $website->sections()->orderBy('sort_order')->skip(1)->firstOrFail();

        $this->actingAs($user)
            ->post(route('businesses.websites.sections.move', [$business, $website, $secondSection]), [
                'direction' => 'up',
            ])
            ->assertRedirect(route('businesses.websites.show', $business));

        $this->assertEquals(1, $secondSection->fresh()->sort_order);
        $this->assertEquals(2, $firstSection->fresh()->sort_order);

        $this->actingAs($user)
            ->get(route('businesses.websites.preview', [$business, $website]))
            ->assertOk()
            ->assertSee('Deep Tissue Massage')
            ->assertSee('Rs 2500')
            ->assertSee('Open in Google Maps');
    }

    public function test_owner_can_add_delete_sections_and_export_standalone_html(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Studio Craft',
            'slug' => 'studio-craft',
            'city' => 'Mumbai',
        ]);

        BusinessFact::create([
            'business_id' => $business->id,
            'fact_key' => 'business_name',
            'fact_label' => 'Business Name',
            'fact_value' => 'Studio Craft',
            'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
            'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
        ]);

        $this->actingAs($user)
            ->post(route('businesses.websites.generate', $business), ['mode' => 'deterministic']);

        $website = Website::where('business_id', $business->id)->firstOrFail();
        $initialCount = $website->sections()->count();

        $this->actingAs($user)
            ->post(route('businesses.websites.sections.store', [$business, $website]), [
                'type' => 'services',
            ])
            ->assertRedirect(route('businesses.websites.show', $business));

        $this->assertEquals($initialCount + 1, $website->sections()->count());

        $added = $website->sections()->where('type', 'services')->firstOrFail();

        $this->actingAs($user)
            ->delete(route('businesses.websites.sections.destroy', [$business, $website, $added]))
            ->assertRedirect(route('businesses.websites.show', $business));

        $this->assertEquals($initialCount, $website->sections()->count());

        $exportResponse = $this->actingAs($user)
            ->get(route('businesses.websites.export', [$business, $website]));

        $exportResponse->assertOk();
        $exportResponse->assertHeader('Content-Disposition', 'attachment; filename="studio-craft.html"');
        $exportResponse->assertSee('Studio Craft');
        $exportResponse->assertSee('<style>', false);
        $exportResponse->assertDontSee('Draft Preview Mode');
    }
}
