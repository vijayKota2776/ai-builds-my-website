<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_demo_data_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('businesses', 2);

        $restaurant = Business::where('slug', 'spice-garden-kitchen')->firstOrFail();
        $this->assertEquals(
            2,
            BusinessFact::where('business_id', $restaurant->id)
                ->where('fact_key', 'phone')
                ->where('conflict_status', BusinessFact::CONFLICT_FOUND)
                ->count()
        );

        $this->get('/sites/aroma-roasters-cafe')
            ->assertOk()
            ->assertSee('Aroma Roasters Cafe')
            ->assertSee('+91 8041234567');
    }
}
