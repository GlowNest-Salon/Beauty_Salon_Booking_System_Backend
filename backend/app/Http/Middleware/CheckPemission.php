<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPemission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, $permission): Response
    {
        if (!$request->user()){
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        if (!$request->user()->hasPermission($permission)){
            return response()->json(['message' => 'Forbidden'], 403);
        }
        return $next($request);
    }
}
