<?php namespace PixelVault\Publishing\Middleware;

use Closure;
use Illuminate\Http\Request;
use PixelVault\Publishing\Classes\MemberAuth;
use Symfony\Component\HttpFoundation\Response;

class AccountAccess
{
    public function handle(Request $request, Closure $next, string $access = 'guest'): Response
    {
        $signedIn = MemberAuth::check();

        if ($access === 'member' && !$signedIn) {
            return redirect()->route('pixelvault.login')->with('status', 'Sign in to open your profile.');
        }

        if ($access === 'guest' && $signedIn) {
            return redirect()->route('pixelvault.profile');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}

