@props(['name'])
<small class="auth-field-error" id="{{ $name }}-error" data-field-error="{{ $name }}" aria-live="polite">{{ $errors->first($name) }}</small>
