<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GeoLocationController extends Controller
{
    private function ensureAdmin(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403, 'Only Admin can manage geo-location restrictions.');
    }

    public function index(Request $request)
    {
        $this->ensureAdmin();

        $q = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->leftJoin('employees', 'users.id', '=', 'employees.user_id')
            ->leftJoin('freelancers', 'users.id', '=', 'freelancers.user_id')
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.is_active',
                'users.geo_location_required',
                'users.geo_location_name',
                'users.geo_latitude',
                'users.geo_longitude',
                'users.geo_radius_meters',
                'roles.name as role_name',
                'roles.slug as role_slug',
                DB::raw('COALESCE(employees.employee_code, freelancers.freelancer_code) as member_code')
            );

        if ($search = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($search) {
                $w->where('users.name', 'like', "%$search%")
                  ->orWhere('users.email', 'like', "%$search%")
                  ->orWhere('users.geo_location_name', 'like', "%$search%")
                  ->orWhere('employees.employee_code', 'like', "%$search%")
                  ->orWhere('freelancers.freelancer_code', 'like', "%$search%");
            });
        }

        if ($geo = $request->query('geo')) {
            if ($geo === 'restricted') {
                $q->where('users.geo_location_required', true);
            } elseif ($geo === 'unrestricted') {
                $q->where('users.geo_location_required', false);
            }
        }

        $users = $q->orderBy('roles.id')->orderBy('users.name')->get();

        $stats = [
            'total' => DB::table('users')->count(),
            'restricted' => DB::table('users')->where('geo_location_required', true)->count(),
            'unrestricted' => DB::table('users')->where('geo_location_required', false)->count(),
        ];

        return view('admin.geo-locations', compact('users', 'stats'));
    }

    public function update(Request $request, int $id)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'geo_location_required' => 'nullable|boolean',
            'geo_location_name' => 'nullable|string|max:120',
            'geo_latitude' => 'nullable|numeric|between:-90,90',
            'geo_longitude' => 'nullable|numeric|between:-180,180',
            'geo_radius_meters' => 'nullable|integer|min:20|max:50000',
        ]);

        $required = $request->boolean('geo_location_required');
        if ($required && (empty($data['geo_latitude']) || empty($data['geo_longitude']))) {
            return back()->with('error', 'Latitude and Longitude are required when Geo-Location Login is enabled.');
        }

        DB::table('users')->where('id', $id)->update([
            'geo_location_required' => $required,
            'geo_location_name' => $data['geo_location_name'] ?? null,
            'geo_latitude' => $data['geo_latitude'] !== null && $data['geo_latitude'] !== '' ? $data['geo_latitude'] : null,
            'geo_longitude' => $data['geo_longitude'] !== null && $data['geo_longitude'] !== '' ? $data['geo_longitude'] : null,
            'geo_radius_meters' => (int) ($data['geo_radius_meters'] ?: 200),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'User geo-location login settings updated!');
    }

    public function bulkAssign(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer|exists:users,id',
            'geo_location_required' => 'nullable|boolean',
            'geo_location_name' => 'nullable|string|max:120',
            'geo_latitude' => 'required|numeric|between:-90,90',
            'geo_longitude' => 'required|numeric|between:-180,180',
            'geo_radius_meters' => 'required|integer|min:20|max:50000',
        ]);

        $required = $request->boolean('geo_location_required', true);

        DB::table('users')->whereIn('id', $data['user_ids'])->update([
            'geo_location_required' => $required,
            'geo_location_name' => $data['geo_location_name'] ?? 'Assigned Location',
            'geo_latitude' => $data['geo_latitude'],
            'geo_longitude' => $data['geo_longitude'],
            'geo_radius_meters' => (int) $data['geo_radius_meters'],
            'updated_at' => now(),
        ]);

        return back()->with('success', count($data['user_ids']) . ' user(s) assigned to geo-location!');
    }
}
