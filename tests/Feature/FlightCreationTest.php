<?php

namespace Tests\Feature;

use App\Models\Flight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlightCreationTest extends TestCase
{
    use RefreshDatabase;

    private function getValidFlightData(): array
    {
        return [
            'legs' => [
                [
                    'segments' => [
                        [
                            'origin' => 'LAX',
                            'destination' => 'JFK',
                            'departure' => '2026-04-01T10:00:00',
                            'arrival' => '2026-04-01T18:00:00',
                            'cabinClass' => 'Economy',
                            'airline' => 'AA',
                            'flightNumber' => 'AA100',
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_creates_flight_successfully_with_valid_data(): void
    {
        $response = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['flightId'])
            ->assertJson(fn ($json) => $json->where('flightId', fn ($id) => is_string($id)));

        $this->assertDatabaseHas('flights', [
            'id' => $response->json('flightId'),
        ]);
    }

    public function test_creates_flight_with_multiple_legs(): void
    {
        $data = [
            'legs' => [
                [
                    'segments' => [
                        [
                            'origin' => 'LAX',
                            'destination' => 'JFK',
                            'departure' => '2026-04-01T10:00:00',
                            'arrival' => '2026-04-01T18:00:00',
                            'cabinClass' => 'Economy',
                            'airline' => 'AA',
                            'flightNumber' => 'AA100',
                        ],
                    ],
                ],
                [
                    'segments' => [
                        [
                            'origin' => 'JFK',
                            'destination' => 'LHR',
                            'departure' => '2026-04-02T20:00:00',
                            'arrival' => '2026-04-03T08:00:00',
                            'cabinClass' => 'Business',
                            'airline' => 'BA',
                            'flightNumber' => 'BA200',
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->postJson('/api/flights', $data, [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(201);

        $flight = Flight::with('legs.segments')->find($response->json('flightId'));
        $this->assertCount(2, $flight->legs);
    }

    public function test_creates_flight_with_multiple_segments_per_leg(): void
    {
        $data = [
            'legs' => [
                [
                    'segments' => [
                        [
                            'origin' => 'LAX',
                            'destination' => 'DFW',
                            'departure' => '2026-04-01T10:00:00',
                            'arrival' => '2026-04-01T15:00:00',
                            'cabinClass' => 'Economy',
                            'airline' => 'AA',
                            'flightNumber' => 'AA100',
                        ],
                        [
                            'origin' => 'DFW',
                            'destination' => 'JFK',
                            'departure' => '2026-04-01T16:00:00',
                            'arrival' => '2026-04-01T21:00:00',
                            'cabinClass' => 'Economy',
                            'airline' => 'AA',
                            'flightNumber' => 'AA200',
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->postJson('/api/flights', $data, [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(201);

        $flight = Flight::with('legs.segments')->find($response->json('flightId'));
        $this->assertCount(2, $flight->legs->first()->segments);
    }

    public function test_returns_422_for_missing_required_fields(): void
    {
        $response = $this->postJson('/api/flights', [], [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['legs']);
    }

    public function test_returns_422_for_invalid_airport_code(): void
    {
        $data = $this->getValidFlightData();
        $data['legs'][0]['segments'][0]['origin'] = 'LAXX';

        $response = $this->postJson('/api/flights', $data, [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['legs.0.segments.0.origin']);
    }

    public function test_returns_422_for_invalid_date_format(): void
    {
        $data = $this->getValidFlightData();
        $data['legs'][0]['segments'][0]['departure'] = '2026-04-01 10:00:00';

        $response = $this->postJson('/api/flights', $data, [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['legs.0.segments.0.departure']);
    }

    public function test_returns_422_when_arrival_before_departure(): void
    {
        $data = $this->getValidFlightData();
        $data['legs'][0]['segments'][0]['arrival'] = '2026-04-01T08:00:00';

        $response = $this->postJson('/api/flights', $data, [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['legs.0.segments.0.arrival']);
    }

    public function test_returns_401_without_api_key(): void
    {
        $response = $this->postJson('/api/flights', $this->getValidFlightData());

        $response->assertStatus(401);
    }

    public function test_returns_401_with_invalid_api_key(): void
    {
        $response = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => 'invalid-key',
        ]);

        $response->assertStatus(401);
    }

    public function test_idempotency_returns_same_result_with_same_key(): void
    {
        $idempotencyKey = 'test-key-'.uniqid();

        $response1 = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response2 = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response1->assertStatus(201);
        $response2->assertStatus(201);
        $this->assertEquals($response1->json(), $response2->json());
    }
}
