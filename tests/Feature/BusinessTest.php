<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_businesses(): void
    {
        $this->get('/businesses')->assertRedirect('/login');
        $this->post('/businesses', ['name' => 'Demo'])->assertRedirect('/login');
    }

    public function test_user_can_create_view_update_and_delete_own_business(): void
    {
        $user = User::factory()->create();

        $createResponse = $this->actingAs($user)->post('/businesses', [
            'name' => 'Spice Garden',
            'category' => 'Restaurant',
            'city' => 'Pune',
            'country' => 'India',
            'description' => 'Authentic regional dishes.',
        ]);

        $business = Business::where('user_id', $user->id)->firstOrFail();
        $createResponse->assertRedirect(route('businesses.show', $business));
        $this->assertEquals('spice-garden', $business->slug);

        // Owner-provided fields are immediately saved as confirmed manual facts
        $this->assertDatabaseHas('business_facts', [
            'business_id' => $business->id,
            'fact_key' => 'business_name',
            'fact_value' => 'Spice Garden',
            'extraction_status' => BusinessFact::EXTRACTION_MANUAL,
            'verification_status' => BusinessFact::VERIFICATION_CONFIRMED,
        ]);

        $this->actingAs($user)
            ->get(route('businesses.show', $business))
            ->assertOk()
            ->assertSee('Spice Garden')
            ->assertSee('Confirmed Profile Facts');

        $this->actingAs($user)
            ->put(route('businesses.update', $business), [
                'name' => 'Spice Garden Bistro',
                'category' => 'Restaurant',
                'city' => 'Mumbai',
                'country' => 'India',
                'description' => 'Updated description.',
            ])
            ->assertRedirect(route('businesses.show', $business));

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'name' => 'Spice Garden Bistro',
            'city' => 'Mumbai',
        ]);

        $this->actingAs($user)
            ->delete(route('businesses.destroy', $business))
            ->assertRedirect(route('businesses.index'));

        $this->assertDatabaseMissing('businesses', ['id' => $business->id]);
    }

    public function test_duplicate_business_names_get_unique_slugs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/businesses', ['name' => 'Blue Cafe']);
        $this->actingAs($user)->post('/businesses', ['name' => 'Blue Cafe']);

        $slugs = Business::orderBy('id')->pluck('slug')->all();
        $this->assertSame(['blue-cafe', 'blue-cafe-2'], $slugs);
    }

    public function test_user_cannot_access_or_modify_another_users_business(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $business = Business::create([
            'user_id' => $owner->id,
            'name' => 'Private Bakery',
            'slug' => 'private-bakery',
        ]);

        $this->actingAs($otherUser)->get(route('businesses.show', $business))->assertForbidden();
        $this->actingAs($otherUser)->get(route('businesses.edit', $business))->assertForbidden();
        $this->actingAs($otherUser)->put(route('businesses.update', $business), ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($otherUser)->delete(route('businesses.destroy', $business))->assertForbidden();
    }
}
