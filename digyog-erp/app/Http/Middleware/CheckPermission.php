<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Allow OR-separated slugs: permission:attendance.view|attendance.mark
        $slugs = array_map('trim', explode('|', $permissions));
        foreach ($slugs as $slug) {
            if ($user->hasPermission($slug)) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Access denied for your role.'], 403);
        }

        abort(403, 'You do not have permission to access this module.');
    }
}
