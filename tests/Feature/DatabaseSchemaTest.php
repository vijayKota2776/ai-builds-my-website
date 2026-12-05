<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\Source;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteSection;
use App\Models\WebsiteVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_core_tables_exist(): void
    {
        foreach ([
            'users',
            'businesses',
            'sources',
            'business_facts',
            'websites',
            'website_sections',
            'website_versions',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table {$table} to exist.");
        }
    }

    public function test_core_model_relationships_and_cascades_work(): void
    {
        $user = User::factory()->create();

        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Spice Garden',
            'slug' => 'spice-garden',
            'category' => 'Restaurant',
            'city' => 'Pune',
        ]);

        $source = Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_PDF,
            'label' => 'menu.pdf',
            'extraction_status' => Source::STATUS_EXTRACTED,
            'extracted_text' => 'Phone: +91 9876543210',
        ]);

        $fact = BusinessFact::create([
            'business_id' => $business->id,
            'source_id' => $source->id,
            'fact_key' => 'phone',
            'fact_label' => 'Phone Number',
            'fact_value' => '+91 9876543210',
            'extraction_status' => BusinessFact::EXTRACTION_EXTRACTED,
            'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
            'conflict_status' => BusinessFact::CONFLICT_NONE,
            'confirmed_by_user_id' => $user->id,
            'confirmed_at' => now(),
        ]);

        $website = Website::create([
            'business_id' => $business->id,
            'title' => 'Spice Garden',
            'slug' => 'spice-garden-site',
            'status' => Website::STATUS_DRAFT,
        ]);

        $section = WebsiteSection::create([
            'website_id' => $website->id,
            'type' => 'hero',
            'heading' => 'Welcome to Spice Garden',
            'content' => ['description' => 'Authentic flavors in Pune.'],
            'sort_order' => 1,
        ]);

        $version = WebsiteVersion::create([
            'website_id' => $website->id,
            'version_number' => 1,
            'snapshot' => ['title' => 'Spice Garden', 'sections' => []],
            'created_by_user_id' => $user->id,
        ]);

        $website->update(['published_version_id' => $version->id]);

        $this->assertTrue($user->businesses->contains($business));
        $this->assertTrue($business->sources->contains($source));
        $this->assertTrue($business->facts->contains($fact));
        $this->assertTrue($fact->isVerified());
        $this->assertTrue($website->sections->contains($section));
        $this->assertTrue($website->versions->contains($version));
        $this->assertEquals($version->id, $website->fresh()->publishedVersion->id);
    }
}
