<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FlightResource;
use App\Models\Flight;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class FlightSearchController extends Controller
{
    public function featured(): AnonymousResourceCollection
    {
        return FlightResource::collection(
            Flight::query()
                ->where('is_featured', true)
                ->where('departure_time', '>=', now())
                ->where('available_seats', '>', 0)
                ->whereIn('status', ['scheduled', 'delayed'])
                ->orderBy('price')
                ->orderBy('departure_time')
                ->limit(6)
                ->get(),
        );
    }

    public function index(Request $request): JsonResponse|AnonymousResourceCollection
    {
        if (
            $request->hasAny(['from', 'to'])
            && (
                $request->filled('departure_date')
                || (! $request->has('departure_date') && $request->filled('date'))
            )
        ) {
            return $this->__invoke($request);
        }

        $request->merge([
            'origin' => $request->input('origin', $request->input('from')),
            'destination' => $request->input('destination', $request->input('to')),
            'departure_date' => $request->has('departure_date')
                ? $request->input('departure_date')
                : $request->input('date'),
        ]);

        $filters = $request->validate([
            'origin' => ['nullable', 'string', 'max:191'],
            'destination' => ['nullable', 'string', 'max:191'],
            'departure_date' => ['nullable', 'date'],
            'return_date' => ['nullable', 'date'],
            'time_slot' => ['nullable', Rule::in(['morning', 'afternoon', 'evening'])],
            'airline' => ['nullable', 'string', 'max:191'],
            'cabin_class' => ['nullable', Rule::in(Flight::CABIN_CLASSES)],
            'passengers' => ['nullable', 'integer', 'between:1,9'],
            'sort_by' => ['nullable', Rule::in(['price', 'departure_time'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $query = Flight::query()
            ->whereIn('status', ['scheduled', 'delayed'])
            ->where('available_seats', '>', 0)
            ->when(
                $filters['origin'] ?? null,
                fn (Builder $query, string $value) => $query->where('origin', 'like', "%{$value}%"),
            )
            ->when(
                $filters['destination'] ?? null,
                fn (Builder $query, string $value) => $query->where('destination', 'like', "%{$value}%"),
            )
            ->when(
                $filters['airline'] ?? null,
                fn (Builder $query, string $value) => $query->where('airline', 'like', "%{$value}%"),
            )
            ->when(
                $filters['cabin_class'] ?? null,
                fn (Builder $query, string $value) => $query->where('cabin_class', $value),
            )
            ->when(
                $filters['passengers'] ?? null,
                fn (Builder $query, int $value) => $query->where('available_seats', '>=', $value),
            )
            ->when($filters['time_slot'] ?? null, function (Builder $query, string $timeSlot): void {
                [$start, $end] = match ($timeSlot) {
                    'morning' => ['05:00:00', '11:59:59'],
                    'afternoon' => ['12:00:00', '17:59:59'],
                    'evening' => ['18:00:00', '23:59:59'],
                };

                $query->whereTime('departure_time', '>=', $start)
                    ->whereTime('departure_time', '<=', $end);
            });

        if ($request->filled('departure_date')) {
            $query->whereDate('departure_time', $filters['departure_date']);
        }

        $sortBy = $filters['sort_by'] ?? 'departure_time';
        $sortDirection = $filters['sort_direction'] ?? 'asc';

        return FlightResource::collection(
            $query
                ->orderBy($sortBy, $sortDirection)
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString(),
        );
    }

    public function __invoke(Request $request): JsonResponse
    {
        $request->merge([
            'origin' => $request->input('origin', $request->input('from')),
            'destination' => $request->input('destination', $request->input('to')),
            'departure_date' => $request->has('departure_date')
                ? $request->input('departure_date')
                : $request->input('date'),
            'passengers' => $request->input('passengers', 1),
            'cabin_class' => $request->input('cabin_class', 'economy'),
        ]);

        $filters = $request->validate([
            'origin' => ['required', 'string', 'max:191'],
            'destination' => ['required', 'string', 'max:191', 'different:origin'],
            'departure_date' => ['nullable', 'date'],
            'return_date' => ['nullable', 'date'],
            'passengers' => ['required', 'integer', 'between:1,9'],
            'cabin_class' => ['required', Rule::in(Flight::CABIN_CLASSES)],
        ]);

        $outbound = $this->matchingFlights(
            $filters['origin'],
            $filters['destination'],
            $filters['departure_date'] ?? null,
            (int) $filters['passengers'],
            $filters['cabin_class'],
        );

        $return = ! empty($filters['return_date'])
            ? $this->matchingFlights(
                $filters['destination'],
                $filters['origin'],
                $filters['return_date'],
                (int) $filters['passengers'],
                $filters['cabin_class'],
            )
            : collect();

        return response()->json([
            'data' => [
                'outbound' => FlightResource::collection($outbound)->resolve($request),
                'return' => FlightResource::collection($return)->resolve($request),
            ],
            'meta' => [
                'origin' => $filters['origin'],
                'destination' => $filters['destination'],
                'departure_date' => $filters['departure_date'] ?? null,
                'return_date' => $filters['return_date'] ?? null,
                'passengers' => (int) $filters['passengers'],
                'cabin_class' => $filters['cabin_class'],
            ],
        ]);
    }

    /**
     * @return Collection<int, Flight>
     */
    private function matchingFlights(
        string $origin,
        string $destination,
        ?string $date,
        int $passengers,
        string $cabinClass,
    ): Collection {
        return Flight::query()
            ->where('origin', 'like', "%{$origin}%")
            ->where('destination', 'like', "%{$destination}%")
            ->when($date, fn (Builder $query, string $value) => $query->whereDate('departure_time', $value))
            ->where('cabin_class', $cabinClass)
            ->where('available_seats', '>=', $passengers)
            ->whereIn('status', ['scheduled', 'delayed'])
            ->orderBy('departure_time')
            ->orderBy('flight_number')
            ->get();
    }
}
