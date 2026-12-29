@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'value' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'tone' => 'default',
])

@php
    $inputId = $id ?? $name;
    $hasError = $errors->has($name);
    $isPassword = $type === 'password';
    $isNavy = $tone === 'navy';
    $resolvedValue = $isPassword ? '' : old($name, $value);
    $describedBy = [];
    if ($hint) {
        $describedBy[] = $inputId.'-hint';
    }
    if ($hasError) {
        $describedBy[] = $inputId.'-error';
    }
@endphp

<div class="space-y-1.5">
    <label
        for="{{ $inputId }}"
        @class([
            'block text-sm font-semibold',
            'text-white/95' => $isNavy,
            'text-navy-ink' => ! $isNavy,
        ])
    >
        {{ $label }}
        @if ($required)
            <span @class(['text-yellow' => $isNavy, 'text-status-error-fg' => ! $isNavy]) aria-hidden="true">*</span>
        @endif
    </label>

    <div class="relative">
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if (! $isPassword) value="{{ $resolvedValue }}" @endif
            @required($required)
            @disabled($disabled)
            @if ($hasError) aria-invalid="true" @endif
            @if (count($describedBy) > 0) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
            {{ $attributes->class([
                'block min-h-11 w-full rounded-lg border px-3.5 py-2.5 text-sm transition-colors',
                'pr-12' => $isPassword,
                'bg-surface text-navy-ink placeholder:text-slate-muted',
                'focus:border-gold focus:outline-none',
                'disabled:cursor-not-allowed disabled:bg-mist disabled:opacity-60',
                'border-status-error-border bg-status-error-bg/40' => $hasError && ! $isNavy,
                'border-status-error-border' => $hasError && $isNavy,
                'border-line hover:border-navy/50 dark:hover:border-gold/60' => ! $hasError && ! $isNavy,
                'border-white/25 hover:border-gold/70 dark:border-line' => ! $hasError && $isNavy,
            ]) }}
        >

        @if ($isPassword)
            <button
                type="button"
                data-password-toggle="{{ $inputId }}"
                aria-label="Tampilkan password"
                aria-pressed="false"
                class="absolute inset-y-0 right-1 my-auto inline-flex h-9 w-9 items-center justify-center rounded-md text-slate-muted transition-colors hover:bg-mist hover:text-navy-ink"
            >
                <svg data-eye-icon="show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
                <svg data-eye-icon="hide" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.58 10.58a2 2 0 1 0 2.83 2.83"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.09A10.94 10.94 0 0 1 12 5c6.5 0 10 7 10 7a18.2 18.2 0 0 1-3.17 4.28"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.61 6.61A18.3 18.3 0 0 0 2 12s3.5 7 10 7a10.8 10.8 0 0 0 4.39-.93"/>
                </svg>
            </button>
        @endif
    </div>

    @if ($hint)
        <p
            id="{{ $inputId }}-hint"
            @class([
                'text-xs leading-relaxed',
                'text-white/75' => $isNavy,
                'text-slate-muted' => ! $isNavy,
            ])
        >
            {{ $hint }}
        </p>
    @endif

    @error($name)
        <p
            id="{{ $inputId }}-error"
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
