<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'total_flights' => Flight::query()->count(),
                'total_bookings' => Booking::query()->count(),
                'total_revenue' => (float) Booking::query()
                    ->where('payment_status', 'paid')
                    ->sum('total_price'),
                'total_users' => User::query()->count(),
            ],
        ]);
    }
}
