<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateFlightRequest;
use App\Http\Requests\UpdateFlightRequest;
use App\Http\Resources\FlightResource;
use App\Jobs\UpdateFlightJob;
use App\Services\FlightService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Throwable;

class FlightController extends Controller
{
    public function __construct(
        private readonly FlightService $flightService
    ) {}

    /**
     * @throws Throwable
     */
    public function store(CreateFlightRequest $request): JsonResponse
    {
        $data = $request->validated();

        $flight = $this->flightService->createFlight($data);

        return response()->json([
            'flightId' => $flight->id,
        ], 201);
    }

    public function update(UpdateFlightRequest $request, string $flightId): Response
    {
        UpdateFlightJob::dispatch($flightId, $request->validated());

        return response()->noContent();
    }

    public function show(string $flightId): FlightResource
    {
        $flight = $this->flightService->getFlight($flightId);

        return new FlightResource($flight);
    }
}
