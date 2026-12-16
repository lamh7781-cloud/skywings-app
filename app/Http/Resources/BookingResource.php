<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_code' => $this->booking_code,
            'user_id' => $this->user_id,
            'flight_id' => $this->flight_id,
            'passenger_name' => $this->passenger_name,
            'passenger_email' => $this->passenger_email,
            'passenger_phone' => $this->passenger_phone,
            'passenger_id_card' => $this->passenger_id_card,
            'seat_class' => $this->seat_class,
            'quantity' => $this->quantity,
            'total_price' => (float) $this->total_price,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'booking_status' => $this->booking_status,
            'flight' => FlightResource::make($this->whenLoaded('flight')),
            'user' => $this->whenLoaded('user', fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
