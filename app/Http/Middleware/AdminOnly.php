<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminOnly
{
    /**
     * Handle an incoming request.
     * Only allows users with admin or super_admin access.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        if (!auth()->user()->canAccessMasterData()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Akses ditolak. Fitur master data hanya untuk Admin.'
                ], 403);
            }

            abort(403, 'Akses ditolak. Fitur master data hanya untuk Admin.');
        }

        return $next($request);
    }
}
