<?php namespace PixelVault\Publishing\Tests;

use Illuminate\Support\Facades\Hash;
use PixelVault\Publishing\Classes\MemberAuth;
use PixelVault\Publishing\Models\Member;
use PixelVault\Publishing\Plugin;
use PixelVault\Publishing\Updates\CreateMembersTable;
use TestCase;

class AccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Account tests require the isolated in-memory SQLite database.');
        }

        (new Plugin($this->app))->register();
        require dirname(__DIR__) . '/routes.php';
        $this->app['router']->getRoutes()->refreshNameLookups();
        require_once dirname(__DIR__) . '/updates/create_members_table.php';
        (new CreateMembersTable)->up();
    }

    public function testRegistrationNormalizesEmailAndSignsInWithHashedPassword(): void
    {
        $this->get('/account/register')->assertOk()->assertSee('Confirm password')
            ->assertSee('Use at least 12 characters.')->assertSee('minlength="12"', false);
        $this->post('/account/register', array_replace($this->registration(), [
            'password' => 'TestPassword', 'password_confirmation' => 'TestPassword',
        ]))->assertRedirect('/account/profile');

        $member = Member::where('email', 'member@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('TestPassword', $member->password));
        $this->assertSame($member->id, MemberAuth::id());
        $this->get('/account/profile')->assertOk()->assertSee('Your account was created.')
            ->assertSee('member@example.test')->assertSee('Sign out')->assertDontSee($member->password);
        $this->get('/account/login')->assertRedirect('/account/profile');
    }

    public function testRegistrationRejectsInvalidInputAndDuplicateEmail(): void
    {
        $this->from('/account/register')->post('/account/register', [
            'name' => '', 'email' => 'invalid', 'password' => 'short', 'password_confirmation' => 'different',
        ])->assertRedirect('/account/register')->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertSame(0, Member::count());

        $this->member();
        $this->post('/account/register', $this->registration())->assertSessionHasErrors('email');
        $this->assertSame(1, Member::count());
        $this->assertFalse(MemberAuth::check());
    }

    public function testRegistrationRejectsShortArrayAndOverlongBytePasswords(): void
    {
        foreach (['ShortPass11', ['invalid'], str_repeat("\u{00E9}", 37)] as $value) {
            $data = $this->registration();
            $data['password'] = $value;
            $data['password_confirmation'] = $value;
            $this->from('/account/register')->post('/account/register', $data)
                ->assertRedirect('/account/register')->assertSessionHasErrors('password');
        }

        $this->assertSame(0, Member::count());
    }

    public function testLoginFormHasCsrfAccessibleControlsAndRequiredValidation(): void
    {
        $this->get('/account/login')->assertOk()->assertSee('login-page')
            ->assertSee('name="_token"', false)->assertSee('autocomplete="current-password"', false)
            ->assertSee('aria-controls="password"', false)->assertSee('Create an account');
        $this->from('/account/login')->post('/account/login', [])
            ->assertRedirect('/account/login')->assertSessionHasErrors(['email', 'password']);
        $this->get('/account/login')->assertSee('aria-describedby="email-error"', false)
            ->assertSee('aria-describedby="password-error"', false);
        $this->assertFalse(MemberAuth::check());
    }

    public function testInvalidAccountFieldsAreReturnedWithoutFlashingArraysOrPasswords(): void
    {
        $this->post('/account/register', [
            'name' => ['invalid'], 'email' => 'bad email', 'password' => 'do-not-flash',
        ])->assertRedirect('/account/register')->assertSessionHasErrors(['name', 'email', 'password'])
            ->assertSessionMissing('_old_input.name')->assertSessionMissing('_old_input.password');
        $this->get('/account/register')->assertOk()->assertDontSee('do-not-flash');

        $this->postJson('/account/login', ['email' => 'nobody@example.test', 'password' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function testLoginIsRateLimited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/account/login', [])->assertUnprocessable();
        }

        $this->postJson('/account/login', [])->assertStatus(429);
        $this->assertFalse(MemberAuth::check());
    }

    public function testLoginRejectsWrongPasswordThenLogsInAndOut(): void
    {
        $member = $this->member();
        $this->from('/account/login')->post('/account/login', [
            'email' => $member->email, 'password' => 'wrong-password',
        ])->assertRedirect('/account/login')->assertSessionHasErrors('email')
            ->assertSessionMissing('_old_input.password');
        $this->assertFalse(MemberAuth::check());

        $this->post('/account/login', [
            'email' => $member->email, 'password' => 'TestPassword12!',
        ])->assertRedirect('/account/profile');
        $this->assertSame($member->id, MemberAuth::id());
        $this->post('/account/logout')->assertRedirect('/account/login');
        $this->assertFalse(MemberAuth::check());
        $this->get('/account/profile')->assertRedirect('/account/login');
    }

    public function testProfileValidatesAndUpdatesOnlyTheAuthenticatedMember(): void
    {
        $member = $this->member();
        $other = $this->member('other@example.test');
        MemberAuth::setUser($member);

        $this->from('/account/profile')->post('/account/profile', [
            'name' => '', 'bio' => str_repeat('a', 501),
        ])->assertRedirect('/account/profile')->assertSessionHasErrors(['name', 'bio']);

        $this->post('/account/profile', [
            'id' => $other->id, 'name' => 'Updated profile', 'bio' => '<b>Photographer</b>', 'email' => $other->email,
        ])->assertRedirect('/account/profile');
        $this->assertSame('Updated profile', $member->fresh()->name);
        $this->assertSame('member@example.test', $member->fresh()->email);
        $this->assertSame('Test member', $other->fresh()->name);
        $this->get('/account/profile')->assertOk()->assertSee('Your profile was updated.')
            ->assertSee('&lt;b&gt;Photographer&lt;/b&gt;', false)->assertDontSee('<b>Photographer</b>', false);
    }

    public function testGuestCannotViewOrChangeProfile(): void
    {
        $member = $this->member();
        $this->get('/account/profile')->assertRedirect('/account/login');
        $this->post('/account/profile', ['id' => $member->id, 'name' => 'Changed', 'bio' => ''])
            ->assertRedirect('/account/login');
        $this->assertSame('Test member', $member->fresh()->name);
    }

    private function registration(): array
    {
        return [
            'name' => 'Test member', 'email' => ' MEMBER@Example.Test ',
            'password' => 'TestPassword12!', 'password_confirmation' => 'TestPassword12!',
        ];
    }

    private function member(string $email = 'member@example.test'): Member
    {
        return Member::create(['name' => 'Test member', 'email' => $email, 'password' => Hash::make('TestPassword12!')]);
    }
}
