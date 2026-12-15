@props(['name', 'label', 'help' => null, 'newPassword' => false])
@php
    $minimum = \App\Support\PasswordRules::MIN_LENGTH;
    if ($newPassword) $help = __('auth.password_requirements', ['min' => $minimum]);
    $helpId = $help ? $name.'-help' : null;
    $description = trim(implode(' ', array_filter([$attributes->get('aria-describedby'), $helpId, $name.'-error'])));
@endphp
<label class="field">
    <span>{{ $label }}</span>
    <input name="{{ $name }}" aria-describedby="{{ $description }}" @if($errors->has($name)) aria-invalid="true" @endif @if($newPassword) minlength="{{ $minimum }}" @endif {{ $attributes->except('aria-describedby') }}>
    @if ($help)<small id="{{ $helpId }}">{{ $help }}</small>@endif
    <x-auth-field-error :name="$name" />
</label>
