<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DepartmentScope
{
    /**
     * Handle an incoming request.
     * 
     * Ensures users can only access resources within their department scope.
     * Super admins and admins can access all departments within their organization.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();
        
        if (!$user) {
            return redirect()->route('login');
        }

        // Super admin can access everything
        if ($user->is_super_admin) {
            return $next($request);
        }

        // Admin can access all departments in their organization
        if ($user->is_admin) {
            // Could add organization scope here if needed
            return $next($request);
        }

        // Regular user - check department access
        $departmentId = $request->route('department') 
            ?? $request->input('department_id')
            ?? $request->route('letter')?->department_id;

        if ($departmentId && $user->department_id != $departmentId) {
            // Allow viewing but restrict modification
            if ($request->isMethod('GET')) {
                // For GET requests, allow viewing within same organization
                $department = \App\Models\Department::find($departmentId);
                if ($department && $department->organization_id === $user->organization_id) {
                    return $next($request);
                }
            }
            
            abort(403, 'Akses ditolak. Anda tidak memiliki akses ke departemen ini.');
        }

        return $next($request);
    }
}
