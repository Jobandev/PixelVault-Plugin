<?php namespace PixelVault\Publishing;

use Backend\Facades\Backend;
use Backend\Facades\BackendAuth;
use Backend\Models\UserRole;
use Illuminate\Support\Facades\Event;
use October\Rain\Exception\ForbiddenException;
use PixelVault\Publishing\Models\Image;
use System\Classes\PluginBase;

class Plugin extends PluginBase
{
    public function pluginDetails()
    {
        return [
            'name' => 'PixelVault',
            'description' => 'Manage images and their publishing status.',
            'author' => 'PixelVault',
            'icon' => 'icon-camera',
        ];
    }

    public function register()
    {
        config([
            'auth.guards.pixelvault' => ['driver' => 'session', 'provider' => 'pixelvault_members'],
            'auth.providers.pixelvault_members' => [
                'driver' => 'eloquent',
                'model' => \PixelVault\Publishing\Models\Member::class,
            ],
        ]);
        $this->app->singleton('pixelvault.auth', fn ($app) => (new \Illuminate\Auth\AuthManager($app))->guard('pixelvault'));
        $this->loadViewsFrom(__DIR__ . '/views/account', 'pixelvault-account');
    }

    public function boot()
    {
        Event::listen('backend.files.get', function ($file) {
            if ($file->attachment_type === Image::class &&
                !BackendAuth::userHasAccess('pixelvault.publishing.manage_images')) {
                throw new ForbiddenException;
            }
        });
    }

    public function registerComponents()
    {
        return [\PixelVault\Publishing\Components\RequireMember::class => 'pixelvaultMember'];
    }

    public function registerPermissions()
    {
        return [
            'pixelvault.publishing.manage_members' => [
                'tab' => 'PixelVault',
                'label' => 'Create, edit, and delete public PixelVault members',
                'roles' => [UserRole::CODE_DEVELOPER],
            ],
            'pixelvault.publishing.manage_images' => [
                'tab' => 'PixelVault',
                'label' => 'Create, edit, and delete PixelVault images',
                'roles' => [UserRole::CODE_DEVELOPER],
            ],
        ];
    }

    public function registerNavigation()
    {
        return [
            'publishing' => [
                'label' => 'PixelVault',
                'url' => Backend::url('pixelvault/publishing/images'),
                'icon' => 'icon-camera',
                'permissions' => ['pixelvault.publishing.manage_images'],
                'order' => 150,
            ],
            'members' => [
                'label' => 'PixelVault Members',
                'url' => Backend::url('pixelvault/publishing/members'),
                'icon' => 'icon-users',
                'permissions' => ['pixelvault.publishing.manage_members'],
                'order' => 151,
            ],
        ];
    }
}

