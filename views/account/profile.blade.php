@extends('pixelvault-account::layout')
@section('title', 'Your profile')
@section('content')
    <p>Signed in as <strong>{{ $member->email }}</strong></p>
    <form class="account-form" action="{{ route('pixelvault.profile') }}" method="post">
        @csrf
        <label for="name">Display name</label>
        <input id="name" name="name" value="{{ old('name', $member->name) }}" autocomplete="nickname" maxlength="80" required>
        <label for="bio">Bio</label>
        <textarea id="bio" name="bio" maxlength="500" rows="5">{{ old('bio', $member->bio) }}</textarea>
        <button type="submit">Save profile</button>
    </form>
@endsection

