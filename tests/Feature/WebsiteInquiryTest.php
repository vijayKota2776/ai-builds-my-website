<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteInquiry;
use App\Services\BusinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteInquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_submit_inquiry_on_published_site_and_owner_can_manage_it(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $business = app(BusinessService::class)->createBusiness($owner, ['name' => 'Aroma Cafe']);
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

        // Draft site rejects inquiries
        $this->post('/sites/' . $website->slug . '/inquire', [
            'visitor_name' => 'Rahul',
            'visitor_email' => 'rahul@example.com',
            'message' => 'Are you open?',
        ])->assertNotFound();

        $this->actingAs($owner)->post(route('businesses.websites.publish', [$business, $website]), [
            'slug' => 'aroma-cafe',
        ]);

        $this->post('/logout');

        // Guest visitor submits inquiry
        $this->post('/sites/aroma-cafe/inquire', [
            'visitor_name' => 'Rahul Sharma',
            'visitor_email' => 'rahul@example.com',
            'visitor_phone' => '+91 9000011111',
            'message' => 'Table for 4 at 8 PM please. <script>alert(1)</script>',
        ])->assertRedirect(route('sites.public', 'aroma-cafe') . '#section-contact');

        $inquiry = WebsiteInquiry::firstOrFail();
        $this->assertEquals('Rahul Sharma', $inquiry->visitor_name);
        $this->assertEquals('Table for 4 at 8 PM please. alert(1)', $inquiry->message);
        $this->assertEquals(WebsiteInquiry::STATUS_NEW, $inquiry->status);

        // Other user cannot view or modify owner's inquiries
        $this->actingAs($otherUser)
            ->get(route('businesses.inquiries.index', $business))
            ->assertForbidden();

        // Owner views and marks read
        $this->actingAs($owner)
            ->get(route('businesses.inquiries.index', $business))
            ->assertOk()
            ->assertSee('Rahul Sharma');

        $this->actingAs($owner)
            ->patch(route('businesses.inquiries.update', [$business, $inquiry]), ['status' => 'read'])
            ->assertRedirect(route('businesses.inquiries.index', $business));

        $this->assertEquals(WebsiteInquiry::STATUS_READ, $inquiry->fresh()->status);

        $this->actingAs($owner)
            ->delete(route('businesses.inquiries.destroy', [$business, $inquiry]))
            ->assertRedirect(route('businesses.inquiries.index', $business));

        $this->assertDatabaseCount('website_inquiries', 0);
    }
}
