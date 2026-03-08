<?php

namespace Database\Factories;

use App\Models\Flight;
use App\Models\Leg;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Leg>
 */
class LegFactory extends Factory
{
    protected $model = Leg::class;

    public function definition(): array
    {
        return [
            'flight_id' => Flight::factory(),
            'order' => 0,
        ];
    }
}
