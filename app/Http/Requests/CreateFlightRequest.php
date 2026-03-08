<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateFlightRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'legs' => ['required', 'array', 'min:1', 'max:10'],
            'legs.*.segments' => ['required', 'array', 'min:1', 'max:10'],
            'legs.*.segments.*.origin' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'legs.*.segments.*.destination' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'legs.*.segments.*.departure' => ['required', 'date', 'date_format:Y-m-d\TH:i:s'],
            'legs.*.segments.*.arrival' => ['required', 'date', 'date_format:Y-m-d\TH:i:s', 'after:legs.*.segments.*.departure'],
            'legs.*.segments.*.cabinClass' => ['required', 'string', 'max:10'],
            'legs.*.segments.*.airline' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/'],
            'legs.*.segments.*.flightNumber' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'legs.*.segments.*.origin.regex' => 'Airport codes must be 3 uppercase letters.',
            'legs.*.segments.*.destination.regex' => 'Airport codes must be 3 uppercase letters.',
            'legs.*.segments.*.airline.regex' => 'Airline code must contain only uppercase letters and numbers.',
            'legs.*.segments.*.flightNumber.regex' => 'Flight number must contain only uppercase letters and numbers.',
            'legs.max' => 'Maximum 10 legs allowed.',
            'legs.*.segments.max' => 'Maximum 10 segments per leg allowed.',
        ];
    }
}
