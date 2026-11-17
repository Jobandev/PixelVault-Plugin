<?php namespace PixelVault\Publishing\Tests;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PixelVault\Publishing\Classes\MemberAuth;
use PixelVault\Publishing\Models\Image;
use PixelVault\Publishing\Models\Member;
use PixelVault\Publishing\Plugin;
use PixelVault\Publishing\Updates\AddMemberToImages;
use PixelVault\Publishing\Updates\CreateImagesTable;
use PixelVault\Publishing\Updates\CreateMembersTable;
use TestCase;

class ImageApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Image::flushEventListeners();

        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Image API tests require the isolated in-memory SQLite database.');
        }

        (new Plugin($this->app))->register();
        require dirname(__DIR__) . '/routes.php';
        $this->app['router']->getRoutes()->refreshNameLookups();

        (require base_path('modules/backend/database/migrations/2013_10_01_000001_Db_Backend_Users.php'))->up();
        (require base_path('modules/system/database/migrations/2013_10_01_000002_Db_System_Files.php'))->up();
        require_once dirname(__DIR__) . '/updates/create_members_table.php';
        require_once dirname(__DIR__) . '/updates/create_images_table.php';
        require_once dirname(__DIR__) . '/updates/add_member_to_images.php';
        (new CreateMembersTable)->up();
        (new CreateImagesTable)->up();
        (new AddMemberToImages)->up();

        $storage = Storage::fake('uploads');
        config(['filesystems.disks.uploads.root' => $storage->path('')]);
    }

    public function testGuestCanReadPublicGalleryButCannotAccessMemberOperations(): void
    {
        $this->get('/api/v1/images')->assertOk()->assertExactJson([
            'data' => [], 'meta' => ['page' => 1, 'per_page' => 24, 'has_more' => false],
        ]);
        $this->get('/api/v1/me')->assertUnauthorized()->assertJsonPath('message', 'Sign in to continue.');
        $this->get('/api/v1/me/images')->assertUnauthorized();
        $this->get('/api/v1/me/images/1')->assertUnauthorized();
        $this->get('/api/v1/me/images/1/file')->assertUnauthorized();
        $this->post('/api/v1/upload-token')->assertUnauthorized();
        $this->post('/api/v1/images')->assertUnauthorized();
        $this->patch('/api/v1/images/1')->assertUnauthorized();
        $this->delete('/api/v1/images/1')->assertUnauthorized();
        $this->get('/api/v1/images?page=-1')->assertUnprocessable()->assertJsonValidationErrors('page');
        $this->get('/api/v1/unknown')->assertNotFound()->assertJsonPath('message', 'API route not found.');
        $this->post('/api/v1/me')->assertStatus(405)->assertHeader('Allow', 'GET, HEAD');
    }

    public function testMemberPublishesEditsUnpublishesAndDeletesImage(): void
    {
        $member = $this->member('owner@example.test');
        MemberAuth::setUser($member);
        $this->get('/api/v1/me')->assertOk()->assertJsonPath('data.email', $member->email)
            ->assertJsonMissingPath('data.password')->assertJsonStructure(['data' => ['csrf_token']]);

        $token = $this->uploadToken();
        $created = $this->post('/api/v1/images', [
            'title' => 'Coast', 'description' => 'Dunes', 'filter' => 'sepia',
            'image' => UploadedFile::fake()->image('photo.png', 8, 8),
        ], ['Authorization' => 'Bearer ' . $token])->assertCreated()
            ->assertJsonPath('data.status', 'published')->assertJsonPath('data.author.id', $member->id)
            ->assertJsonMissingPath('data.author.email');
        $id = $created->json('data.id');
        $uri = '/api/v1/images/' . $id;
        $created->assertHeader('Location', $uri);
        $this->assertNotNull($created->json('data.published_at'));
        $this->get($uri)->assertOk()->assertJsonPath('data.title', 'Coast');
        $this->get($uri . '/file')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/api/v1/images')->assertJsonPath('data.0.id', $id);
        $this->get('/api/v1/me/images')->assertJsonPath('data.0.id', $id);
        $this->get('/api/v1/members/' . $member->id . '/images')->assertJsonPath('data.0.id', $id);

        $this->patchJson($uri, ['title' => 'Edited coast'])->assertOk()->assertJsonPath('data.title', 'Edited coast');
        $this->putJson($uri, ['title' => 'Private coast', 'filter' => 'original', 'status' => 'draft'])
            ->assertOk()->assertJsonPath('data.file_url', null)->assertJsonPath('data.published_at', null);
        $this->get($uri)->assertNotFound();
        $this->get($uri . '/file')->assertNotFound();
        $this->get('/api/v1/images')->assertJsonCount(0, 'data');
        $this->get('/api/v1/members/' . $member->id . '/images')->assertJsonCount(0, 'data');
        $this->get('/api/v1/me/images')->assertJsonPath('data.0.status', 'draft');
        $this->get('/api/v1/me/images/' . $id)->assertOk()->assertJsonPath('data.status', 'draft');
        $this->get('/api/v1/me/images/' . $id . '/file')->assertOk()->assertHeader('Content-Type', 'image/png');

        $diskPath = Image::findOrFail($id)->image_file->getDiskPath();
        $this->delete($uri)->assertNoContent();
        $this->assertDatabaseMissing('pixelvault_publishing_images', ['id' => $id]);
        $this->assertDatabaseMissing('system_files', ['attachment_id' => $id]);
        Storage::disk('uploads')->assertMissing($diskPath);
    }

    public function testUploadRejectsMissingTokenInvalidFieldsAndDisguisedContent(): void
    {
        MemberAuth::setUser($this->member('owner@example.test'));
        $this->post('/api/v1/images')->assertForbidden();
        $token = $this->uploadToken();
        $headers = ['Authorization' => 'Bearer ' . $token];
        $this->post('/api/v1/images', ['title' => '', 'description' => str_repeat('a', 3001), 'filter' => 'fake', 'member_id' => 7], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'description', 'filter', 'member_id', 'image']);
        $image = UploadedFile::fake()->createWithContent('photo.png', 'text pretending to be an image');
        $this->post('/api/v1/images', ['title' => 'Invalid', 'filter' => 'original', 'image' => $image], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('image_file');
        $oversize = UploadedFile::fake()->create('large.png', 2049, 'image/png');
        $this->post('/api/v1/images', ['title' => 'Large', 'filter' => 'original', 'image' => $oversize], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertDatabaseCount('pixelvault_publishing_images', 0);
        $this->assertDatabaseCount('system_files', 0);
        $this->travel(6)->minutes();
        $this->post('/api/v1/images', [], $headers)->assertForbidden();
    }

    public function testOtherMemberCannotMutateAnImageOrReuseUploadToken(): void
    {
        $owner = $this->member('owner@example.test');
        $other = $this->member('other@example.test');
        MemberAuth::setUser($owner);
        $token = $this->uploadToken();
        $result = $this->post('/api/v1/images', [
            'title' => 'Owned image', 'filter' => 'original', 'image' => UploadedFile::fake()->image('test.png'),
        ], ['Authorization' => 'Bearer ' . $token])->assertCreated();
        $id = $result->json('data.id');

        MemberAuth::setUser($other);
        $this->post('/api/v1/images', [], ['Authorization' => 'Bearer ' . $token])->assertForbidden();
        $this->get('/api/v1/me/images')->assertJsonCount(0, 'data');
        $this->get('/api/v1/members/' . $owner->id . '/images')->assertJsonPath('data.0.title', 'Owned image');
        $this->get('/api/v1/me/images/' . $id)->assertNotFound();
        $this->get('/api/v1/me/images/' . $id . '/file')->assertNotFound();
        $this->patchJson('/api/v1/images/' . $id, ['title' => 'Unauthorized'])->assertNotFound();
        $this->delete('/api/v1/images/' . $id)->assertNotFound();
        $this->assertDatabaseHas('pixelvault_publishing_images', ['id' => $id, 'title' => 'Owned image']);

        MemberAuth::setUser($owner);
        $this->delete('/api/v1/images/' . $id)->assertNoContent();
    }

    private function uploadToken(): string
    {
        $response = $this->post('/api/v1/upload-token')->assertOk()->assertJsonPath('data.expires_in', 300);
        $cookie = $response->getCookie(config('session.cookie'), false);
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue());

        return $response->json('data.token');
    }

    private function member(string $email): Member
    {
        return Member::create(['name' => 'Test member', 'email' => $email, 'password' => Hash::make('TestPassword12!')]);
    }
}

