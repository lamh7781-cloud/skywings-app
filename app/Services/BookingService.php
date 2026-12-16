<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

class BookingService
{
    /**
     * @param array{
     *     flight_id: int,
     *     passenger_name: string,
     *     passenger_email: string,
     *     passenger_phone: string,
     *     passenger_id_card?: ?string,
     *     seat_class: string,
     *     quantity: int,
     *     payment_method: string
     * } $data
     */
    public function create(User $user, array $data): Booking
    {
        return DB::transaction(function () use ($user, $data): Booking {
            $flight = Flight::query()->lockForUpdate()->findOrFail($data['flight_id']);

            if (! in_array($flight->status, ['scheduled', 'delayed'], true)) {
                throw ValidationException::withMessages([
                    'flight_id' => ['This flight is not available for booking.'],
                ]);
            }

            if (! $flight->departure_time->isFuture()) {
                throw ValidationException::withMessages([
                    'flight_id' => ['This flight has already departed.'],
                ]);
            }

            if (
                ! in_array($data['seat_class'], ['economy', 'business'], true)
                || $flight->cabin_class !== $data['seat_class']
            ) {
                throw ValidationException::withMessages([
                    'seat_class' => ['The selected cabin class is not available on this flight.'],
                ]);
            }

            if ($flight->available_seats < $data['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => ['There are not enough seats available for this flight.'],
                ]);
            }

            $flight->available_seats -= $data['quantity'];
            $flight->save();

            $booking = Booking::create([
                'booking_code' => $this->generateBookingCode(),
                'user_id' => $user->id,
                'flight_id' => $flight->id,
                'passenger_name' => $data['passenger_name'],
                'passenger_email' => $data['passenger_email'],
                'passenger_phone' => $data['passenger_phone'],
                'passenger_id_card' => $data['passenger_id_card'] ?? null,
                'seat_class' => $data['seat_class'],
                'quantity' => $data['quantity'],
                'total_price' => $this->totalPrice($flight, $data['quantity']),
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'booking_status' => 'confirmed',
            ]);

            return $booking->load('flight');
        }, 3);
    }

    public function cancel(int $bookingId): Booking
    {
        return DB::transaction(function () use ($bookingId): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);

            if ($booking->booking_status === 'cancelled') {
                return $booking->load('flight');
            }

            $flight = Flight::query()->lockForUpdate()->findOrFail($booking->flight_id);
            $this->releaseSeats($flight, $booking);

            $booking->booking_status = 'cancelled';

            if ($booking->payment_status === 'pending') {
                $booking->payment_status = 'cancelled';
            }

            $booking->save();

            return $booking->load('flight');
        }, 3);
    }

    /**
     * @param  array{booking_status?: string, payment_status?: string}  $data
     */
    public function updateStatus(int $bookingId, array $data): Booking
    {
        return DB::transaction(function () use ($bookingId, $data): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);
            $requestedStatus = $data['booking_status'] ?? $booking->booking_status;

            if ($requestedStatus !== $booking->booking_status) {
                $flight = Flight::query()->lockForUpdate()->findOrFail($booking->flight_id);

                if ($requestedStatus === 'cancelled') {
                    $this->releaseSeats($flight, $booking);

                    if ($booking->payment_status === 'pending') {
                        $booking->payment_status = 'cancelled';
                    }
                } else {
                    if (! in_array($flight->status, ['scheduled', 'delayed'], true)) {
                        throw ValidationException::withMessages([
                            'booking_status' => ['This flight is not available for confirmation.'],
                        ]);
                    }

                    if ($flight->available_seats < $booking->quantity) {
                        throw ValidationException::withMessages([
                            'booking_status' => ['There are not enough seats to confirm this booking.'],
                        ]);
                    }

                    $flight->available_seats -= $booking->quantity;
                    $flight->save();
                }

                $booking->booking_status = $requestedStatus;
            }

            if (isset($data['payment_status'])) {
                $booking->payment_status = $data['payment_status'];
            }

            $booking->save();

            return $booking->load(['flight', 'user']);
        }, 3);
    }

    private function generateBookingCode(): string
    {
        do {
            $bookingCode = 'SW-'.Str::upper(Str::random(6));
        } while (Booking::query()->where('booking_code', $bookingCode)->exists());

        return $bookingCode;
    }

    private function releaseSeats(Flight $flight, Booking $booking): void
    {
        $availableSeats = $flight->available_seats + $booking->quantity;

        if ($availableSeats > $flight->total_seats) {
            throw new LogicException('Cancelling this booking would exceed the flight seat capacity.');
        }

        $flight->available_seats = $availableSeats;
        $flight->save();
    }

    private function totalPrice(Flight $flight, int $quantity): string
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $flight->price, 2), 2, '0');
        $priceInCents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        $totalCents = $priceInCents * $quantity;

        return intdiv($totalCents, 100).'.'.str_pad((string) ($totalCents % 100), 2, '0', STR_PAD_LEFT);
    }
}
