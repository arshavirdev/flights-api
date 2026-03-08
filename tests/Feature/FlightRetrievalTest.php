<?php

namespace Tests\Feature;

use App\Models\Flight;
use App\Models\Leg;
use App\Models\Segment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlightRetrievalTest extends TestCase
{
    use RefreshDatabase;

    public function test_retrieves_existing_flight_successfully(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create(['order' => 0]);
        Segment::factory()->for($leg)->create([
            'origin' => 'LAX',
            'destination' => 'JFK',
            'order' => 0,
        ]);

        $response = $this->getJson("/api/flights/{$flight->id}", [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'legs' => [
                    '*' => [
                        'segments' => [
                            '*' => [
                                'origin',
                                'destination',
                                'departure',
                                'arrival',
                                'cabinClass',
                                'airline',
                                'flightNumber',
                            ],
                        ],
                    ],
                ],
            ]);
    }

    public function test_returns_404_for_non_existent_flight(): void
    {
        $nonExistentId = '00000000-0000-0000-0000-000000000000';

        $response = $this->getJson("/api/flights/{$nonExistentId}", [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(404);
    }

    public function test_returns_flight_with_multiple_legs(): void
    {
        $flight = Flight::factory()->create();
        $leg1 = Leg::factory()->for($flight)->create(['order' => 0]);
        $leg2 = Leg::factory()->for($flight)->create(['order' => 1]);

        Segment::factory()->for($leg1)->create(['order' => 0]);
        Segment::factory()->for($leg2)->create(['order' => 0]);

        $response = $this->getJson("/api/flights/{$flight->id}", [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertCount(2, $data['legs']);
    }

    public function test_returns_flight_with_multiple_segments_per_leg(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create(['order' => 0]);

        Segment::factory()->for($leg)->create([
            'origin' => 'LAX',
            'destination' => 'DFW',
            'order' => 0,
        ]);
        Segment::factory()->for($leg)->create([
            'origin' => 'DFW',
            'destination' => 'JFK',
            'order' => 1,
        ]);

        $response = $this->getJson("/api/flights/{$flight->id}", [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertCount(2, $data['legs'][0]['segments']);
    }

    public function test_legs_are_ordered_correctly(): void
    {
        $flight = Flight::factory()->create();
        $leg2 = Leg::factory()->for($flight)->create(['order' => 1]);
        $leg1 = Leg::factory()->for($flight)->create(['order' => 0]);

        Segment::factory()->for($leg1)->create(['origin' => 'LAX', 'order' => 0]);
        Segment::factory()->for($leg2)->create(['origin' => 'JFK', 'order' => 0]);

        $response = $this->getJson("/api/flights/{$flight->id}", [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertEquals('LAX', $data['legs'][0]['segments'][0]['origin']);
        $this->assertEquals('JFK', $data['legs'][1]['segments'][0]['origin']);
    }

    public function test_segments_are_ordered_correctly(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create(['order' => 0]);

        Segment::factory()->for($leg)->create(['origin' => 'DFW', 'order' => 1]);
        Segment::factory()->for($leg)->create(['origin' => 'LAX', 'order' => 0]);

        $response = $this->getJson("/api/flights/{$flight->id}", [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertEquals('LAX', $data['legs'][0]['segments'][0]['origin']);
        $this->assertEquals('DFW', $data['legs'][0]['segments'][1]['origin']);
    }

    public function test_returns_401_without_api_key(): void
    {
        $flight = Flight::factory()->create();

        $response = $this->getJson("/api/flights/{$flight->id}");

        $response->assertStatus(401);
    }

    public function test_returns_401_with_invalid_api_key(): void
    {
        $flight = Flight::factory()->create();

        $response = $this->getJson("/api/flights/{$flight->id}", [
            'Api-Key' => 'invalid-key',
        ]);

        $response->assertStatus(401);
    }
}
