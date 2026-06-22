<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            Log::info('auth.login_success', ['email' => $credentials['email'], 'ip' => $request->ip()]);

            // Role-based redirect
            if (Auth::user()->hasRole('super_admin')) {
                return redirect()->intended(route('platform.dashboard'));
            }
            if (Auth::user()->hasRole('partner')) {
                return redirect()->intended(route('partner.dashboard'));
            }

            return redirect()->intended(route('dashboard'));
        }

        Log::warning('auth.login_failed', ['email' => $credentials['email'], 'ip' => $request->ip()]);

        return back()
            ->withErrors(['email' => 'Email atau password salah.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
