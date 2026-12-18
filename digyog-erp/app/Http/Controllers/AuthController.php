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

    public function showFreelancerLogin()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->hasRole('freelancer') ? 'freelancer.portal' : 'dashboard');
        }
        return view('auth.freelancer-login');
    }

    public function freelancerLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();
            if (!$user->hasRole('freelancer')) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['email' => 'This login is for Freelancers only. Please use the Staff / Admin login.'])->onlyInput('email');
            }
            if (!$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['email' => 'Your freelancer account is deactivated. Please contact Admin.'])->onlyInput('email');
            }

            if ($geoErr = $this->checkGeoLocationAccess($request, $user)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['email' => $geoErr])->onlyInput('email');
            }

            $request->session()->regenerate();
            DB::table('users')->where('id', $user->id)->update(['last_login_at' => now()]);
            DB::table('audit_logs')->insert([
                'user_id' => $user->id,
                'module' => 'Auth',
                'action' => 'Freelancer Login',
                'description' => $user->email . ' (Freelancer) signed in.',
                'ip_address' => $request->ip(),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return redirect()->route('freelancer.portal');
        }

        return back()->withErrors(['email' => 'Invalid freelancer email or password.'])->onlyInput('email');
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

            if ($geoErr = $this->checkGeoLocationAccess($request, $user)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['email' => $geoErr])->onlyInput('email');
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
        $isFreelancer = Auth::user()?->hasRole('freelancer');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route($isFreelancer ? 'freelancer.login' : 'login');
    }

    private function checkGeoLocationAccess(Request $request, $user): ?string
    {
        if (empty($user->geo_location_required) || $user->geo_latitude === null || $user->geo_longitude === null) {
            return null;
        }

        $lat = $request->input('login_lat');
        $lng = $request->input('login_lng');

        if (!is_numeric($lat) || !is_numeric($lng)) {
            return 'Location access is required to sign in. Please allow browser location permission and try again.';
        }

        $earthRadius = 6371000;
        $dLat = deg2rad((float) $user->geo_latitude - (float) $lat);
        $dLng = deg2rad((float) $user->geo_longitude - (float) $lng);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad((float) $lat)) * cos(deg2rad((float) $user->geo_latitude))
            * sin($dLng / 2) * sin($dLng / 2);
        $distance = $earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a)));
        $radius = (int) ($user->geo_radius_meters ?: 200);

        if ($distance > $radius) {
            DB::table('audit_logs')->insert([
                'user_id' => $user->id,
                'module' => 'Auth',
                'action' => 'Geo-Location Blocked',
                'description' => $user->email . ' blocked at ' . round($distance) . 'm from ' . ($user->geo_location_name ?: 'Assigned Zone') . '.',
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            return 'Login blocked: You are ' . round($distance) . 'm away from your assigned location (' . ($user->geo_location_name ?: 'Assigned Zone') . ', allowed: ' . $radius . 'm).';
        }

        return null;
    }
}
