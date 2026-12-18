<nav class="switcher library-tabs" aria-label="Library">
    <a href="{{ route('artifacts.index') }}" @if(request()->routeIs('artifacts.*')) aria-current="page" @endif>Artifacts</a>
    <a href="{{ route('publications.index') }}" @if(request()->routeIs('publications.*')) aria-current="page" @endif>Publications</a>
</nav>
