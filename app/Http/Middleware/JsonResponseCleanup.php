<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to ensure clean JSON responses by capturing any PHP notices/warnings
 * that might be output before the response.
 */
class JsonResponseCleanup
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Start output buffering to catch any PHP notices/warnings
        ob_start();
        
        $response = $next($request);
        
        // Get any output that was generated (PHP notices, warnings, etc.)
        $output = ob_get_clean();
        
        // If this is a JSON request and there was unexpected output, log it
        if ($output && $request->expectsJson()) {
            \Illuminate\Support\Facades\Log::warning('Unexpected output captured before JSON response', [
                'output' => $output,
                'url' => $request->url(),
            ]);
        }
        
        return $response;
    }
}
