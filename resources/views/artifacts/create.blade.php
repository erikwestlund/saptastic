<x-layout title="New artifact">
    <div class="guide stack">
        <a href="{{ route('artifacts.index') }}">← Library</a>
        <h1>New artifact</h1>
        <form class="stack" method="POST" action="{{ route('artifacts.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="grid">
                <label>Title
                    <input name="title" required maxlength="255" value="{{ old('title') }}" placeholder="Six-month blood pressure study">
                </label>
                <label>Type
                    <select name="kind" required>
                        @foreach (\App\Models\Artifact::KINDS as $key => $name)
                            <option value="{{ $key }}" @selected(old('kind') === $key)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            @include('artifacts.editor')
            <div class="row">
                <button type="submit" class="btn">Save artifact</button>
                <a class="btn secondary" href="{{ route('artifacts.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</x-layout>
