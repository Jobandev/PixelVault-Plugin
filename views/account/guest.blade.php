@extends('pixelvault-account::layout')
@section('title', $registering ? 'Create account' : 'Sign in')
@if (!$registering)
    @section('account-page', 'login-page')
@endif
@section('content')
    @unless ($registering)
        <p class="login-intro">Sign in to publish photographs and manage your gallery.</p>
    @endunless
    <form class="account-form" action="{{ route($registering ? 'pixelvault.register' : 'pixelvault.login') }}"
        method="post" @unless ($registering) data-login-form @endunless>
        @csrf
        @if ($registering)
            <label for="name">Display name</label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="nickname" maxlength="80" required>
        @endif
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" maxlength="255"
            @if (!$registering && $errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif required>
        @unless ($registering)
            @error('email') <p class="login-field-error" id="email-error" role="alert">{{ $message }}</p> @enderror
        @endunless

        <label for="password">Password</label>
        @unless ($registering) <div class="login-password"> @endunless
        <input id="password" name="password" type="password" autocomplete="{{ $registering ? 'new-password' : 'current-password' }}"
            maxlength="72" @if ($registering) minlength="12" aria-describedby="password-hint"
            @elseif ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif required>
        @unless ($registering)
            <button type="button" class="login-toggle" aria-controls="password" data-password-toggle hidden>Show password</button>
            </div>
            @error('password') <p class="login-field-error" id="password-error" role="alert">{{ $message }}</p> @enderror
        @endunless
        @if ($registering)
            <small id="password-hint">Use at least 12 characters and at most 72 bytes.</small>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                autocomplete="new-password" minlength="12" maxlength="72" required>
        @endif
        <button type="submit" @unless ($registering) data-login-submit @endunless>{{ $registering ? 'Create account' : 'Sign in' }}</button>
        @unless ($registering)
            <p class="login-register">New to PixelVault? <a href="{{ route('pixelvault.register') }}">Create an account</a></p>
        @endunless
    </form>
@endsection
