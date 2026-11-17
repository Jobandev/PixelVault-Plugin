<?php namespace PixelVault\Publishing\Classes;

use Illuminate\Support\Facades\Facade;

class MemberAuth extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'pixelvault.auth';
    }
}
