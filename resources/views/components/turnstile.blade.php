@props([
    'field' => 'cf-turnstile-response',
    'theme' => 'auto',
    'tone' => 'default',
])

@php
    $siteKey = (string) config('progressio.turnstile.site_key', '');
    $isNavy = $tone === 'navy';
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    <div
        class="cf-turnstile"
        data-sitekey="{{ $siteKey }}"
        data-response-field-name="{{ $field }}"
        data-theme="{{ $theme }}"
    ></div>

    @error($field)
        <p
            role="alert"
            @class([
                'text-xs font-medium',
                'rounded-md border border-status-error-border bg-status-error-bg px-2.5 py-1 text-status-error-fg' => $isNavy,
                'text-status-error-fg' => ! $isNavy,
            ])
        >
            {{ $message }}
        </p>
    @enderror
</div>

@once
    @push('scripts')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpush
@endonce
