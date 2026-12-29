@props([
    'field' => 'cf-turnstile-response',
])

@php
    $siteKey = (string) config('progressio.turnstile.site_key', '');
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    <div
        class="cf-turnstile"
        data-sitekey="{{ $siteKey }}"
        data-response-field-name="{{ $field }}"
        data-theme="auto"
    ></div>

    @error($field)
        <p role="alert" class="text-sm font-medium text-status-error-fg">
            {{ $message }}
        </p>
    @enderror
</div>

@once
    @push('scripts')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpush
@endonce
