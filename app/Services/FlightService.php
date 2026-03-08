<?php

namespace App\Services;

use App\Exceptions\FlightNotFoundException;
use App\Models\Flight;
use App\Models\Leg;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class FlightService
{
    /**
     * @throws Throwable
     */
    public function createFlight(array $data): Flight
    {
        Log::info('Creating new flight', [
            'legs_count' => count($data['legs']),
        ]);

        try {
            $flight = DB::transaction(function () use ($data) {
                $flight = Flight::create();

                foreach ($data['legs'] as $legIndex => $legData) {
                    $leg = $flight->legs()->create([
                        'order' => $legIndex,
                    ]);

                    foreach ($legData['segments'] as $segmentIndex => $segmentData) {
                        $leg->segments()->create([
                            'origin' => $segmentData['origin'],
                            'destination' => $segmentData['destination'],
                            'departure' => $segmentData['departure'],
                            'arrival' => $segmentData['arrival'],
                            'cabin_class' => $segmentData['cabinClass'],
                            'airline' => $segmentData['airline'],
                            'flight_number' => $segmentData['flightNumber'],
                            'order' => $segmentIndex,
                        ]);
                    }
                }

                return $flight->load(['legs.segments']);
            });

            Log::info('Flight created successfully', ['flight_id' => $flight->id]);

            return $flight;
        } catch (Throwable $e) {
            Log::error('Failed to create flight', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * @throws FlightNotFoundException
     * @throws Throwable
     */
    public function updateFlight(string $flightId, array $data): Flight
    {
        Log::info('Updating flight', [
            'flight_id' => $flightId,
            'legs_count' => count($data['legs']),
        ]);

        try {
            return DB::transaction(function () use ($flightId, $data) {
                $flight = Flight::lockForUpdate()->find($flightId);

                if (! $flight) {
                    Log::warning('Flight not found for update', ['flight_id' => $flightId]);
                    throw new FlightNotFoundException($flightId);
                }

                // Eager load relationships after acquiring lock
                $flight->load(['legs.segments']);

                $updatedLegIds = [];

                foreach ($data['legs'] as $legIndex => $legData) {
                    $leg = $this->updateOrCreateLeg($flight, $legData, $legIndex);
                    $updatedLegIds[] = $leg->id;
                }

                // Delete legs that are not in the request
                $flight->legs()->whereNotIn('id', $updatedLegIds)->delete();

                Log::info('Flight updated successfully', ['flight_id' => $flightId]);

                return $flight->fresh(['legs.segments']);
            });
        } catch (FlightNotFoundException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Failed to update flight', [
                'flight_id' => $flightId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    private function updateOrCreateLeg(Flight $flight, array $legData, int $order): Leg
    {
        $firstSegment = $legData['segments'][0];

        $leg = $flight->legs()
            ->whereHas('segments', function ($query) use ($firstSegment) {
                $query->where('origin', $firstSegment['origin'])
                    ->where('order', 0);
            })
            ->first();

        if (! $leg) {
            $leg = $flight->legs()->create(['order' => $order]);
        } else {
            $leg->update(['order' => $order]);
        }

        $leg->segments()->delete();

        foreach ($legData['segments'] as $segmentIndex => $segmentData) {
            $leg->segments()->create([
                'origin' => $segmentData['origin'],
                'destination' => $segmentData['destination'],
                'departure' => $segmentData['departure'],
                'arrival' => $segmentData['arrival'],
                'cabin_class' => $segmentData['cabinClass'],
                'airline' => $segmentData['airline'],
                'flight_number' => $segmentData['flightNumber'],
                'order' => $segmentIndex,
            ]);
        }

        return $leg;
    }

    /**
     * @throws FlightNotFoundException
     */
    public function getFlight(string $flightId): Flight
    {
        Log::info('Retrieving flight', ['flight_id' => $flightId]);

        $flight = Flight::with(['legs.segments'])->find($flightId);

        if (! $flight) {
            Log::warning('Flight not found', ['flight_id' => $flightId]);
            throw new FlightNotFoundException($flightId);
        }

        return $flight;
    }
}
