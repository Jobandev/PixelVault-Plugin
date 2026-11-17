<?php namespace PixelVault\Publishing\Components;

use Cms\Classes\ComponentBase;
use PixelVault\Publishing\Classes\MemberAuth;

class RequireMember extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'Require PixelVault member',
            'description' => 'Redirect guests to the PixelVault sign-in page.',
        ];
    }

    public function onRun()
    {
        if (!MemberAuth::check()) {
            return redirect()->route('pixelvault.login')->with('status', 'Sign in to manage your images.');
        }
    }
}

