<?php namespace PixelVault\Publishing\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use October\Rain\Database\Model;

class Member extends Model implements AuthenticatableContract
{
    use Authenticatable;

    protected $table = 'pixelvault_publishing_members';
    protected $fillable = ['name', 'email', 'password', 'bio'];
    protected $hidden = ['password'];
}

