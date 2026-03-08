<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class FlightNotFoundException extends Exception
{
    public function __construct(string $flightId)
    {
        parent::__construct("Flight with ID {$flightId} not found");
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 404);
    }
}
