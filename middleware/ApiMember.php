<?php namespace PixelVault\Publishing\Middleware;

use Closure;
use Illuminate\Http\Request;
use PixelVault\Publishing\Classes\MemberAuth;
use Symfony\Component\HttpFoundation\Response;

class ApiMember
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!MemberAuth::check()) {
            return response()->json(['message' => 'Sign in to continue.'], 401);
        }

        return $next($request);
    }
}

