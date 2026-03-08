<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class MiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Redis::flushall();
    }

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

    // API Key Middleware Tests

    public function test_allows_request_with_valid_api_key(): void
    {
        $response = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertSuccessful();
    }

    public function test_rejects_request_without_api_key(): void
    {
        $response = $this->postJson('/api/flights', $this->getValidFlightData());

        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthorized']);
    }

    public function test_rejects_request_with_invalid_api_key(): void
    {
        $response = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => 'wrong-api-key',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthorized']);
    }

    public function test_rejects_request_with_empty_api_key(): void
    {
        $response = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => '',
        ]);

        $response->assertStatus(401);
    }

    // Idempotency Middleware Tests

    public function test_idempotency_returns_cached_response_for_duplicate_post_request(): void
    {
        $idempotencyKey = 'test-key-'.uniqid();
        $headers = [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ];

        $response1 = $this->postJson('/api/flights', $this->getValidFlightData(), $headers);
        $response2 = $this->postJson('/api/flights', $this->getValidFlightData(), $headers);

        $response1->assertStatus(201);
        $response2->assertStatus(201);
        $this->assertEquals($response1->json('flightId'), $response2->json('flightId'));
    }

    public function test_idempotency_creates_different_resources_for_different_keys(): void
    {
        $key1 = 'test-key-1-'.uniqid();
        $key2 = 'test-key-2-'.uniqid();

        $response1 = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $key1,
        ]);

        $response2 = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $key2,
        ]);

        $response1->assertStatus(201);
        $response2->assertStatus(201);
        $this->assertNotEquals($response1->json('flightId'), $response2->json('flightId'));
    }

    public function test_idempotency_does_not_affect_get_requests(): void
    {
        $flight = \App\Models\Flight::factory()->create();
        $idempotencyKey = 'test-key-'.uniqid();

        $response1 = $this->getJson("/api/flights/{$flight->id}", [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response2 = $this->getJson("/api/flights/{$flight->id}", [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response1->assertStatus(200);
        $response2->assertStatus(200);
    }

    public function test_idempotency_processes_request_normally_without_key(): void
    {
        $response1 = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => config('app.api_key'),
        ]);

        $response2 = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => config('app.api_key'),
        ]);

        $response1->assertStatus(201);
        $response2->assertStatus(201);
        $this->assertNotEquals($response1->json('flightId'), $response2->json('flightId'));
    }

    public function test_idempotency_key_scoped_to_endpoint(): void
    {
        $idempotencyKey = 'test-key-'.uniqid();
        $flight = \App\Models\Flight::factory()->create();

        $response1 = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response2 = $this->postJson("/api/flights/{$flight->id}", $this->getValidFlightData(), [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response1->assertStatus(201);
        $response2->assertStatus(204);
    }

    public function test_idempotency_caches_error_responses(): void
    {
        $idempotencyKey = 'test-key-'.uniqid();
        $invalidData = ['legs' => []];

        $response1 = $this->postJson('/api/flights', $invalidData, [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response2 = $this->postJson('/api/flights', $invalidData, [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response1->assertStatus(422);
        $response2->assertStatus(422);
        $this->assertEquals($response1->json(), $response2->json());
    }

    // Combined Middleware Tests

    public function test_both_middlewares_work_together(): void
    {
        $idempotencyKey = 'test-key-'.uniqid();

        // Valid API key + idempotency key
        $response = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response->assertStatus(201);

        // Invalid API key should fail regardless of idempotency
        $response2 = $this->postJson('/api/flights', $this->getValidFlightData(), [
            'Api-Key' => 'wrong-key',
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response2->assertStatus(401);
    }
}
