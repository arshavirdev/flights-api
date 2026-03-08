<?php

namespace Database\Factories;

use App\Models\Leg;
use App\Models\Segment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Segment>
 */
class SegmentFactory extends Factory
{
    protected $model = Segment::class;

    public function definition(): array
    {
        return [
            'leg_id' => Leg::factory(),
            'origin' => strtoupper($this->faker->lexify('???')),
            'destination' => strtoupper($this->faker->lexify('???')),
            'departure' => $this->faker->dateTimeBetween('+1 week', '+2 weeks')->format('Y-m-d\TH:i:s'),
            'arrival' => $this->faker->dateTimeBetween('+2 weeks', '+3 weeks')->format('Y-m-d\TH:i:s'),
            'cabin_class' => $this->faker->randomElement(['Economy', 'Business', 'First']),
            'airline' => strtoupper($this->faker->lexify('??')),
            'flight_number' => strtoupper($this->faker->bothify('??###')),
            'order' => 0,
        ];
    }
}
