<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        // validate() only checks the credentials and does not start a session. It also pads to a minimum time
        if (! Auth::validate($request->validated())) {
            throw new AuthenticationException(__('auth.failed'));
        }

        $user = User::where('email', $request->validated('email'))->firstOrFail();

        $expiresAt = now()->addMinutes(config('sanctum.expiration'));
        $token = $user->createToken('api', expiresAt: $expiresAt);

        return response()->json([
            'token' => $token->plainTextToken,
            'expires_at' => $expiresAt->toJSON(),
        ]);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
