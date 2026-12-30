@props(['id', 'noun', 'fields', 'action' => null])
<x-modal :$id :title="'Create New '.$noun" :data-noun="$noun" :$action form>
    <div class="lk-form-row">
        @foreach ($fields as $name => $field)
            <label class="lk-field">
                <span class="lk-label">{{ $field['label'] }}{{ ($field['required'] ?? true) ? ' *' : '' }}</span>
                @if (isset($field['options']))
                    <select class="lk-input" name="{{ $name }}" data-value="{{ $name }}" @if ($field['createOnly'] ?? false) data-create-only @endif @required($field['required'] ?? true)>
                        @unless (array_is_list($field['options']) && $field['options'] !== [])
                            <option value="">Select…</option>
                        @endunless
                        @foreach ($field['options'] as $value => $option)
                            <option value="{{ array_is_list($field['options']) ? $option : $value }}">{{ $option }}</option>
                        @endforeach
                    </select>
                @elseif (($field['type'] ?? '') === 'password')
                    <span class="lk-password">
                        <input class="lk-input" name="{{ $name }}" data-value="{{ $name }}" type="password" aria-label="{{ $field['label'] }}" @required($field['required'] ?? true)>
                        <x-password-toggle />
                    </span>
                @else
                    <input class="lk-input" name="{{ $name }}" data-value="{{ $name }}" type="{{ $field['type'] ?? 'text' }}" @isset($field['value']) value="{{ $field['value'] }}" @endisset
                        @if (($field['type'] ?? '') === 'number') min="{{ $field['min'] ?? '0.01' }}" step="{{ $field['step'] ?? '0.01' }}" @endif @required($field['required'] ?? true)>
                @endif
            </label>
        @endforeach
    </div>
    {{ $slot }}
    <x-slot:footer>
        <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Close</button>
        <button class="lk-btn" type="submit">Save</button>
    </x-slot:footer>
</x-modal>
