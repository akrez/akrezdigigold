<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LoginCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Email a one-time login code to the given address.
     */
    public function requestCode(Request $request, LoginCodeService $codes): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $codes->send($validated['email']);

        return response()->json([
            'message' => __('auth.login.code_sent'),
        ]);
    }

    /**
     * Exchange a one-time code for a stateless login token.
     */
    public function verify(Request $request, LoginCodeService $codes): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'code' => ['required', 'string', 'digits:6'],
        ]);

        $user = $codes->verify($validated['email'], $validated['code']);

        if (! $user) {
            throw ValidationException::withMessages([
                'code' => __('auth.login.invalid'),
            ]);
        }

        return response()->json($this->tokenPayload(Auth::guard('api')->login($user), [
            'user' => $user,
        ]));
    }

    /**
     * Return the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    /**
     * Rotate the presented token so a long-lived session can stay alive.
     */
    public function refresh(): JsonResponse
    {
        return response()->json($this->tokenPayload(Auth::guard('api')->refresh()));
    }

    /**
     * Invalidate the presented token.
     */
    public function logout(): JsonResponse
    {
        Auth::guard('api')->logout();

        return response()->json([
            'message' => __('auth.login.logged_out'),
        ]);
    }

    /**
     * Shape a freshly issued token for JSON responses.
     *
     * @return array<string, mixed>
     */
    protected function tokenPayload(string $token, array $extra = []): array
    {
        return [
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) config('jwt.ttl') * 60,
        ] + $extra;
    }
}
