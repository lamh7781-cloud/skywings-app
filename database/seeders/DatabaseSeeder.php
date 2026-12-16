<?php

namespace Database\Seeders;

use App\Models\Flight;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@skywings.com'],
            [
                'name' => 'SkyWings Admin',
                'phone' => null,
                'password' => Hash::make('Admin@123'),
            ],
        );
        $admin->forceFill(['role' => 'admin', 'is_admin' => true])->save();

        $user = User::updateOrCreate(
            ['email' => 'user@skywings.com'],
            [
                'name' => 'SkyWings Traveler',
                'phone' => null,
                'password' => Hash::make('User@123'),
            ],
        );
        $user->forceFill(['role' => 'user', 'is_admin' => false])->save();

        $flights = [
            ['VN210', 'Vietnam Airlines', 'SGN', 'HAN', 1, '06:00', 2, 1850000, 'economy', 120, true],
            ['VN210', 'Vietnam Airlines', 'SGN', 'HAN', 1, '06:00', 2, 5200000, 'business', 12, true],
            ['VN212', 'Vietnam Airlines', 'SGN', 'HAN', 2, '13:20', 2, 2100000, 'economy', 100, false],
            ['VJ218', 'Vietjet Air', 'SGN', 'HAN', 3, '19:10', 2, 1450000, 'economy', 150, true],
            ['VN114', 'Vietnam Airlines', 'HAN', 'DAD', 1, '07:15', 2, 1250000, 'economy', 90, false],
            ['QH116', 'Bamboo Airways', 'HAN', 'DAD', 2, '15:40', 2, 1380000, 'economy', 80, true],
            ['VJ322', 'Vietjet Air', 'SGN', 'PQC', 1, '08:30', 1, 980000, 'economy', 70, true],
            ['VN324', 'Vietnam Airlines', 'SGN', 'PQC', 3, '17:05', 1, 1450000, 'economy', 65, false],
            ['VN605', 'Vietnam Airlines', 'SGN', 'BKK', 2, '10:10', 2, 3200000, 'economy', 55, true],
            ['VZ961', 'Thai Vietjet Air', 'SGN', 'BKK', 4, '20:25', 2, 2750000, 'economy', 60, false],
            ['VN417', 'Vietnam Airlines', 'HAN', 'ICN', 3, '05:45', 6, 7800000, 'economy', 40, true],
            ['VN415', 'Vietnam Airlines', 'HAN', 'ICN', 5, '22:10', 6, 8900000, 'economy', 38, false],
            ['VN651', 'Vietnam Airlines', 'SGN', 'SIN', 4, '18:30', 2, 3900000, 'economy', 45, true],
            ['VN268', 'Vietnam Airlines', 'HAN', 'SGN', 5, '16:20', 2, 1950000, 'economy', 95, false],
            ['QH203', 'Bamboo Airways', 'DAD', 'SGN', 6, '11:25', 2, 1320000, 'economy', 75, true],
        ];

        foreach ($flights as [
            $flightCode,
            $airline,
            $origin,
            $destination,
            $daysAhead,
            $departureTime,
            $durationHours,
            $price,
            $cabinClass,
            $availableSeats,
            $isFeatured,
        ]) {
            $departure = now()->addDays($daysAhead)->setTimeFromTimeString($departureTime);
            Flight::updateOrCreate(
                [
                    'flight_number' => $flightCode,
                    'cabin_class' => $cabinClass,
                ],
                [
                    'flight_code' => $flightCode,
                    'airline' => $airline,
                    'origin' => $origin,
                    'destination' => $destination,
                    'departure_time' => $departure,
                    'arrival_time' => $departure->copy()->addHours($durationHours),
                    'price' => $price,
                    'total_seats' => max($availableSeats, 100),
                    'available_seats' => $availableSeats,
                    'status' => 'scheduled',
                    'is_featured' => $isFeatured,
                ],
            );
        }
    }
}
