<?php

namespace Tests\Feature;

use App\Models\Flight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlightApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_returns_matching_outbound_and_return_flights_for_the_selected_cabin_and_passengers(): void
    {
        $outbound = Flight::create([
            'flight_number' => 'VN101',
            'origin' => 'Hà Nội (HAN)',
            'destination' => 'Đà Nẵng (DAD)',
            'departure_time' => '2026-12-01 07:30:00',
            'price' => 1250000,
            'cabin_class' => 'economy',
            'seats_available' => 4,
        ]);
        Flight::create([
            'flight_number' => 'VN102',
            'origin' => 'Hà Nội (HAN)',
            'destination' => 'Đà Nẵng (DAD)',
            'departure_time' => '2026-12-01 08:30:00',
            'price' => 2250000,
            'cabin_class' => 'business',
            'seats_available' => 8,
        ]);
        Flight::create([
            'flight_number' => 'VN103',
            'origin' => 'Hà Nội (HAN)',
            'destination' => 'Đà Nẵng (DAD)',
            'departure_time' => '2026-12-01 09:30:00',
            'price' => 900000,
            'cabin_class' => 'economy',
            'seats_available' => 1,
        ]);
        $return = Flight::create([
            'flight_number' => 'VN104',
            'origin' => 'Đà Nẵng (DAD)',
            'destination' => 'Hà Nội (HAN)',
            'departure_time' => '2026-12-08 18:00:00',
            'price' => 1350000,
            'cabin_class' => 'economy',
            'seats_available' => 3,
        ]);

        $this->getJson('/api/flights/search?'.http_build_query([
            'origin' => 'Hà Nội',
            'destination' => 'Đà Nẵng',
            'departure_date' => '2026-12-01',
            'return_date' => '2026-12-08',
            'passengers' => 2,
            'cabin_class' => 'economy',
        ]))
            ->assertOk()
            ->assertJsonPath('data.outbound.0.id', $outbound->id)
            ->assertJsonPath('data.outbound.0.flight_number', 'VN101')
            ->assertJsonPath('data.return.0.id', $return->id)
            ->assertJsonPath('data.return.0.flight_number', 'VN104')
            ->assertJsonPath('meta.passengers', 2);
    }

    public function test_search_does_not_require_a_departure_date_and_rejects_malformed_return_dates(): void
    {
        $this->getJson('/api/flights/search?'.http_build_query([
            'origin' => 'Hà Nội',
            'destination' => 'Đà Nẵng',
            'return_date' => 'not-a-date',
            'passengers' => 1,
            'cabin_class' => 'economy',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['return_date']);
    }

    public function test_blank_departure_date_and_leftover_return_date_list_all_matching_days(): void
    {
        $cheaperFlight = Flight::create([
            'flight_number' => 'VN121',
            'origin' => 'SGN',
            'destination' => 'HAN',
            'departure_time' => '2026-12-01 06:30:00',
            'price' => 1000000,
            'cabin_class' => 'economy',
            'seats_available' => 5,
        ]);
        Flight::create([
            'flight_number' => 'VN122',
            'origin' => 'SGN',
            'destination' => 'HAN',
            'departure_time' => '2026-12-02 09:30:00',
            'price' => 1200000,
            'cabin_class' => 'economy',
            'seats_available' => 5,
        ]);
        Flight::create([
            'flight_number' => 'VN123',
            'origin' => 'SGN',
            'destination' => 'HAN',
            'departure_time' => '2026-12-03 14:30:00',
            'price' => 900000,
            'cabin_class' => 'economy',
            'seats_available' => 5,
        ]);

        $this->getJson('/api/flights?'.http_build_query([
            'from' => 'SGN',
            'to' => 'HAN',
            'departure_date' => '',
            'date' => '2026-12-01',
            'return_date' => '2026-12-10',
            'time_slot' => 'morning',
            'sort_by' => 'price',
        ]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $cheaperFlight->id)
            ->assertJsonPath('data.0.flight_number', 'VN121')
            ->assertJsonPath('data.1.flight_number', 'VN122');
    }

    public function test_search_endpoint_without_departure_date_returns_all_outbound_days(): void
    {
        $flight = Flight::create([
            'flight_number' => 'VN131',
            'origin' => 'SGN',
            'destination' => 'HAN',
            'departure_time' => '2026-12-01 06:30:00',
            'price' => 1000000,
            'cabin_class' => 'economy',
            'seats_available' => 5,
        ]);

        $this->getJson('/api/flights/search?'.http_build_query([
            'origin' => 'SGN',
            'destination' => 'HAN',
            'return_date' => '',
            'passengers' => 1,
            'cabin_class' => 'economy',
        ]))
            ->assertOk()
            ->assertJsonPath('data.outbound.0.id', $flight->id)
            ->assertJsonPath('meta.departure_date', null)
            ->assertJsonPath('meta.return_date', null);
    }

    public function test_search_accepts_from_to_and_date_query_parameters_with_default_passenger_and_cabin_class(): void
    {
        $this->travelTo('2026-11-16 12:00:00');
        $flight = Flight::create([
            'flight_number' => 'VN151',
            'origin' => 'Hà Nội (HAN)',
            'destination' => 'Đà Nẵng (DAD)',
            'departure_time' => '2026-12-01 07:30:00',
            'price' => 1250000,
            'cabin_class' => 'economy',
            'seats_available' => 4,
        ]);

        $this->getJson('/api/flights?'.http_build_query([
            'from' => 'Hà Nội',
            'to' => 'Đà Nẵng',
            'date' => '2026-12-01',
        ]))
            ->assertOk()
            ->assertJsonPath('data.outbound.0.id', $flight->id)
            ->assertJsonPath('data.outbound.0.flight_number', 'VN151')
            ->assertJsonPath('meta.passengers', 1)
            ->assertJsonPath('meta.cabin_class', 'economy');
    }

    public function test_flight_details_are_available_as_json(): void
    {
        $flight = Flight::create([
            'flight_number' => 'VN201',
            'origin' => 'Hà Nội',
            'destination' => 'Đà Nẵng',
            'departure_time' => '2026-12-01 07:30:00',
            'price' => 1250000,
        ]);

        $this->getJson('/api/flights/'.$flight->id)
            ->assertOk()
            ->assertJsonPath('data.flight_number', 'VN201')
            ->assertJsonPath('data.cabin_class', 'economy');
    }

    public function test_featured_flights_include_only_upcoming_flights_with_available_seats_ordered_by_price(): void
    {
        $this->travelTo('2026-11-16 12:00:00');

        Flight::create([
            'flight_number' => 'VN301',
            'origin' => 'Hà Nội (HAN)',
            'destination' => 'Đà Nẵng (DAD)',
            'departure_time' => now()->addDays(2),
            'price' => 1350000,
            'cabin_class' => 'economy',
            'seats_available' => 12,
            'is_featured' => true,
        ]);
        Flight::create([
            'flight_number' => 'VN302',
            'origin' => 'Hà Nội (HAN)',
            'destination' => 'Đà Nẵng (DAD)',
            'departure_time' => now()->addDay(),
            'price' => 990000,
            'cabin_class' => 'economy',
            'seats_available' => 0,
        ]);
        Flight::create([
            'flight_number' => 'VN303',
            'origin' => 'Hà Nội (HAN)',
            'destination' => 'Đà Nẵng (DAD)',
            'departure_time' => now()->subDay(),
            'price' => 850000,
            'cabin_class' => 'economy',
            'seats_available' => 12,
        ]);
        Flight::create([
            'flight_number' => 'VN304',
            'origin' => 'Hà Nội (HAN)',
            'destination' => 'Đà Nẵng (DAD)',
            'departure_time' => now()->addDays(3),
            'price' => 1100000,
            'cabin_class' => 'economy',
            'seats_available' => 6,
            'is_featured' => true,
        ]);

        $this->getJson('/api/flights/featured')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.flight_number', 'VN304')
            ->assertJsonPath('data.1.flight_number', 'VN301');
    }

    public function test_flight_list_filters_routes_date_time_slot_airline_and_price_order(): void
    {
        $matchingFlight = Flight::create([
            'flight_number' => 'VN501',
            'airline' => 'Vietnam Airlines',
            'origin' => 'SGN',
            'destination' => 'HAN',
            'departure_time' => '2026-12-20 09:15:00',
            'price' => 1200000,
            'cabin_class' => 'economy',
            'seats_available' => 10,
        ]);
        Flight::create([
            'flight_number' => 'VJ502',
            'airline' => 'Vietjet Air',
            'origin' => 'SGN',
            'destination' => 'HAN',
            'departure_time' => '2026-12-20 14:15:00',
            'price' => 900000,
            'cabin_class' => 'economy',
            'seats_available' => 10,
        ]);
        Flight::create([
            'flight_number' => 'VN503',
            'airline' => 'Vietnam Airlines',
            'origin' => 'HAN',
            'destination' => 'SGN',
            'departure_time' => '2026-12-20 09:15:00',
            'price' => 800000,
            'cabin_class' => 'economy',
            'seats_available' => 10,
        ]);

        $this->getJson('/api/flights?'.http_build_query([
            'origin' => 'SGN',
            'destination' => 'HAN',
            'date' => '2026-12-20',
            'time_slot' => 'morning',
            'airline' => 'Vietnam',
            'sort_by' => 'price',
            'sort_direction' => 'asc',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingFlight->id)
            ->assertJsonPath('data.0.flight_code', 'VN501')
            ->assertJsonPath('data.0.available_seats', 10);
    }

    public function test_flight_list_rejects_untrusted_sort_columns(): void
    {
        $this->getJson('/api/flights?sort_by=id%3Bdrop%20table%20flights')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort_by']);
    }

    public function test_api_cors_allows_vercel_and_localhost_on_arbitrary_ports(): void
    {
        $this->withHeader('Origin', 'https://skywings-app-net.vercel.app')
            ->getJson('/api/flights')
            ->assertOk()
            ->assertHeader('access-control-allow-origin', 'https://skywings-app-net.vercel.app');

        $this->withHeader('Origin', 'http://localhost:4321')
            ->getJson('/api/flights')
            ->assertOk()
            ->assertHeader('access-control-allow-origin', 'http://localhost:4321');
    }

    public function test_legacy_flight_updates_keep_canonical_seats_and_capacity_synchronized(): void
    {
        $flight = Flight::create([
            'flight_number' => 'VN701',
            'origin' => 'SGN',
            'destination' => 'HAN',
            'departure_time' => now()->addDay(),
            'price' => 1250000,
            'seats_available' => 150,
        ]);

        $this->assertDatabaseHas('flights', [
            'id' => $flight->id,
            'flight_code' => 'VN701',
            'available_seats' => 150,
            'seats_available' => 150,
            'total_seats' => 150,
        ]);

        $flight->update(['seats_available' => 200]);

        $this->assertDatabaseHas('flights', [
            'id' => $flight->id,
            'available_seats' => 200,
            'seats_available' => 200,
            'total_seats' => 200,
        ]);
    }
}
