<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OrganizationScope
{
    /**
     * Handle an incoming request.
     * Ensures users can only access data within their organization.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // Super admin can access all organizations
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Check if accessing organization-specific route
        $organizationId = $request->route('organization') ?? $request->input('organization_id');
        
        if ($organizationId) {
            // Build list of all organization IDs the user has access to:
            // primary org + all orgs from many-to-many relationship
            $allowedOrgIds = $user->organizations()->pluck('organizations.id')->toArray();
            if (!in_array($user->organization_id, $allowedOrgIds)) {
                $allowedOrgIds[] = $user->organization_id;
            }

            if (!in_array((int) $organizationId, array_map('intval', $allowedOrgIds))) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'error' => 'Akses ditolak untuk organization ini.'
                    ], 403);
                }

                abort(403, 'Akses ditolak untuk organization ini.');
            }
        }

        return $next($request);
    }
}
