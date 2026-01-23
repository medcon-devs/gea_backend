<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDashboardAccess
{
    public function handle(Request $request, Closure $next, string $dashboard): Response
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $types     = config('roles.types');        // ['admin'=>0, ...]
        $dashboards= config('roles.dashboards');   // allowed role names per dashboard

        if (!isset($dashboards[$dashboard])) {
            return response()->json(['message' => 'Dashboard not configured.'], 500);
        }

        $allowedRoleNames = $dashboards[$dashboard];                // e.g. ['patient','hcp','doctor']
        $allowedTypeIds   = array_map(fn($r) => $types[$r], $allowedRoleNames);

        \Log::info('Dashboard access check', [
            'dashboard'        => $dashboard,
            'user_id'          => $user->id,
            'user_type_raw'    => $user->type,
            'user_type_int'    => (int) $user->type,
            'allowed_type_ids' => $allowedTypeIds,
        ]);
    
        if (!in_array((int) $user->type, $allowedTypeIds, true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return $next($request);
    }
}
