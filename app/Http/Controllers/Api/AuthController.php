<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->attemptLogin(
            (string) $request->validated('username'),
            (string) $request->validated('password'),
            $request
        );

        if (!$result['ok']) {
            return response()->json(['detail' => $result['message']], $result['status']);
        }

        return response()->json($this->formatUser($result['user']));
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing('role.capabilities');

        return response()->json($this->formatUser($user));
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $result = $this->authService->changePassword(
            $request->user(),
            (string) $request->validated('current_password'),
            (string) $request->validated('new_password'),
            $request
        );

        if (!$result['ok']) {
            return response()->json(['detail' => $result['message']], $result['status']);
        }

        return response()->json([
            'detail' => 'Password updated successfully.',
            'force_password_change' => false,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request);

        return response()->json(['detail' => 'Signed out successfully.']);
    }

    private function formatUser($user): array
    {
        return [
            'id' => $user->public_id,
            'username' => $user->username,
            'name' => $user->name,
            'role' => $user->role?->name,
            'capabilities' => $user->capabilities(),
            'force_password_change' => (bool) $user->force_password_change,
        ];
    }
}
