<?php

namespace Tests\Feature;

use App\Models\Flight;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_is_repeatable_and_creates_required_accounts_and_flights(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@skywings.com')->firstOrFail();
        $user = User::query()->where('email', 'user@skywings.com')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('Admin@123', $admin->password));
        $this->assertSame('user', $user->role);
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('User@123', $user->password));
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('flights', 15);

        $this->assertTrue(Flight::query()->where('is_featured', true)->exists());
        $this->assertTrue(Flight::query()->where('origin', 'HAN')->where('destination', 'ICN')->exists());
        $this->assertTrue(Flight::query()->where('origin', 'SGN')->where('destination', 'BKK')->exists());
        $this->assertTrue(Flight::query()->where('departure_time', 'like', '% 06:%')->exists());
        $this->assertTrue(Flight::query()->where('departure_time', 'like', '% 13:%')->exists());
        $this->assertTrue(Flight::query()->where('departure_time', 'like', '% 20:%')->exists());
    }
}
