<?php

namespace App\Jobs;

use App\Services\FlightService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class UpdateFlightJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 10;

    /**
     * The maximum number of seconds the job can run.
     */
    public int $timeout = 120;

    public function __construct(
        public string $flightId,
        public array $data
    ) {}

    public function handle(FlightService $flightService): void
    {
        Log::info('UpdateFlightJob started', [
            'flight_id' => $this->flightId,
            'attempt' => $this->attempts(),
        ]);

        try {
            $flightService->updateFlight($this->flightId, $this->data);

            Log::info('UpdateFlightJob completed successfully', [
                'flight_id' => $this->flightId,
            ]);
        } catch (Throwable $e) {
            Log::error('UpdateFlightJob failed', [
                'flight_id' => $this->flightId,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);

            throw $e;
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('UpdateFlightJob failed permanently', [
            'flight_id' => $this->flightId,
            'error' => $exception?->getMessage(),
            'trace' => $exception?->getTraceAsString(),
        ]);

        // TODO: Send notification to admin or system or store failed job details for manual review
    }
}
