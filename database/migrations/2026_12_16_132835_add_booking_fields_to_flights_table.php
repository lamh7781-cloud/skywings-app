<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('flights')) {
            return;
        }

        Schema::table('flights', function (Blueprint $table): void {
            if (! Schema::hasColumn('flights', 'flight_code')) {
                $table->string('flight_code', 191)->nullable();
            }

            if (! Schema::hasColumn('flights', 'airline')) {
                $table->string('airline', 191)->default('SkyWings Air');
            }

            if (! Schema::hasColumn('flights', 'arrival_time')) {
                $table->dateTime('arrival_time')->nullable();
            }

            if (! Schema::hasColumn('flights', 'total_seats')) {
                $table->unsignedSmallInteger('total_seats')->default(100);
            }

            if (! Schema::hasColumn('flights', 'available_seats')) {
                $table->unsignedSmallInteger('available_seats')->default(100);
            }

            if (! Schema::hasColumn('flights', 'status')) {
                $table->enum('status', ['scheduled', 'delayed', 'cancelled', 'completed'])
                    ->default('scheduled');
            }

            if (! Schema::hasColumn('flights', 'is_featured')) {
                $table->boolean('is_featured')->default(false);
            }
        });

        if (Schema::hasColumn('flights', 'flight_number')) {
            DB::table('flights')
                ->whereNull('flight_code')
                ->update(['flight_code' => DB::raw('flight_number')]);
        }

        if (Schema::hasColumn('flights', 'seats_available')) {
            DB::table('flights')->update([
                'available_seats' => DB::raw('seats_available'),
            ]);
        }

        if (Schema::hasColumn('flights', 'seats_available')) {
            DB::table('flights')->update([
                'total_seats' => DB::raw(
                    'CASE WHEN seats_available > total_seats THEN seats_available ELSE total_seats END',
                ),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('flights')) {
            return;
        }

        $columns = array_values(array_filter(
            [
                'flight_code',
                'airline',
                'arrival_time',
                'total_seats',
                'available_seats',
                'status',
                'is_featured',
            ],
            fn (string $column): bool => Schema::hasColumn('flights', $column),
        ));

        if ($columns !== []) {
            Schema::table('flights', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }
};
