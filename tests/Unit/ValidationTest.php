<?php

namespace Tests\Unit;

use App\Http\Requests\CreateFlightRequest;
use App\Http\Requests\UpdateFlightRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ValidationTest extends TestCase
{
    // CreateFlightRequest Validation Tests

    public function test_create_flight_validation_passes_with_valid_data(): void
    {
        $request = new CreateFlightRequest;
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
            ],
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->fails());
    }

    public function test_create_flight_validation_fails_without_legs(): void
    {
        $request = new CreateFlightRequest;
        $data = [];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs', $validator->errors()->toArray());
    }

    public function test_create_flight_validation_fails_with_empty_legs_array(): void
    {
        $request = new CreateFlightRequest;
        $data = ['legs' => []];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs', $validator->errors()->toArray());
    }

    public function test_create_flight_validation_fails_without_segments(): void
    {
        $request = new CreateFlightRequest;
        $data = [
            'legs' => [
                [],
            ],
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs.0.segments', $validator->errors()->toArray());
    }

    public function test_create_flight_validation_fails_with_invalid_airport_code_length(): void
    {
        $request = new CreateFlightRequest;
        $data = [
            'legs' => [
                [
                    'segments' => [
                        [
                            'origin' => 'LAXX',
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

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs.0.segments.0.origin', $validator->errors()->toArray());
    }

    public function test_create_flight_validation_fails_with_invalid_date_format(): void
    {
        $request = new CreateFlightRequest;
        $data = [
            'legs' => [
                [
                    'segments' => [
                        [
                            'origin' => 'LAX',
                            'destination' => 'JFK',
                            'departure' => '2026-04-01 10:00:00',
                            'arrival' => '2026-04-01T18:00:00',
                            'cabinClass' => 'Economy',
                            'airline' => 'AA',
                            'flightNumber' => 'AA100',
                        ],
                    ],
                ],
            ],
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs.0.segments.0.departure', $validator->errors()->toArray());
    }

    public function test_create_flight_validation_fails_when_arrival_before_departure(): void
    {
        $request = new CreateFlightRequest;
        $data = [
            'legs' => [
                [
                    'segments' => [
                        [
                            'origin' => 'LAX',
                            'destination' => 'JFK',
                            'departure' => '2026-04-01T18:00:00',
                            'arrival' => '2026-04-01T10:00:00',
                            'cabinClass' => 'Economy',
                            'airline' => 'AA',
                            'flightNumber' => 'AA100',
                        ],
                    ],
                ],
            ],
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs.0.segments.0.arrival', $validator->errors()->toArray());
    }

    public function test_create_flight_validation_fails_with_missing_required_segment_fields(): void
    {
        $request = new CreateFlightRequest;
        $data = [
            'legs' => [
                [
                    'segments' => [
                        [
                            'origin' => 'LAX',
                            // missing destination, departure, arrival, etc.
                        ],
                    ],
                ],
            ],
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs.0.segments.0.destination', $validator->errors()->toArray());
        $this->assertArrayHasKey('legs.0.segments.0.departure', $validator->errors()->toArray());
        $this->assertArrayHasKey('legs.0.segments.0.arrival', $validator->errors()->toArray());
    }

    // UpdateFlightRequest Validation Tests

    public function test_update_flight_validation_passes_with_valid_data(): void
    {
        $request = new UpdateFlightRequest;
        $data = [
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

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->fails());
    }

    public function test_update_flight_validation_fails_without_legs(): void
    {
        $request = new UpdateFlightRequest;
        $data = [];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs', $validator->errors()->toArray());
    }

    public function test_validation_accepts_multiple_legs(): void
    {
        $request = new CreateFlightRequest;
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

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->fails());
    }

    public function test_validation_accepts_multiple_segments_per_leg(): void
    {
        $request = new CreateFlightRequest;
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

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->fails());
    }

    // New Stricter Validation Tests

    public function test_validation_fails_with_lowercase_airport_code(): void
    {
        $request = new CreateFlightRequest;
        $data = [
            'legs' => [
                [
                    'segments' => [
                        [
                            'origin' => 'lax',  // lowercase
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

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs.0.segments.0.origin', $validator->errors()->toArray());
    }

    public function test_validation_fails_with_numeric_airport_code(): void
    {
        $request = new CreateFlightRequest;
        $data = [
            'legs' => [
                [
                    'segments' => [
                        [
                            'origin' => '123',  // numbers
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

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs.0.segments.0.origin', $validator->errors()->toArray());
    }

    public function test_validation_fails_with_lowercase_airline_code(): void
    {
        $request = new CreateFlightRequest;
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
                            'airline' => 'aa',  // lowercase
                            'flightNumber' => 'AA100',
                        ],
                    ],
                ],
            ],
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs.0.segments.0.airline', $validator->errors()->toArray());
    }

    public function test_validation_fails_with_special_characters_in_airline(): void
    {
        $request = new CreateFlightRequest;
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
                            'airline' => 'A-A',  // special character
                            'flightNumber' => 'AA100',
                        ],
                    ],
                ],
            ],
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs.0.segments.0.airline', $validator->errors()->toArray());
    }

    public function test_validation_fails_with_too_many_legs(): void
    {
        $request = new CreateFlightRequest;
        $legs = [];
        for ($i = 0; $i < 11; $i++) {  // 11 legs, max is 10
            $legs[] = [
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
            ];
        }

        $validator = Validator::make(['legs' => $legs], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs', $validator->errors()->toArray());
    }

    public function test_validation_fails_with_too_many_segments(): void
    {
        $request = new CreateFlightRequest;
        $segments = [];
        for ($i = 0; $i < 11; $i++) {  // 11 segments, max is 10
            $segments[] = [
                'origin' => 'LAX',
                'destination' => 'JFK',
                'departure' => '2026-04-01T10:00:00',
                'arrival' => '2026-04-01T18:00:00',
                'cabinClass' => 'Economy',
                'airline' => 'AA',
                'flightNumber' => 'AA100',
            ];
        }

        $validator = Validator::make([
            'legs' => [
                ['segments' => $segments],
            ],
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('legs.0.segments', $validator->errors()->toArray());
    }

    public function test_validation_passes_with_alphanumeric_flight_number(): void
    {
        $request = new CreateFlightRequest;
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
                            'flightNumber' => 'AA100B',  // alphanumeric
                        ],
                    ],
                ],
            ],
        ];

        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->fails());
    }
}
