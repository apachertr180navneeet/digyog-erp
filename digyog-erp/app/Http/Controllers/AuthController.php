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
            return redirect()->route(Auth::user()->hasRole('freelancer') ? 'freelancer.portal' : 'dashboard');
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
            $user = Auth::user();
            if (!$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['email' => 'Your account is deactivated. Please contact Admin.'])->onlyInput('email');
            }

            $request->session()->regenerate();
            DB::table('users')->where('id', $user->id)->update(['last_login_at' => now()]);
            DB::table('audit_logs')->insert([
                'user_id' => $user->id,
                'module' => 'Auth',
                'action' => 'User Login',
                'description' => $user->email . ' (' . $user->roleName() . ') signed in.',
                'ip_address' => $request->ip(),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            // Redirect based on role permissions
            $target = match (true) {
                $user->hasRole('freelancer') => route('freelancer.portal'),
                $user->hasPermission('dashboard.view') => route('dashboard'),
                $user->hasPermission('tasks.view') => route('tasks.index'),
                $user->hasPermission('attendance.mark') => route('attendance.index'),
                default => route('profile.index'),
            };
            return redirect()->intended($target);
        }

        return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
    }

    public function demoLogin(string $role)
    {
        $emails = [
            'admin' => 'admin@digyog.in',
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
