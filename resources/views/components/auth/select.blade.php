@props([
    'name',
    'label',
    'id' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'tone' => 'default',
])

@php
    $selectId = $id ?? $name;
    $hasError = $errors->has($name);
    $isNavy = $tone === 'navy';
    $describedBy = [];
    if ($hint) {
        $describedBy[] = $selectId.'-hint';
    }
    if ($hasError) {
        $describedBy[] = $selectId.'-error';
    }
@endphp

<div class="space-y-1.5">
    <label
        for="{{ $selectId }}"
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

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @required($required)
        @disabled($disabled)
        @if ($hasError) aria-invalid="true" @endif
        @if (count($describedBy) > 0) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
        {{ $attributes->class([
            'block min-h-11 w-full rounded-lg border bg-surface px-3.5 py-2.5 text-sm text-navy-ink transition-colors',
            'focus:border-gold focus:outline-none',
            'disabled:cursor-not-allowed disabled:bg-mist disabled:opacity-60',
            'border-status-error-border bg-status-error-bg/40' => $hasError && ! $isNavy,
            'border-status-error-border' => $hasError && $isNavy,
            'border-line hover:border-navy/50 dark:hover:border-gold/60' => ! $hasError && ! $isNavy,
            'border-white/25 hover:border-gold/70 dark:border-line' => ! $hasError && $isNavy,
        ]) }}
    >
        {{ $slot }}
    </select>

    @if ($hint)
        <p
            id="{{ $selectId }}-hint"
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
            id="{{ $selectId }}-error"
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
