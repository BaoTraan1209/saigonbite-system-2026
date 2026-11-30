<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ManagerMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        // Kiểm tra đăng nhập
        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        }

        // Kiểm tra quyền Manager
        if ($user->role !== 'manager') {
            return response()->json([
                'message' => 'Access denied. Manager only.'
            ], 403);
        }

        return $next($request);
    }
}