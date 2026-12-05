<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Source;
use App\Models\User;
use App\Services\Extraction\UrlSafetyGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SourceTest extends TestCase
{
    use RefreshDatabase;

    private function bindPublicDnsGuard(): void
    {
        $this->app->instance(UrlSafetyGuard::class, new class extends UrlSafetyGuard {
            protected function resolveHostIps(string $host): array
            {
                return $host === 'internal.local' ? ['127.0.0.1'] : ['93.184.216.34'];
            }
        });
    }

    public function test_user_can_extract_website_url_source(): void
    {
        $this->bindPublicDnsGuard();

        Http::fake([
            'https://spicegarden.example/*' => Http::response(
                '<html><head><title>Spice Garden</title><meta name="description" content="Best biryani in Pune"></head><body><h1>Welcome</h1><p>Call +91 9876543210</p></body></html>',
                200
            ),
        ]);

        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Spice Garden',
            'slug' => 'spice-garden',
        ]);

        $response = $this->actingAs($user)->post(route('businesses.sources.url', $business), [
            'type' => Source::TYPE_WEBSITE,
            'url' => 'https://spicegarden.example/home',
            'label' => 'Official Site',
        ]);

        $response->assertRedirect(route('businesses.sources.index', $business));
        $response->assertSessionHas('status');

        $source = Source::where('business_id', $business->id)->firstOrFail();
        $this->assertEquals(Source::STATUS_EXTRACTED, $source->extraction_status);
        $this->assertStringContainsString('Spice Garden', (string) $source->extracted_text);
        $this->assertStringContainsString('+91 9876543210', (string) $source->extracted_text);
    }

    public function test_restricted_social_media_page_reports_honest_restriction(): void
    {
        $this->bindPublicDnsGuard();

        Http::fake([
            'https://instagram.com/*' => Http::response('Forbidden', 403),
        ]);

        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Spice Garden',
            'slug' => 'spice-garden',
        ]);

        $response = $this->actingAs($user)->post(route('businesses.sources.url', $business), [
            'type' => Source::TYPE_SOCIAL,
            'url' => 'https://instagram.com/spicegarden',
        ]);

        $response->assertRedirect(route('businesses.sources.index', $business));
        $response->assertSessionHas('error');

        $source = Source::where('business_id', $business->id)->firstOrFail();
        $this->assertEquals(Source::STATUS_RESTRICTED, $source->extraction_status);
        $this->assertStringContainsString('Instagram', (string) $source->extraction_error);
        $this->assertNull($source->extracted_text);
    }

    public function test_ssrf_url_is_rejected_before_fetching(): void
    {
        $this->bindPublicDnsGuard();
        Http::fake();

        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Test Biz',
            'slug' => 'test-biz',
        ]);

        $response = $this->actingAs($user)->post(route('businesses.sources.url', $business), [
            'type' => Source::TYPE_WEBSITE,
            'url' => 'http://127.0.0.1:8080/secret',
        ]);

        $response->assertSessionHasErrors('url');
        $this->assertDatabaseCount('sources', 0);
        Http::assertNothingSent();
    }

    public function test_redirect_to_private_ip_is_blocked(): void
    {
        $this->bindPublicDnsGuard();

        Http::fake([
            'https://redirector.example/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data']),
        ]);

        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Test Biz',
            'slug' => 'test-biz',
        ]);

        $this->actingAs($user)->post(route('businesses.sources.url', $business), [
            'type' => Source::TYPE_WEBSITE,
            'url' => 'https://redirector.example/go',
        ]);

        $source = Source::firstOrFail();
        $this->assertEquals(Source::STATUS_FAILED, $source->extraction_status);
        $this->assertStringContainsString('Redirect target blocked', (string) $source->extraction_error);
    }

    public function test_user_can_upload_price_list_document_and_gallery_image_and_manual_note(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Cafe Aroma',
            'slug' => 'cafe-aroma',
        ]);

        $csvFile = UploadedFile::fake()->createWithContent('menu.csv', "Item,Price\nEspresso,120\nCappuccino,180");
        $this->actingAs($user)->post(route('businesses.sources.document', $business), [
            'type' => Source::TYPE_PRICE_LIST,
            'document' => $csvFile,
            'label' => 'Coffee Menu',
        ])->assertRedirect(route('businesses.sources.index', $business));

        $this->assertDatabaseHas('sources', [
            'business_id' => $business->id,
            'type' => Source::TYPE_PRICE_LIST,
            'label' => 'Coffee Menu',
            'extraction_status' => Source::STATUS_EXTRACTED,
        ]);

        $image = UploadedFile::fake()->image('interior.jpg', 640, 480);
        $this->actingAs($user)->post(route('businesses.sources.image', $business), [
            'image' => $image,
            'caption' => 'Cozy Seating Area',
        ])->assertRedirect(route('businesses.sources.index', $business));

        $imageSource = Source::where('type', Source::TYPE_IMAGE)->firstOrFail();
        $this->get(route('media.source', $imageSource))->assertOk();

        $this->actingAs($user)->post(route('businesses.sources.manual', $business), [
            'label' => 'Hours',
            'content' => 'Open daily 8am - 10pm',
        ])->assertRedirect(route('businesses.sources.index', $business));

        $this->assertDatabaseHas('sources', [
            'business_id' => $business->id,
            'type' => Source::TYPE_MANUAL,
            'label' => 'Hours',
        ]);
    }
}
