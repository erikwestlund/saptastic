<x-layout title="Sign in">
    <section class="intro">
        <div class="pitch">
            <div class="eyebrow">Statistical analysis plans</div>
            <h1>From clinical question<br>to <em>analysis plan.</em></h1>
            <p>Give your AI assistant a trial-specific workflow, statistical guidance and the papers you want it to cite.</p>
            <svg viewBox="0 0 500 128" aria-hidden="true">
                <defs><pattern id="dots" width="12" height="12" patternUnits="userSpaceOnUse"><circle cx="3" cy="3" r="1" fill="#86a69b" opacity=".5"/></pattern></defs>
                <rect width="500" height="128" fill="url(#dots)"/>
                <path d="M0 95C90 95 116 27 200 29S329 103 500 14V50C330 136 280 72 200 69S80 126 0 120Z" fill="#dfebbc" opacity=".85"/>
                <path d="M0 108C85 108 117 45 200 49S326 120 500 32" fill="none" stroke="#1b6859" stroke-width="2.5"/>
                <g fill="#195c51" stroke="#fff" stroke-width="2"><circle cx="80" cy="90" r="5"/><circle cx="200" cy="49" r="5"/><circle cx="352" cy="76" r="5"/><circle cx="457" cy="51" r="5"/></g>
            </svg>
        </div>
        <div class="card login">
            @if(request('step') === 'code' && session('challenge'))
                <h2>Check your email</h2>
                <p class="muted">If {{ session('challenge.email') }} has access, a six-digit code is on its way. It expires in 10 minutes.</p>
                <form class="stack" method="post" action="{{ route('verify') }}">
                    @csrf
                    <label>Sign-in code<input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" autofocus></label>
                    <button class="btn">Sign in →</button>
                    <a href="{{ route('login') }}">Request a new code</a>
                </form>
            @else
                <h2>Sign in</h2>
                <p class="muted">Use the email address associated with your research team.</p>
                <form class="stack" method="post" action="{{ route('send') }}">
                    @csrf
                    <label>Email address<input type="email" name="email" required autocomplete="email" placeholder="you@institution.edu" value="{{ old('email') }}"></label>
                    <button class="btn">Email me a sign-in code &nbsp; →</button>
                    <small class="muted">Access is by invitation only.</small>
                </form>
            @endif
        </div>
    </section>
</x-layout>
