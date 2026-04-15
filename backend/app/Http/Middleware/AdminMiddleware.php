<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();
        
        if (!$user || !$user->is_admin) {
            return response()->json([
                'success' => false,
                'message' => '无权限访问',
                'code' => 'FORBIDDEN'
            ], 403);
        }

        return $next($request);
    }
}
