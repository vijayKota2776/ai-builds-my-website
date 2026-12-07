<?php

namespace Tests\Feature;

use App\Models\BusinessFact;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteVisit;
use App\Services\BusinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_visits_are_recorded_and_bots_and_previews_are_ignored(): void
    {
        $owner = User::factory()->create();
        $business = app(BusinessService::class)->createBusiness($owner, ['name' => 'Metric Cafe']);

        BusinessFact::create([
            'business_id' => $business->id,
            'fact_key' => 'phone',
            'fact_label' => 'Phone',
            'fact_value' => '+91 9876543210',
            'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
            'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
        ]);

        $this->actingAs($owner)->post(route('businesses.websites.generate', $business), ['mode' => 'deterministic']);
        $website = Website::where('business_id', $business->id)->firstOrFail();

        // Owner preview should not count as a visitor view
        $this->actingAs($owner)->get(route('businesses.websites.preview', [$business, $website]))->assertOk();
        $this->assertDatabaseCount('website_visits', 0);

        $this->actingAs($owner)->post(route('businesses.websites.publish', [$business, $website]), [
            'slug' => 'metric-cafe',
        ]);

        $this->post('/logout');

        // Two real visitor views + one bot view
        $this->withHeader('User-Agent', 'Mozilla/5.0')->get('/sites/metric-cafe')->assertOk();
        $this->withHeader('User-Agent', 'Mozilla/5.0')->get('/sites/metric-cafe')->assertOk();
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/sites/metric-cafe')->assertOk();

        $this->assertEquals(2, WebsiteVisit::where('website_id', $website->id)->sum('views_count'));

        // Submit one inquiry -> 50.0% conversion
        $this->post('/sites/metric-cafe/inquire', [
            'visitor_name' => 'Kiran',
            'visitor_email' => 'kiran@example.com',
            'message' => 'Hello!',
        ]);

        $this->actingAs($owner)
            ->get(route('businesses.show', $business))
            ->assertOk()
            ->assertSee('Visitor Analytics (Last 7 Days)')
            ->assertSee('50%');
    }
}
