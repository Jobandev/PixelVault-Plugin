<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | PixelVault</title>
    <link rel="stylesheet" href="{{ asset('plugins/pixelvault/publishing/assets/css/account.css') }}">
    <script src="{{ asset('plugins/pixelvault/publishing/assets/js/account.js') }}" defer></script>
</head>
<body class="@yield('account-page')">
    <header class="account-header">
        <div class="account-header-inner">
            <a class="brand" href="{{ url('/') }}">PixelVault</a>
            <nav aria-label="Account">
                <a class="nav-link" href="{{ url('/gallery') }}">Explore</a>
                <a class="nav-link" href="{{ url('/my-images/publish') }}">Upload image</a>
                @if (\PixelVault\Publishing\Classes\MemberAuth::check())
                    <a class="nav-link" href="{{ url('/my-images') }}">My images</a>
                    <a class="nav-link" href="{{ route('pixelvault.profile') }}">Profile</a>
                    <form action="{{ route('pixelvault.logout') }}" method="post">
                        @csrf
                        <button class="subtle" type="submit">Sign out</button>
                    </form>
                @else
                    <a class="nav-link" href="{{ route('pixelvault.login') }}">Sign in</a>
                    <a class="nav-link" href="{{ route('pixelvault.register') }}">Create account</a>
                @endif
            </nav>
        </div>
    </header>
    <main>
        <h1>@yield('title')</h1>
        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any() && trim($__env->yieldContent('account-page')) !== 'login-page')
            <ul class="errors" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>
</body>
</html>
