<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FlightResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'flight_code' => $this->flight_code,
            'flight_number' => $this->flight_number,
            'airline' => $this->airline,
            'origin' => $this->origin,
            'destination' => $this->destination,
            'departure_time' => $this->departure_time?->toIso8601String(),
            'arrival_time' => $this->arrival_time?->toIso8601String(),
            'price' => (float) $this->price,
            'cabin_class' => $this->cabin_class,
            'total_seats' => $this->total_seats,
            'available_seats' => $this->available_seats,
            'seats_available' => $this->seats_available,
            'status' => $this->status,
            'is_featured' => $this->is_featured,
        ];
    }
}
