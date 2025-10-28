<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // For now, we'll use a simple session-based check
        // In production, you should implement proper authentication
        
        if (!session()->has('admin_logged_in')) {
            return redirect('/admin/login');
        }

        return $next($request);
    }
}
