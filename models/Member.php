<?php namespace PixelVault\Publishing\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use October\Rain\Database\Model;
use October\Rain\Database\Traits\Validation;
use October\Rain\Exception\ApplicationException;
use October\Rain\Exception\ValidationException;

class Member extends Model implements AuthenticatableContract
{
    use Authenticatable;
    use Validation;

    protected $table = 'pixelvault_publishing_members';
    protected $fillable = ['name', 'email', 'password', 'bio', 'new_password'];
    protected $hidden = ['password'];
    protected $newPassword;

    public $rules = [
        'name' => 'required|string|max:80',
        'email' => 'required|string|email|max:255|unique',
        'bio' => 'nullable|string|max:500',
    ];

    public function setNewPasswordAttribute($value): void
    {
        $this->newPassword = $value;
    }

    public function beforeValidate(): void
    {
        if (is_string($this->name)) {
            $this->name = trim($this->name);
        }
        if (is_string($this->email)) {
            $this->email = mb_strtolower(trim($this->email));
        }

        $password = $this->newPassword;
        if (($password === null || $password === '') && ($this->exists || $this->password)) {
            return;
        }

        $validator = Validator::make(['new_password' => $password], [
            'new_password' => ['bail', 'required', 'string', 'min:12', function ($attribute, $value, $fail) {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Use a password of up to 72 bytes without null characters.');
                }
            }],
        ], [], ['new_password' => 'password']);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $this->password = Hash::make($password);
        $this->newPassword = null;
    }

    public function beforeDelete(): void
    {
        if (Image::query()->where('member_id', $this->id)->exists()) {
            throw new ApplicationException('Delete this member’s images before deleting the account.');
        }
    }
}

