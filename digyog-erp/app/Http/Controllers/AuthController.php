<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            DB::table('users')->where('id', Auth::id())->update(['last_login_at' => now()]);
            DB::table('audit_logs')->insert([
                'user_id' => Auth::id(),
                'module' => 'Auth',
                'action' => 'User Login',
                'description' => Auth::user()->email . ' signed in.',
                'ip_address' => $request->ip(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
    }

    public function demoLogin(string $role)
    {
        $emails = [
            'admin' => 'aarav.sharma@digyog.in',
            'hr' => 'priya.nair@digyog.in',
            'manager' => 'rohan.deshmukh@digyog.in',
            'team-leader' => 'vikram.kulkarni@digyog.in',
            'employee' => 'arjun.mehta@digyog.in',
        ];
        $email = $emails[$role] ?? $emails['admin'];
        $user = User::where('email', $email)->firstOrFail();
        Auth::login($user);
        request()->session()->regenerate();
        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
