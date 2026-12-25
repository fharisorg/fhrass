<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);
        $remember = $request->boolean('remember');

        if (! Auth::guard('web')->validate($credentials)) {
            throw ValidationException::withMessages(['email' => [__('auth.failed')]]);
        }

        $user = User::where('email', $credentials['email'])->firstOrFail();
        $expiresAt = $remember ? now()->addDays(30) : now()->addDay();

        return response()->json([
            'token' => $user->createToken('web', ['*'], $expiresAt)->plainTextToken,
            'user' => $user->only(['id', 'name', 'email']),
        ]);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
