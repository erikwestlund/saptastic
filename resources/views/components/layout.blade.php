@props(['title'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ $title }} · Saptastic</title>
    <link rel="icon" href="/mark.svg">
    <link rel="stylesheet" href="/app.css?v={{ filemtime(public_path('app.css')) }}">
</head>
<body>
<header class="mast">
    <div class="wrap bar">
        <a class="brand" href="{{ auth()->check() ? route('dashboard') : route('login') }}"><img src="/mark.svg" width="34" height="34" alt="">Saptastic</a>
        @auth
        <nav>
            @foreach (['dashboard'=>'Overview', 'skills'=>'Skills', 'guidelines'=>'Guidance', 'publications'=>'Publications', 'connections'=>'Connect'] as $key=>$label)
                <a href="{{ route($key === 'dashboard' ? $key : $key.'.index') }}" @if(request()->routeIs($key, $key.'.*')) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="plain">Sign out</button></form>
        @else
        <span class="edition">Research preview</span>
        @endauth
    </div>
</header>
<main class="wrap">
    @if (session('status'))<div role="status" class="notice">{{ session('status') }}</div>@endif
    @if ($errors->any())<div role="alert" class="notice error">{{ $errors->first() }}</div>@endif
    {{ $slot }}
</main>
<footer class="wrap">Saptastic &nbsp; / &nbsp; Research preview &nbsp; · &nbsp; Use public literature only. All drafts require statistical review.</footer>
</body>
</html>
