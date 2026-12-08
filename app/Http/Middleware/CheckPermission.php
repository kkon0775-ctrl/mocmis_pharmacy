<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Allow access when the active user holds at least one pipe-separated permission.
     */
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            abort(403, 'អ្នកមិនមានសិទ្ធិអនុញ្ញាតចូលប្រើមុខងារនេះទេ (Forbidden)');
        }

        foreach (explode('|', $permissions) as $permission) {
            if ($user->hasPermission(trim($permission))) {
                return $next($request);
            }
        }

        abort(403, 'អ្នកមិនមានសិទ្ធិអនុញ្ញាតចូលប្រើមុខងារនេះទេ (Forbidden)');
    }
}
