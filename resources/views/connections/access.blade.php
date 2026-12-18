<label>Artifact access
    <select name="access" @isset($formId) form="{{ $formId }}" @endisset>
        @foreach (['none'=>'No access', 'read'=>'Read only', 'write'=>'Read and save'] as $value => $label)
            <option value="{{ $value }}" @selected($access === $value)>{{ $label }}</option>
        @endforeach
    </select>
</label>
