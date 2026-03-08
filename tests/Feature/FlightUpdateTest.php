<?php

namespace Tests\Feature;

use App\Jobs\UpdateFlightJob;
use App\Models\Flight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class FlightUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function getValidUpdateData(): array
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
                            'cabinClass' => 'Business',
                            'airline' => 'AA',
                            'flightNumber' => 'AA100',
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_updates_flight_via_post_and_dispatches_job(): void
    {
        Queue::fake();
        $flight = Flight::factory()->create();

        $response = $this->postJson("/api/flights/{$flight->id}", $this->getValidUpdateData(), [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(204);
        Queue::assertPushed(UpdateFlightJob::class);
    }

    public function test_updates_flight_via_put_and_dispatches_job(): void
    {
        Queue::fake();
        $flight = Flight::factory()->create();

        $response = $this->putJson("/api/flights/{$flight->id}", $this->getValidUpdateData(), [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(204);
        Queue::assertPushed(UpdateFlightJob::class);
    }

    public function test_update_job_dispatches_with_correct_parameters(): void
    {
        Queue::fake();
        $flight = Flight::factory()->create();
        $data = $this->getValidUpdateData();

        $this->postJson("/api/flights/{$flight->id}", $data, [
            'Api-Key' => config('app.api_key'),
        ]);

        Queue::assertPushed(UpdateFlightJob::class, function ($job) use ($flight, $data) {
            return $job->flightId === $flight->id && $job->data === $data;
        });
    }

    public function test_returns_422_for_invalid_update_data(): void
    {
        $flight = Flight::factory()->create();
        $invalidData = [
            'legs' => [
                [
                    'segments' => [
                        [
                            'origin' => 'INVALID',
                            'destination' => 'JFK',
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->postJson("/api/flights/{$flight->id}", $invalidData, [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(422);
    }

    public function test_returns_401_without_api_key(): void
    {
        $flight = Flight::factory()->create();

        $response = $this->postJson("/api/flights/{$flight->id}", $this->getValidUpdateData());

        $response->assertStatus(401);
    }

    public function test_update_handles_non_existent_flight(): void
    {
        Queue::fake();
        $nonExistentId = '00000000-0000-0000-0000-000000000000';

        $response = $this->postJson("/api/flights/{$nonExistentId}", $this->getValidUpdateData(), [
            'Api-Key' => config('app.api_key'),
        ]);

        $response->assertStatus(204);
        Queue::assertPushed(UpdateFlightJob::class);
    }

    public function test_idempotency_works_for_updates(): void
    {
        Queue::fake();
        $flight = Flight::factory()->create();
        $idempotencyKey = 'update-key-'.uniqid();

        $response1 = $this->postJson("/api/flights/{$flight->id}", $this->getValidUpdateData(), [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response2 = $this->postJson("/api/flights/{$flight->id}", $this->getValidUpdateData(), [
            'Api-Key' => config('app.api_key'),
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response1->assertStatus(204);
        $response2->assertStatus(204);
        Queue::assertPushed(UpdateFlightJob::class, 1);
    }
}
