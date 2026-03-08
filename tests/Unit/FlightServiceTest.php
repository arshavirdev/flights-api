<?php

namespace Tests\Unit;

use App\Exceptions\FlightNotFoundException;
use App\Models\Flight;
use App\Models\Leg;
use App\Models\Segment;
use App\Services\FlightService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlightServiceTest extends TestCase
{
    use RefreshDatabase;

    private FlightService $flightService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->flightService = new FlightService;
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

    // Create Flight Tests

    public function test_create_flight_returns_flight_instance(): void
    {
        $flight = $this->flightService->createFlight($this->getValidFlightData());

        $this->assertInstanceOf(Flight::class, $flight);
        $this->assertNotNull($flight->id);
    }

    public function test_create_flight_creates_legs(): void
    {
        $data = $this->getValidFlightData();
        $flight = $this->flightService->createFlight($data);

        $this->assertCount(1, $flight->legs);
    }

    public function test_create_flight_creates_segments(): void
    {
        $data = $this->getValidFlightData();
        $flight = $this->flightService->createFlight($data);

        $this->assertCount(1, $flight->legs->first()->segments);
    }

    public function test_create_flight_with_multiple_legs(): void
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

        $flight = $this->flightService->createFlight($data);

        $this->assertCount(2, $flight->legs);
    }

    public function test_create_flight_with_multiple_segments(): void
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

        $flight = $this->flightService->createFlight($data);

        $this->assertCount(2, $flight->legs->first()->segments);
    }

    public function test_create_flight_preserves_leg_order(): void
    {
        $data = [
            'legs' => [
                [
                    'segments' => [
                        ['origin' => 'LAX', 'destination' => 'JFK', 'departure' => '2026-04-01T10:00:00', 'arrival' => '2026-04-01T18:00:00', 'cabinClass' => 'Economy', 'airline' => 'AA', 'flightNumber' => 'AA100'],
                    ],
                ],
                [
                    'segments' => [
                        ['origin' => 'JFK', 'destination' => 'LHR', 'departure' => '2026-04-02T20:00:00', 'arrival' => '2026-04-03T08:00:00', 'cabinClass' => 'Business', 'airline' => 'BA', 'flightNumber' => 'BA200'],
                    ],
                ],
            ],
        ];

        $flight = $this->flightService->createFlight($data);

        $this->assertEquals(0, $flight->legs->get(0)->order);
        $this->assertEquals(1, $flight->legs->get(1)->order);
    }

    public function test_create_flight_preserves_segment_order(): void
    {
        $data = [
            'legs' => [
                [
                    'segments' => [
                        ['origin' => 'LAX', 'destination' => 'DFW', 'departure' => '2026-04-01T10:00:00', 'arrival' => '2026-04-01T15:00:00', 'cabinClass' => 'Economy', 'airline' => 'AA', 'flightNumber' => 'AA100'],
                        ['origin' => 'DFW', 'destination' => 'JFK', 'departure' => '2026-04-01T16:00:00', 'arrival' => '2026-04-01T21:00:00', 'cabinClass' => 'Economy', 'airline' => 'AA', 'flightNumber' => 'AA200'],
                    ],
                ],
            ],
        ];

        $flight = $this->flightService->createFlight($data);
        $segments = $flight->legs->first()->segments;

        $this->assertEquals(0, $segments->get(0)->order);
        $this->assertEquals(1, $segments->get(1)->order);
    }

    // Update Flight Tests

    public function test_update_flight_updates_existing_flight(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create(['order' => 0]);
        Segment::factory()->for($leg)->create(['origin' => 'LAX', 'order' => 0]);

        $newData = [
            'legs' => [
                [
                    'segments' => [
                        [
                            'origin' => 'LAX',
                            'destination' => 'SFO',
                            'departure' => '2026-04-01T10:00:00',
                            'arrival' => '2026-04-01T12:00:00',
                            'cabinClass' => 'Business',
                            'airline' => 'UA',
                            'flightNumber' => 'UA300',
                        ],
                    ],
                ],
            ],
        ];

        $updatedFlight = $this->flightService->updateFlight($flight->id, $newData);

        $this->assertEquals($flight->id, $updatedFlight->id);
        $this->assertEquals('SFO', $updatedFlight->legs->first()->segments->first()->destination);
    }

    public function test_update_flight_throws_exception_for_non_existent_flight(): void
    {
        $this->expectException(FlightNotFoundException::class);

        $this->flightService->updateFlight('00000000-0000-0000-0000-000000000000', $this->getValidFlightData());
    }

    public function test_update_flight_removes_old_legs(): void
    {
        $flight = Flight::factory()->create();
        $leg1 = Leg::factory()->for($flight)->create(['order' => 0]);
        $leg2 = Leg::factory()->for($flight)->create(['order' => 1]);

        Segment::factory()->for($leg1)->create(['origin' => 'LAX', 'order' => 0]);
        Segment::factory()->for($leg2)->create(['origin' => 'JFK', 'order' => 0]);

        $newData = $this->getValidFlightData();
        $updatedFlight = $this->flightService->updateFlight($flight->id, $newData);

        $this->assertCount(1, $updatedFlight->legs);
    }

    public function test_update_flight_adds_new_legs(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create(['order' => 0]);
        Segment::factory()->for($leg)->create(['origin' => 'LAX', 'order' => 0]);

        $newData = [
            'legs' => [
                [
                    'segments' => [
                        ['origin' => 'LAX', 'destination' => 'JFK', 'departure' => '2026-04-01T10:00:00', 'arrival' => '2026-04-01T18:00:00', 'cabinClass' => 'Economy', 'airline' => 'AA', 'flightNumber' => 'AA100'],
                    ],
                ],
                [
                    'segments' => [
                        ['origin' => 'JFK', 'destination' => 'LHR', 'departure' => '2026-04-02T20:00:00', 'arrival' => '2026-04-03T08:00:00', 'cabinClass' => 'Business', 'airline' => 'BA', 'flightNumber' => 'BA200'],
                    ],
                ],
            ],
        ];

        $updatedFlight = $this->flightService->updateFlight($flight->id, $newData);

        $this->assertCount(2, $updatedFlight->legs);
    }

    // Get Flight Tests

    public function test_get_flight_returns_flight_with_relations(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();
        Segment::factory()->for($leg)->create();

        $result = $this->flightService->getFlight($flight->id);

        $this->assertInstanceOf(Flight::class, $result);
        $this->assertTrue($result->relationLoaded('legs'));
        $this->assertTrue($result->legs->first()->relationLoaded('segments'));
    }

    public function test_get_flight_throws_exception_for_non_existent_flight(): void
    {
        $this->expectException(FlightNotFoundException::class);

        $this->flightService->getFlight('00000000-0000-0000-0000-000000000000');
    }
}
