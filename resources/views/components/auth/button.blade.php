@props([
    'type' => 'submit',
    'variant' => 'primary',
    'loadingText' => 'Memproses...',
    'fullWidth' => true,
    'disabled' => false,
])

@php
    $variantClasses = match ($variant) {
        'yellow' => 'bg-yellow font-bold text-navy hover:bg-gold-deep',
        'secondary' => 'border border-line bg-transparent text-heading hover:bg-mist',
        'secondary-navy' => 'border border-white/30 bg-transparent text-white hover:bg-white/10',
        'danger' => 'border border-status-error-border bg-status-error-bg text-status-error-fg hover:opacity-90',
        default => 'bg-navy text-white hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep',
    };
@endphp

<button
    type="{{ $type }}"
    @disabled($disabled)
    @if ($type === 'submit') data-submit-button data-loading-text="{{ $loadingText }}" @endif
    {{ $attributes->class([
        'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-5 py-2.5 text-sm font-semibold transition-colors active:translate-y-px',
        'disabled:cursor-not-allowed disabled:opacity-60 disabled:active:translate-y-0',
        'w-full' => $fullWidth,
        $variantClasses,
    ]) }}
>
    <svg
        data-button-spinner
        class="hidden h-4 w-4 animate-spin"
        viewBox="0 0 24 24"
        fill="none"
        aria-hidden="true"
    >
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path>
    </svg>
    <span data-button-label>{{ $slot }}</span>
</button>
