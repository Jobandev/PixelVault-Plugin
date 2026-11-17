<?php namespace PixelVault\Publishing\Classes;

use Illuminate\Http\Request;

class UploadToken
{
    private const SESSION_KEY = 'pixelvault.image_upload';
    public const LIFETIME_SECONDS = 300;

    public function issue(Request $request): string
    {
        $token = bin2hex(random_bytes(32));
        $request->session()->put(self::SESSION_KEY, [
            'hash' => hash('sha256', $token),
            'member' => MemberAuth::id(),
            'session' => $request->session()->getId(),
            'expires_at' => now()->timestamp + self::LIFETIME_SECONDS,
        ]);

        return $token;
    }

    public function permits(Request $request): bool
    {
        $issued = $request->session()->get(self::SESSION_KEY);
        $token = $request->bearerToken();

        return $issued && $token && strlen($token) === 64
            && $issued['expires_at'] > now()->timestamp
            && $issued['member'] === MemberAuth::id()
            && hash_equals($issued['session'], $request->session()->getId())
            && hash_equals($issued['hash'], hash('sha256', $token));
    }
}

