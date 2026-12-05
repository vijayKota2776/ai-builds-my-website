<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteSection;
use App\Models\WebsiteVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsitePublishingTest extends TestCase
{
    use RefreshDatabase;

    private function createBusinessWithDraft(User $user, string $name = 'Example Restaurant'): array
    {
        $business = app(\App\Services\BusinessService::class)->createBusiness($user, [
            'name' => $name,
        ]);

        BusinessFact::create([
            'business_id' => $business->id,
            'fact_key' => 'phone',
            'fact_label' => 'Phone',
            'fact_value' => '+91 9876543210',
            'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
            'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
            'conflict_status' => BusinessFact::CONFLICT_NONE,
        ]);

        $this->actingAs($user)
            ->post(route('businesses.websites.generate', $business), ['mode' => 'deterministic']);

        $website = Website::where('business_id', $business->id)->firstOrFail();

        return [$business, $website];
    }

    public function test_owner_can_publish_website_and_visitors_can_access_public_slug(): void
    {
        $user = User::factory()->create();
        [$business, $website] = $this->createBusinessWithDraft($user, 'Example Restaurant');

        // Draft site is not public yet
        $this->get('/sites/example-restaurant')->assertNotFound();

        $this->actingAs($user)
            ->post(route('businesses.websites.publish', [$business, $website]), [
                'slug' => 'example-restaurant',
                'notes' => 'Initial launch',
            ])
            ->assertRedirect(route('businesses.websites.show', $business));

        $website->refresh();
        $this->assertEquals(Website::STATUS_PUBLISHED, $website->status);
        $this->assertEquals('example-restaurant', $website->slug);
        $this->assertNotNull($website->published_version_id);

        $this->assertDatabaseHas('website_versions', [
            'website_id' => $website->id,
            'version_number' => 1,
            'notes' => 'Initial launch',
        ]);

        // Log out and verify public guest access
        $this->post('/logout');
        $this->get('/sites/example-restaurant')
            ->assertOk()
            ->assertSee('Example Restaurant')
            ->assertSee('+91 9876543210')
            ->assertDontSee('Draft Preview Mode');
    }

    public function test_draft_edits_do_not_leak_to_live_site_and_versions_can_be_restored(): void
    {
        $user = User::factory()->create();
        [$business, $website] = $this->createBusinessWithDraft($user, 'Sunrise Cafe');

        $this->actingAs($user)
            ->post(route('businesses.websites.publish', [$business, $website]), [
                'slug' => 'sunrise-cafe',
                'notes' => 'v1 launch',
            ]);

        $hero = WebsiteSection::where('website_id', $website->id)->where('type', 'hero')->firstOrFail();

        // Edit draft hero without republishing
        $this->actingAs($user)
            ->patch(route('businesses.websites.sections.update', [$business, $website, $hero]), [
                'heading' => 'Sunrise Cafe Updated Draft',
                'description' => 'New draft copy',
                'is_visible' => '1',
                'is_approved' => '1',
            ]);

        // Live site still serves v1 snapshot
        $this->get('/sites/sunrise-cafe')
            ->assertOk()
            ->assertSee('Sunrise Cafe')
            ->assertDontSee('Sunrise Cafe Updated Draft');

        // Publish v2
        $this->actingAs($user)
            ->post(route('businesses.websites.publish', [$business, $website]), [
                'slug' => 'sunrise-cafe',
                'notes' => 'v2 update',
            ]);

        $this->get('/sites/sunrise-cafe')
            ->assertOk()
            ->assertSee('Sunrise Cafe Updated Draft');

        // Restore v1 into draft
        $v1 = WebsiteVersion::where('website_id', $website->id)->where('version_number', 1)->firstOrFail();
        $this->actingAs($user)
            ->post(route('businesses.websites.versions.restore', [$business, $website, $v1]))
            ->assertRedirect(route('businesses.websites.show', $business));

        $restoredHero = $website->sections()->where('type', 'hero')->firstOrFail();
        $this->assertEquals('Sunrise Cafe', $restoredHero->heading);

        // Unpublish makes public route 404
        $this->actingAs($user)
            ->post(route('businesses.websites.unpublish', [$business, $website]))
            ->assertRedirect(route('businesses.websites.show', $business));

        $this->get('/sites/sunrise-cafe')->assertNotFound();
    }

    public function test_conflicting_slugs_get_unique_suffix_and_non_owners_are_blocked(): void
    {
        $owner1 = User::factory()->create();
        $owner2 = User::factory()->create();

        [$biz1, $site1] = $this->createBusinessWithDraft($owner1, 'Royal Spa');
        [$biz2, $site2] = $this->createBusinessWithDraft($owner2, 'Royal Spa');

        $this->actingAs($owner1)->post(route('businesses.websites.publish', [$biz1, $site1]), [
            'slug' => 'royal-spa',
        ]);
        $this->actingAs($owner2)->post(route('businesses.websites.publish', [$biz2, $site2]), [
            'slug' => 'royal-spa',
        ]);

        $this->assertEquals('royal-spa', $site1->fresh()->slug);
        $this->assertEquals('royal-spa-2', $site2->fresh()->slug);

        // Owner2 cannot unpublish Owner1's website
        $this->actingAs($owner2)
            ->post(route('businesses.websites.unpublish', [$biz1, $site1]))
            ->assertForbidden();
    }
}
