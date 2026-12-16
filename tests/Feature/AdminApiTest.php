<?php

namespace Tests\Feature;

use App\Models\Flight;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_endpoints_require_authentication_and_an_admin_role(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();

        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertForbidden();
    }

    public function test_role_admin_can_view_dashboard_and_manage_booking_statuses_and_users(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $customer = User::factory()->create();
        $flight = $this->createFlight();
        $bookingService = new BookingService;
        $booking = $bookingService->create($customer, [
            'flight_id' => $flight->id,
            'passenger_name' => 'Admin Test Passenger',
            'passenger_email' => 'passenger@example.com',
            'passenger_phone' => '0912345678',
            'seat_class' => 'economy',
            'quantity' => 2,
            'payment_method' => 'bank_transfer',
        ]);
        $bookingService->updateStatus($booking->id, ['payment_status' => 'paid']);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_flights', 1)
            ->assertJsonPath('data.total_bookings', 1)
            ->assertJsonPath('data.total_revenue', 2500000)
            ->assertJsonPath('data.total_users', 2);

        $this->getJson('/api/admin/bookings')
            ->assertOk()
            ->assertJsonPath('data.0.id', $booking->id)
            ->assertJsonPath('data.0.flight.id', $flight->id)
            ->assertJsonPath('data.0.user.email', $customer->email);

        $this->putJson('/api/admin/bookings/'.$booking->id.'/status', [
            'booking_status' => 'cancelled',
        ])
            ->assertOk()
            ->assertJsonPath('data.booking_status', 'cancelled')
            ->assertJsonPath('data.payment_status', 'paid');

        $this->assertDatabaseHas('flights', [
            'id' => $flight->id,
            'available_seats' => 4,
            'seats_available' => 4,
        ]);

        $this->putJson('/api/admin/bookings/'.$booking->id.'/status', [
            'booking_status' => 'confirmed',
        ])
            ->assertOk()
            ->assertJsonPath('data.booking_status', 'confirmed');

        $this->assertDatabaseHas('flights', [
            'id' => $flight->id,
            'available_seats' => 2,
            'seats_available' => 2,
        ]);

        $this->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonPath('data.0.role', 'admin')
            ->assertJsonMissingPath('data.0.password');

        $this->deleteJson('/api/admin/users/'.$customer->id)
            ->assertStatus(409)
            ->assertJsonPath('message', 'Users with booking history cannot be deleted.');

        $removableUser = User::factory()->create();
        $this->deleteJson('/api/admin/users/'.$removableUser->id)->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $removableUser->id]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id]);
    }

    public function test_admin_cannot_delete_its_own_account(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/admin/users/'.$admin->id)
            ->assertStatus(409)
            ->assertJsonPath('message', 'You cannot delete your own account.');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    private function createFlight(): Flight
    {
        return Flight::create([
            'flight_number' => 'VN800',
            'origin' => 'SGN',
            'destination' => 'HAN',
            'departure_time' => now()->addDay(),
            'price' => 1250000,
            'cabin_class' => 'economy',
            'total_seats' => 4,
            'seats_available' => 4,
        ]);
    }
}
