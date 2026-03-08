<?php

namespace Tests\Unit;

use App\Models\Flight;
use App\Models\Leg;
use App\Models\Segment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelTest extends TestCase
{
    use RefreshDatabase;

    // Flight Model Tests

    public function test_flight_uses_uuid(): void
    {
        $flight = Flight::factory()->create();

        $this->assertIsString($flight->id);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            $flight->id
        );
    }

    public function test_flight_has_legs_relationship(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $flight->legs);
        $this->assertTrue($flight->legs->contains($leg));
    }

    public function test_flight_legs_are_ordered(): void
    {
        $flight = Flight::factory()->create();
        $leg2 = Leg::factory()->for($flight)->create(['order' => 2]);
        $leg1 = Leg::factory()->for($flight)->create(['order' => 1]);
        $leg0 = Leg::factory()->for($flight)->create(['order' => 0]);

        $flight->load('legs');

        $this->assertEquals(0, $flight->legs->get(0)->order);
        $this->assertEquals(1, $flight->legs->get(1)->order);
        $this->assertEquals(2, $flight->legs->get(2)->order);
    }

    // Leg Model Tests

    public function test_leg_uses_uuid(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();

        $this->assertIsString($leg->id);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            $leg->id
        );
    }

    public function test_leg_belongs_to_flight(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();

        $this->assertInstanceOf(Flight::class, $leg->flight);
        $this->assertEquals($flight->id, $leg->flight->id);
    }

    public function test_leg_has_segments_relationship(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();
        $segment = Segment::factory()->for($leg)->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $leg->segments);
        $this->assertTrue($leg->segments->contains($segment));
    }

    public function test_leg_segments_are_ordered(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();
        $segment2 = Segment::factory()->for($leg)->create(['order' => 2]);
        $segment1 = Segment::factory()->for($leg)->create(['order' => 1]);
        $segment0 = Segment::factory()->for($leg)->create(['order' => 0]);

        $leg->load('segments');

        $this->assertEquals(0, $leg->segments->get(0)->order);
        $this->assertEquals(1, $leg->segments->get(1)->order);
        $this->assertEquals(2, $leg->segments->get(2)->order);
    }

    public function test_leg_fillable_attributes(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::create([
            'flight_id' => $flight->id,
            'order' => 0,
        ]);

        $this->assertEquals($flight->id, $leg->flight_id);
        $this->assertEquals(0, $leg->order);
    }

    // Segment Model Tests

    public function test_segment_uses_uuid(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();
        $segment = Segment::factory()->for($leg)->create();

        $this->assertIsString($segment->id);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            $segment->id
        );
    }

    public function test_segment_belongs_to_leg(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();
        $segment = Segment::factory()->for($leg)->create();

        $this->assertInstanceOf(Leg::class, $segment->leg);
        $this->assertEquals($leg->id, $segment->leg->id);
    }

    public function test_segment_casts_dates_correctly(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();
        $segment = Segment::factory()->for($leg)->create([
            'departure' => '2026-04-01T10:00:00',
            'arrival' => '2026-04-01T18:00:00',
        ]);

        $this->assertInstanceOf(\Carbon\Carbon::class, $segment->departure);
        $this->assertInstanceOf(\Carbon\Carbon::class, $segment->arrival);
    }

    public function test_segment_fillable_attributes(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();
        $segment = Segment::create([
            'leg_id' => $leg->id,
            'origin' => 'LAX',
            'destination' => 'JFK',
            'departure' => '2026-04-01T10:00:00',
            'arrival' => '2026-04-01T18:00:00',
            'cabin_class' => 'Economy',
            'airline' => 'AA',
            'flight_number' => 'AA100',
            'order' => 0,
        ]);

        $this->assertEquals($leg->id, $segment->leg_id);
        $this->assertEquals('LAX', $segment->origin);
        $this->assertEquals('JFK', $segment->destination);
        $this->assertEquals('Economy', $segment->cabin_class);
        $this->assertEquals('AA', $segment->airline);
        $this->assertEquals('AA100', $segment->flight_number);
        $this->assertEquals(0, $segment->order);
    }

    // Cascade Tests

    public function test_deleting_flight_cascades_to_legs(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();
        $legId = $leg->id;

        $flight->delete();

        $this->assertDatabaseMissing('legs', ['id' => $legId]);
    }

    public function test_deleting_leg_cascades_to_segments(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();
        $segment = Segment::factory()->for($leg)->create();
        $segmentId = $segment->id;

        $leg->delete();

        $this->assertDatabaseMissing('segments', ['id' => $segmentId]);
    }

    public function test_deleting_flight_cascades_to_all_segments(): void
    {
        $flight = Flight::factory()->create();
        $leg = Leg::factory()->for($flight)->create();
        $segment = Segment::factory()->for($leg)->create();
        $segmentId = $segment->id;

        $flight->delete();

        $this->assertDatabaseMissing('segments', ['id' => $segmentId]);
    }
}
