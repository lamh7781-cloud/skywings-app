<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FlightResource;
use App\Models\Flight;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class AdminFlightController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return FlightResource::collection(
            Flight::query()
                ->orderBy('departure_time')
                ->orderBy('flight_number')
                ->paginate(20),
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules($request));
        $flight = Flight::create($validated);

        return FlightResource::make($flight)->response()->setStatusCode(201);
    }

    public function show(Flight $flight): FlightResource
    {
        return FlightResource::make($flight);
    }

    public function update(Request $request, Flight $flight): FlightResource
    {
        $validated = $request->validate($this->rules($request, $flight));
        $flight->update($validated);

        return FlightResource::make($flight);
    }

    public function destroy(Flight $flight): Response|JsonResponse
    {
        if ($flight->bookings()->exists()) {
            return response()->json([
                'message' => 'Flights with booking history cannot be deleted.',
            ], 409);
        }

        $flight->delete();

        return response()->noContent();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(Request $request, ?Flight $flight = null): array
    {
        $flightCode = $request->input(
            'flight_code',
            $request->input('flight_number', $flight?->flight_code),
        );
        $seatsAvailable = $request->input(
            'available_seats',
            $request->input('seats_available', $flight?->available_seats),
        );
        $request->merge([
            'flight_code' => $flightCode,
            'flight_number' => $flightCode,
            'airline' => $request->input('airline', $flight?->airline ?? 'SkyWings Air'),
            'arrival_time' => $request->input(
                'arrival_time',
                $flight?->arrival_time?->toDateTimeString(),
            ),
            'total_seats' => $request->input(
                'total_seats',
                max($flight?->total_seats ?? 100, (int) ($seatsAvailable ?? 0)),
            ),
            'available_seats' => $seatsAvailable,
            'seats_available' => $seatsAvailable,
            'cabin_class' => $request->input('cabin_class', $flight?->cabin_class ?? 'economy'),
            'status' => $request->input('status', $flight?->status ?? 'scheduled'),
            'is_featured' => $request->input('is_featured', $flight?->is_featured ?? false),
        ]);
        $cabinClass = (string) $request->input('cabin_class');

        return [
            'flight_code' => [
                'required',
                'string',
                'max:191',
                Rule::unique('flights', 'flight_number')
                    ->where(fn (Builder $query) => $query->where('cabin_class', $cabinClass))
                    ->ignore($flight),
            ],
            'airline' => ['required', 'string', 'max:191'],
            'origin' => ['required', 'string', 'max:191'],
            'destination' => ['required', 'string', 'max:191', 'different:origin'],
            'departure_time' => ['required', 'date'],
            'arrival_time' => ['nullable', 'date', 'after:departure_time'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'cabin_class' => ['required', Rule::in(Flight::CABIN_CLASSES)],
            'total_seats' => ['required', 'integer', 'between:1,65535'],
            'available_seats' => ['required', 'integer', 'between:0,65535', 'lte:total_seats'],
            'status' => ['required', Rule::in(['scheduled', 'delayed', 'cancelled', 'completed'])],
            'is_featured' => ['required', 'boolean'],
        ];
    }
}
