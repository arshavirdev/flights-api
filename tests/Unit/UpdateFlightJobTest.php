<?php

namespace Tests\Unit;

use App\Exceptions\FlightNotFoundException;
use App\Jobs\UpdateFlightJob;
use App\Models\Flight;
use App\Models\Leg;
use App\Models\Segment;
use App\Services\FlightService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateFlightJobTest extends TestCase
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

    public function test_job_executes_successfully_with_existing_flight(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create(['order' => 0]);
        Segment::factory()->for($leg)->create(['origin' => 'LAX', 'order' => 0]);

        $data = $this->getValidUpdateData();
        $job = new UpdateFlightJob($flight->id, $data);

        $job->handle(new FlightService);

        $updatedFlight = Flight::with('legs.segments')->find($flight->id);
        $this->assertEquals('JFK', $updatedFlight->legs->first()->segments->first()->destination);
    }

    public function test_job_throws_exception_for_non_existent_flight(): void
    {
        $this->expectException(FlightNotFoundException::class);

        $job = new UpdateFlightJob('00000000-0000-0000-0000-000000000000', $this->getValidUpdateData());

        $job->handle(new FlightService);
    }

    public function test_job_updates_flight_data_correctly(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create(['order' => 0]);
        Segment::factory()->for($leg)->create([
            'origin' => 'LAX',
            'destination' => 'SFO',
            'cabin_class' => 'Economy',
            'airline' => 'UA',
            'flight_number' => 'UA100',
            'order' => 0,
        ]);

        $newData = [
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
                            'flightNumber' => 'AA200',
                        ],
                    ],
                ],
            ],
        ];

        $job = new UpdateFlightJob($flight->id, $newData);
        $job->handle(new FlightService);

        $updatedFlight = Flight::with('legs.segments')->find($flight->id);
        $segment = $updatedFlight->legs->first()->segments->first();

        $this->assertEquals('JFK', $segment->destination);
        $this->assertEquals('Business', $segment->cabin_class);
        $this->assertEquals('AA', $segment->airline);
        $this->assertEquals('AA200', $segment->flight_number);
    }

    public function test_job_handles_multiple_legs(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create(['order' => 0]);
        Segment::factory()->for($leg)->create(['order' => 0]);

        $newData = [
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

        $job = new UpdateFlightJob($flight->id, $newData);
        $job->handle(new FlightService);

        $updatedFlight = Flight::with('legs.segments')->find($flight->id);
        $this->assertCount(2, $updatedFlight->legs);
    }

    public function test_job_handles_multiple_segments_per_leg(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create(['order' => 0]);
        Segment::factory()->for($leg)->create(['order' => 0]);

        $newData = [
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

        $job = new UpdateFlightJob($flight->id, $newData);
        $job->handle(new FlightService);

        $updatedFlight = Flight::with('legs.segments')->find($flight->id);
        $this->assertCount(2, $updatedFlight->legs->first()->segments);
    }

    public function test_job_removes_old_legs_when_updating(): void
    {
        $flight = Flight::factory()->create();
        $leg1 = Leg::factory()->for($flight)->create(['order' => 0]);
        $leg2 = Leg::factory()->for($flight)->create(['order' => 1]);
        Segment::factory()->for($leg1)->create(['order' => 0]);
        Segment::factory()->for($leg2)->create(['order' => 0]);

        $newData = $this->getValidUpdateData();

        $job = new UpdateFlightJob($flight->id, $newData);
        $job->handle(new FlightService);

        $updatedFlight = Flight::with('legs.segments')->find($flight->id);
        $this->assertCount(1, $updatedFlight->legs);
    }

    public function test_job_is_queueable(): void
    {
        $job = new UpdateFlightJob('test-id', $this->getValidUpdateData());

        $this->assertContains('Illuminate\Bus\Queueable', class_uses($job));
    }

    public function test_job_implements_should_queue(): void
    {
        $job = new UpdateFlightJob('test-id', $this->getValidUpdateData());

        $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, $job);
    }

    public function test_job_stores_flight_id_and_data_correctly(): void
    {
        $flightId = 'test-flight-id';
        $data = $this->getValidUpdateData();

        $job = new UpdateFlightJob($flightId, $data);

        $this->assertEquals($flightId, $job->flightId);
        $this->assertEquals($data, $job->data);
    }
}
