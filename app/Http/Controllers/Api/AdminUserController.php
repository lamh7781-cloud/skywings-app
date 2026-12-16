<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AdminUserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::query()
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_admin', 'created_at'])
            ->orderBy('id')
            ->paginate(20));
    }

    public function destroy(Request $request, User $user): Response|JsonResponse
    {
        if ($request->user()->is($user)) {
            return response()->json(['message' => 'You cannot delete your own account.'], 409);
        }

        if ($user->bookings()->exists()) {
            return response()->json([
                'message' => 'Users with booking history cannot be deleted.',
            ], 409);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }
}
