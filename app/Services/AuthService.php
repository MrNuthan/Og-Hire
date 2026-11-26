<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Attempt credentialed login with transactional 5-attempt / 15-minute lockout.
     *
     * @return array{ok:bool, status:int, message?:string, user?:User}
     */
    public function attemptLogin(string $username, string $password, Request $request): array
    {
        $maxAttempts = (int) config('oghire.lockout_max_attempts', 5);
        $lockMinutes = (int) config('oghire.lockout_minutes', 15);

        $result = DB::transaction(function () use ($username, $password, $maxAttempts, $lockMinutes): array {
            $user = User::query()
                ->where('username', $username)
                ->with('role.capabilities')
                ->lockForUpdate()
                ->first();

            if (!$user || !$user->is_active) {
                return [
                    'ok' => false,
                    'status' => 401,
                    'message' => 'Invalid username or password.',
                ];
            }

            if ($user->locked_until && $user->locked_until->isFuture()) {
                return [
                    'ok' => false,
                    'status' => 423,
                    'message' => 'Account is temporarily locked due to multiple failed login attempts. Try again later.',
                ];
            }

            // Clear expired lockout window before verifying
            if ($user->locked_until && $user->locked_until->isPast()) {
                $user->failed_login_attempts = 0;
                $user->locked_until = null;
            }

            if (!Hash::check($password, $user->password)) {
                $user->failed_login_attempts += 1;

                if ($user->failed_login_attempts >= $maxAttempts) {
                    $user->locked_until = now()->addMinutes($lockMinutes);
                    $user->save();

                    return [
                        'ok' => false,
                        'status' => 423,
                        'message' => 'Account is temporarily locked due to multiple failed login attempts. Try again later.',
                    ];
                }

                $user->save();

                return [
                    'ok' => false,
                    'status' => 401,
                    'message' => 'Invalid username or password.',
                ];
            }

            $user->failed_login_attempts = 0;
            $user->locked_until = null;
            $user->last_login_at = now();
            $user->save();

            return [
                'ok' => true,
                'status' => 200,
                'user' => $user,
            ];
        });

        if (!$result['ok']) {
            return $result;
        }

        Auth::guard('web')->login($result['user']);
        $request->session()->regenerate();

        return $result;
    }

    /**
     * Change the authenticated user's password and invalidate all other sessions.
     *
     * @return array{ok:bool, status:int, message?:string}
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword, Request $request): array
    {
        if (!Hash::check($currentPassword, $user->password)) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Current password is incorrect.',
            ];
        }

        $currentSessionId = $request->session()->getId();

        DB::transaction(function () use ($user, $newPassword, $currentSessionId): void {
            $user->password = $newPassword;
            $user->force_password_change = false;
            $user->save();

            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        });

        $request->session()->regenerate();

        return [
            'ok' => true,
            'status' => 200,
        ];
    }

    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
