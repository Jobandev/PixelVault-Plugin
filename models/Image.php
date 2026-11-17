<?php namespace PixelVault\Publishing\Models;

use Backend\Models\User;
use October\Rain\Database\Model;
use October\Rain\Database\Traits\Validation;

class Image extends Model
{
    use Validation;

    public const FILTERS = [
        'original' => 'Original',
        'grayscale' => 'Grayscale',
        'sepia' => 'Sepia',
        'contrast' => 'High contrast',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'published' => 'Published',
    ];

    protected $table = 'pixelvault_publishing_images';
    protected $fillable = ['owner_id', 'title', 'description', 'filter', 'status'];
    protected $casts = ['published_at' => 'datetime'];
    public $attributes = ['filter' => 'original', 'status' => 'draft'];

    public $belongsTo = [
        'owner' => [User::class, 'key' => 'owner_id'],
        'member' => [Member::class, 'key' => 'member_id'],
    ];

    public $attachOne = [
        'image_file' => [ImageFile::class, 'public' => false, 'delete' => true],
    ];

    public $rules = [
        'owner_id' => 'required_without:member_id|nullable|integer|prohibits:member_id|exists:backend_users,id,deleted_at,NULL',
        'member_id' => 'nullable|integer|exists:pixelvault_publishing_members,id',
        'title' => 'required|string|max:150',
        'description' => 'nullable|string|max:3000',
        'filter' => 'required|in:original,grayscale,sepia,contrast',
        'status' => 'required|in:draft,published',
        'image_file' => 'required',
    ];

    public function beforeValidate()
    {
        if (is_string($this->title)) {
            $this->title = trim($this->title);
        }
    }

    public function beforeSave()
    {
        if ($this->status === 'draft') {
            $this->published_at = null;
        } elseif (!$this->published_at) {
            $this->published_at = now();
        }
    }

    public function getFilterOptions(): array
    {
        return self::FILTERS;
    }

    public function getStatusOptions(): array
    {
        return self::STATUSES;
    }

    public function getOwnerIdOptions(): array
    {
        return User::query()->orderBy('login')->pluck('login', 'id')->all();
    }
}

