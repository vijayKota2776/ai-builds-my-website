<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FactVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_fact_extraction_detects_conflicts_and_user_can_resolve_them(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-key']);

        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Spice Garden',
            'slug' => 'spice-garden',
        ]);

        $pdfSource = Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_PDF,
            'label' => 'Business PDF',
            'extraction_status' => Source::STATUS_EXTRACTED,
            'extracted_text' => 'Call +91 9876543210 for reservations.',
        ]);

        $webSource = Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_WEBSITE,
            'label' => 'Website',
            'extraction_status' => Source::STATUS_EXTRACTED,
            'extracted_text' => 'Phone: +91 9876501234. Open 11am - 11pm.',
        ]);

        Http::fakeSequence()
            ->push([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'facts' => [
                            ['key' => 'phone', 'label' => 'Phone Number', 'value' => '+91 9876543210'],
                        ],
                    ])]]],
                ]],
            ], 200)
            ->push([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'facts' => [
                            ['key' => 'phone', 'label' => 'Phone Number', 'value' => '+91 9876501234'],
                            ['key' => 'opening_hours', 'label' => 'Opening Hours', 'value' => '11am - 11pm'],
                        ],
                    ])]]],
                ]],
            ], 200);

        $response = $this->actingAs($user)->post(route('businesses.facts.extract', $business));
        $response->assertRedirect(route('businesses.facts.index', $business));
        $response->assertSessionHas('status');

        $pdfFact = BusinessFact::where('source_id', $pdfSource->id)->where('fact_key', 'phone')->firstOrFail();
        $webFact = BusinessFact::where('source_id', $webSource->id)->where('fact_key', 'phone')->firstOrFail();

        $this->assertEquals(BusinessFact::CONFLICT_FOUND, $pdfFact->conflict_status);
        $this->assertEquals(BusinessFact::CONFLICT_FOUND, $webFact->conflict_status);

        // Missing essential facts like address should have a missing placeholder
        $this->assertDatabaseHas('business_facts', [
            'business_id' => $business->id,
            'fact_key' => 'address',
            'extraction_status' => BusinessFact::EXTRACTION_MISSING,
        ]);

        // Resolve conflict by confirming PDF phone number
        $this->actingAs($user)
            ->post(route('businesses.facts.confirm', [$business, $pdfFact]), [
                'fact_value' => '+91 9876543210',
            ])
            ->assertRedirect(route('businesses.facts.index', $business));

        $this->assertEquals(BusinessFact::VERIFICATION_CONFIRMED, $pdfFact->fresh()->verification_status);
        $this->assertEquals(BusinessFact::CONFLICT_RESOLVED, $pdfFact->fresh()->conflict_status);
        $this->assertEquals(BusinessFact::VERIFICATION_REJECTED, $webFact->fresh()->verification_status);
        $this->assertEquals(BusinessFact::CONFLICT_RESOLVED, $webFact->fresh()->conflict_status);
    }

    public function test_missing_gemini_key_is_handled_gracefully(): void
    {
        config(['services.gemini.api_key' => '']);

        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Demo Salon',
            'slug' => 'demo-salon',
        ]);

        Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_MANUAL,
            'label' => 'Notes',
            'extraction_status' => Source::STATUS_EXTRACTED,
            'extracted_text' => 'Open Tue-Sun 10am-8pm',
        ]);

        $response = $this->actingAs($user)->post(route('businesses.facts.extract', $business));
        $response->assertRedirect(route('businesses.facts.index', $business));
        $response->assertSessionHas('error');
    }

    public function test_user_can_manually_add_and_reject_facts_and_fill_missing_placeholder(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Cafe Blossom',
            'slug' => 'cafe-blossom',
        ]);

        // Visiting index creates missing placeholders
        $this->actingAs($user)->get(route('businesses.facts.index', $business))
            ->assertOk()
            ->assertSee('Missing Essential Information');

        $missingHours = BusinessFact::where('business_id', $business->id)
            ->where('fact_key', 'opening_hours')
            ->firstOrFail();

        $this->actingAs($user)
            ->post(route('businesses.facts.confirm', [$business, $missingHours]), [
                'fact_value' => 'Mon-Sun 8am - 9pm',
            ])
            ->assertRedirect(route('businesses.facts.index', $business));

        $this->assertEquals(BusinessFact::VERIFICATION_CONFIRMED, $missingHours->fresh()->verification_status);
        $this->assertEquals('Mon-Sun 8am - 9pm', $missingHours->fresh()->fact_value);

        // Add manual email fact
        $this->actingAs($user)
            ->post(route('businesses.facts.store', $business), [
                'fact_key' => 'email',
                'fact_label' => 'Email Address',
                'fact_value' => 'hello@cafeblossom.test',
            ])
            ->assertRedirect(route('businesses.facts.index', $business));

        $emailFact = BusinessFact::where('business_id', $business->id)->where('fact_key', 'email')->firstOrFail();
        $this->assertEquals(BusinessFact::VERIFICATION_CONFIRMED, $emailFact->verification_status);

        // Reject email fact
        $this->actingAs($user)
            ->post(route('businesses.facts.reject', [$business, $emailFact]))
            ->assertRedirect(route('businesses.facts.index', $business));

        $this->assertEquals(BusinessFact::VERIFICATION_REJECTED, $emailFact->fresh()->verification_status);
    }
}
