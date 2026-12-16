<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function store(Request $request, BookingService $bookingService): JsonResponse
    {
        $request->merge([
            'seat_class' => $request->input('seat_class')
                ?? $request->input('cabin_class')
                ?? 'economy',
            'passenger_id_card' => $request->input('passenger_id_card')
                ?? $request->input('passport_number'),
            'payment_method' => $request->input('payment_method') === 'bank_card'
                ? 'card'
                : $request->input('payment_method'),
        ]);

        $validated = $request->validate([
            'flight_id' => ['required', 'integer', 'exists:flights,id'],
            'passenger_name' => ['required', 'string', 'max:191'],
            'passenger_email' => ['required', 'email', 'max:191'],
            'passenger_phone' => ['required', 'string', 'max:32'],
            'passenger_id_card' => ['nullable', 'string', 'max:64'],
            'seat_class' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'between:1,9'],
            'payment_method' => ['required', Rule::in(['vnpay', 'momo', 'bank_transfer', 'card'])],
        ]);

        $booking = $bookingService->create($request->user(), $validated);

        return BookingResource::make($booking)->response()->setStatusCode(201);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return BookingResource::collection(
            Booking::query()
                ->whereBelongsTo($request->user())
                ->with('flight')
                ->latest('created_at')
                ->latest('id')
                ->paginate(20),
        );
    }

    public function cancel(
        Request $request,
        int $booking,
        BookingService $bookingService,
    ): BookingResource {
        $ownedBooking = Booking::query()
            ->whereBelongsTo($request->user())
            ->findOrFail($booking);

        return BookingResource::make($bookingService->cancel($ownedBooking->id));
    }
}
