<?php namespace PixelVault\Publishing\Controllers;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use PixelVault\Publishing\Classes\MemberAuth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PixelVault\Publishing\Models\Member;

class Account
{
    public function registrationForm(): View
    {
        return $this->guestForm(true);
    }

    public function loginForm(): View
    {
        return $this->guestForm(false);
    }

    private function guestForm(bool $registering): View
    {
        return view('pixelvault-account::guest', ['registering' => $registering]);
    }

    public function register(Request $request): JsonResponse|RedirectResponse
    {
        $this->normalizeEmail($request);
        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:80'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:pixelvault_publishing_members,email'],
                'password' => ['bail', 'required', 'string', 'min:12', 'confirmed', function ($attribute, $value, $fail) {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Use a password of up to 72 bytes.');
                    }
                }],
            ]);

            $member = Member::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
        } catch (UniqueConstraintViolationException) {
            $error = ValidationException::withMessages(['email' => 'This email is already registered.']);
            return $this->validationFailure($request, $error, 'pixelvault.register', ['name', 'email']);
        } catch (ValidationException $error) {
            return $this->validationFailure($request, $error, 'pixelvault.register', ['name', 'email']);
        }

        MemberAuth::login($member);
        $request->session()->regenerateToken();

        return redirect()->route('pixelvault.profile')->with('status', 'Your account was created.');
    }

    public function login(Request $request): JsonResponse|RedirectResponse
    {
        $this->normalizeEmail($request);

        try {
            $data = $request->validate([
                'email' => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string', 'max:72'],
            ]);

            if (strlen($data['password']) > 72 || str_contains($data['password'], "\0") ||
                !MemberAuth::attempt($data)) {
                throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
            }
        } catch (ValidationException $error) {
            return $this->validationFailure($request, $error, 'pixelvault.login', ['email']);
        }

        $request->session()->regenerateToken();

        return redirect()->route('pixelvault.profile')->with('status', 'You are signed in.');
    }

    public function profile(): View
    {
        return view('pixelvault-account::profile', ['member' => MemberAuth::user()]);
    }

    public function updateProfile(Request $request): JsonResponse|RedirectResponse
    {
        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:80'],
                'bio' => ['present', 'nullable', 'string', 'max:500'],
            ]);
        } catch (ValidationException $error) {
            return $this->validationFailure($request, $error, 'pixelvault.profile', ['name', 'bio']);
        }

        MemberAuth::user()->update($data);

        return redirect()->route('pixelvault.profile')->with('status', 'Your profile was updated.');
    }

    public function logout(Request $request): RedirectResponse
    {
        MemberAuth::logout();
        // Rotate the shared session while retaining the independent backend guard.
        $request->session()->regenerate(true);

        return redirect()->route('pixelvault.login')->with('status', 'You are signed out.');
    }

    private function validationFailure(
        Request $request,
        ValidationException $error,
        string $route,
        array $fields
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $error->getMessage(),
                'errors' => $error->errors(),
            ], $error->status);
        }

        return redirect()->route($route)
            ->withErrors($error->errors())
            ->withInput(array_filter($request->only($fields), 'is_string'));
    }

    private function normalizeEmail(Request $request): void
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }
    }
}
