<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], (bool) ($credentials['remember'] ?? false))) {
            return $this->error('Invalid credentials.', [
                'email' => ['The provided credentials are incorrect.'],
            ], 401);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();
        $user->load('tenant');

        return $this->success([
            'user' => $user,
            'unread_notifications' => $user->unreadNotifications()->count(),
        ], 'Login successful.');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->success(null, 'Logout successful.');
    }

    public function user(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $user->load('tenant');

        return $this->success([
            'user' => $user,
            'unread_notifications' => $user->unreadNotifications()->count(),
        ]);
    }
}
