<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class AdminBookingController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return BookingResource::collection(
            Booking::query()
                ->with(['flight', 'user'])
                ->latest('created_at')
                ->latest('id')
                ->paginate(20),
        );
    }

    public function updateStatus(
        Request $request,
        int $booking,
        BookingService $bookingService,
    ): BookingResource {
        $validated = $request->validate([
            'booking_status' => [
                'required_without:payment_status',
                Rule::in(['confirmed', 'cancelled']),
            ],
            'payment_status' => [
                'required_without:booking_status',
                Rule::in(['pending', 'paid', 'cancelled']),
            ],
        ]);

        return BookingResource::make($bookingService->updateStatus($booking, $validated));
    }
}
