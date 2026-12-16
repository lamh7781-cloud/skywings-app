<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_create_or_list_bookings(): void
    {
        $this->postJson('/api/bookings')->assertUnauthorized();
        $this->getJson('/api/my-bookings')->assertUnauthorized();
    }

    public function test_booking_creates_record_and_decrements_both_seat_columns(): void
    {
        $user = User::factory()->create();
        $flight = $this->createFlight();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/bookings', $this->bookingData($flight, ['quantity' => 2]))
            ->assertCreated()
            ->assertJsonPath('data.seat_class', 'economy')
            ->assertJsonPath('data.quantity', 2)
            ->assertJsonPath('data.total_price', 2500000)
            ->assertJsonPath('data.passenger_id_card', '012345678901');

        $booking = Booking::query()->findOrFail($response->json('data.id'));

        $this->assertSame('2500000.00', $booking->total_price);
        $this->assertStringStartsWith('SW-', $booking->booking_code);
        $this->assertSame(9, strlen($booking->booking_code));
        $this->assertDatabaseMissing('bookings', [
            'id' => $booking->id,
            'passenger_id_card' => '012345678901',
        ]);
        $this->assertDatabaseHas('flights', [
            'id' => $flight->id,
            'available_seats' => 2,
            'seats_available' => 2,
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'user_id' => $user->id,
            'payment_status' => 'pending',
            'booking_status' => 'confirmed',
        ]);

        $this->getJson('/api/my-bookings')
            ->assertOk()
            ->assertJsonPath('data.0.id', $booking->id)
            ->assertJsonPath('data.0.flight.id', $flight->id);
    }

    public function test_booking_with_insufficient_seats_returns_validation_error_without_writing(): void
    {
        $user = User::factory()->create();
        $flight = $this->createFlight(1);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/bookings', $this->bookingData($flight, ['quantity' => 2]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseHas('flights', [
            'id' => $flight->id,
            'available_seats' => 1,
            'seats_available' => 1,
        ]);
    }

    public function test_booking_rejects_a_cabin_class_that_does_not_match_the_flight(): void
    {
        $user = User::factory()->create();
        $flight = $this->createFlight();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/bookings', $this->bookingData($flight, ['seat_class' => 'business']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['seat_class']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_booking_price_uses_the_selected_flight_cabin_record(): void
    {
        $user = User::factory()->create();
        $flight = Flight::create([
            'flight_number' => 'VN901',
            'origin' => 'SGN',
            'destination' => 'HAN',
            'departure_time' => now()->addDay(),
            'price' => 2300000,
            'cabin_class' => 'business',
            'total_seats' => 10,
            'available_seats' => 10,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/bookings', $this->bookingData($flight, [
                'seat_class' => 'business',
                'quantity' => 2,
            ]))
            ->assertCreated()
            ->assertJsonPath('data.total_price', 4600000)
            ->assertJsonPath('data.seat_class', 'business');
    }

    public function test_cancelled_flights_cannot_be_booked(): void
    {
        $user = User::factory()->create();
        $flight = $this->createFlight();
        $flight->update(['status' => 'cancelled']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/bookings', $this->bookingData($flight))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['flight_id']);

        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseHas('flights', [
            'id' => $flight->id,
            'available_seats' => 4,
        ]);
    }

    public function test_only_the_owner_can_cancel_and_repeated_cancellation_releases_seats_once(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $flight = $this->createFlight();
        $createResponse = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/bookings', $this->bookingData($flight, ['quantity' => 2]))
            ->assertCreated();
        $bookingId = $createResponse->json('data.id');

        $this->actingAs($otherUser, 'sanctum')
            ->putJson('/api/bookings/'.$bookingId.'/cancel')
            ->assertNotFound();

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/bookings/'.$bookingId.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.booking_status', 'cancelled')
            ->assertJsonPath('data.payment_status', 'cancelled');

        $this->putJson('/api/bookings/'.$bookingId.'/cancel')->assertOk();

        $this->assertDatabaseHas('flights', [
            'id' => $flight->id,
            'available_seats' => 4,
            'seats_available' => 4,
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'booking_status' => 'cancelled',
        ]);
    }

    public function test_my_bookings_only_returns_the_authenticated_users_records(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $flight = $this->createFlight();
        $booking = Booking::create([
            'booking_code' => 'SW-OWN123',
            'user_id' => $owner->id,
            'flight_id' => $flight->id,
            'passenger_name' => 'Owned Booking',
            'passenger_email' => $owner->email,
            'passenger_phone' => '0912345678',
            'seat_class' => 'economy',
            'quantity' => 1,
            'total_price' => 1250000,
            'payment_method' => 'card',
        ]);

        $this->actingAs($otherUser, 'sanctum')
            ->getJson('/api/my-bookings')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id]);
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingData(Flight $flight, array $overrides = []): array
    {
        return array_merge([
            'flight_id' => $flight->id,
            'passenger_name' => 'SkyWings Passenger',
            'passenger_email' => 'passenger@example.com',
            'passenger_phone' => '0912345678',
            'passenger_id_card' => '012345678901',
            'seat_class' => 'economy',
            'quantity' => 1,
            'payment_method' => 'card',
        ], $overrides);
    }

    private function createFlight(int $availableSeats = 4): Flight
    {
        return Flight::create([
            'flight_number' => 'VN900',
            'origin' => 'SGN',
            'destination' => 'HAN',
            'departure_time' => now()->addDay(),
            'price' => 1250000,
            'cabin_class' => 'economy',
            'total_seats' => 4,
            'seats_available' => $availableSeats,
        ]);
    }
}
