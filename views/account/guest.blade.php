@extends('pixelvault-account::layout')
@section('title', $registering ? 'Create account' : 'Sign in')
@section('content')
    <form class="account-form" action="{{ route($registering ? 'pixelvault.register' : 'pixelvault.login') }}" method="post">
        @csrf
        @if ($registering)
            <label for="name">Display name</label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="nickname" maxlength="80" required>
        @endif
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" maxlength="255" required>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="{{ $registering ? 'new-password' : 'current-password' }}"
            maxlength="72" @if ($registering) minlength="12" aria-describedby="password-hint" @endif required>
        @if ($registering)
            <small id="password-hint">Use at least 12 characters and at most 72 bytes.</small>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                autocomplete="new-password" minlength="12" maxlength="72" required>
        @endif
        <button type="submit">{{ $registering ? 'Create account' : 'Sign in' }}</button>
    </form>
@endsection

