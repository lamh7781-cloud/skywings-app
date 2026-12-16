<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Flight extends Model
{
    public const CABIN_CLASSES = [
        'economy',
        'premium_economy',
        'business',
        'first',
    ];

    protected $fillable = [
        'flight_code',
        'airline',
        'flight_number',
        'origin',
        'destination',
        'departure_time',
        'arrival_time',
        'price',
        'cabin_class',
        'total_seats',
        'available_seats',
        'seats_available',
        'status',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'departure_time' => 'datetime',
            'arrival_time' => 'datetime',
            'price' => 'decimal:2',
            'seats_available' => 'integer',
            'total_seats' => 'integer',
            'available_seats' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getFlightCodeAttribute(?string $value): ?string
    {
        return $value ?? $this->attributes['flight_number'] ?? null;
    }

    public function setFlightCodeAttribute(string $value): void
    {
        $this->attributes['flight_code'] = $value;
        $this->attributes['flight_number'] = $value;
    }

    public function setFlightNumberAttribute(string $value): void
    {
        $this->attributes['flight_number'] = $value;
        $this->attributes['flight_code'] = $value;
    }

    public function getAvailableSeatsAttribute(?int $value): ?int
    {
        return $value ?? (isset($this->attributes['seats_available'])
            ? (int) $this->attributes['seats_available']
            : null);
    }

    public function setAvailableSeatsAttribute(int $value): void
    {
        $this->synchronizeSeatCounts($value);
    }

    public function setSeatsAvailableAttribute(int $value): void
    {
        $this->synchronizeSeatCounts($value);
    }

    public function setTotalSeatsAttribute(int $value): void
    {
        $availableSeats = (int) ($this->attributes['available_seats']
            ?? $this->attributes['seats_available']
            ?? 0);

        $this->attributes['total_seats'] = max($value, $availableSeats);
    }

    private function synchronizeSeatCounts(int $availableSeats): void
    {
        $this->attributes['available_seats'] = $availableSeats;
        $this->attributes['seats_available'] = $availableSeats;
        $this->attributes['total_seats'] = max(
            (int) ($this->attributes['total_seats'] ?? 100),
            $availableSeats,
        );
    }
}
