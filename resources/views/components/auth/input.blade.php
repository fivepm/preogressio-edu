@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'value' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
])

@php
    $inputId = $id ?? $name;
    $hasError = $errors->has($name);
    $resolvedValue = $type === 'password' ? '' : old($name, $value);
    $describedBy = [];
    if ($hint) {
        $describedBy[] = $inputId.'-hint';
    }
    if ($hasError) {
        $describedBy[] = $inputId.'-error';
    }
@endphp

<div class="space-y-1.5">
    <label for="{{ $inputId }}" class="block text-sm font-semibold text-navy-ink">
        {{ $label }}
        @if ($required)
            <span class="text-status-error-fg" aria-hidden="true">*</span>
        @endif
    </label>

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ $resolvedValue }}" @endif
        @required($required)
        @disabled($disabled)
        @if ($hasError) aria-invalid="true" @endif
        @if (count($describedBy) > 0) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
        {{ $attributes->class([
            'block min-h-11 w-full rounded-lg border bg-surface px-3.5 py-2.5 text-sm text-navy-ink placeholder:text-slate-muted transition-colors',
            'focus:border-navy focus:outline-none dark:focus:border-gold',
            'disabled:cursor-not-allowed disabled:bg-mist disabled:opacity-60',
            'border-status-error-border bg-status-error-bg/40' => $hasError,
            'border-line hover:border-navy/50 dark:hover:border-gold/60' => ! $hasError,
        ]) }}
    >

    @if ($hint)
        <p id="{{ $inputId }}-hint" class="text-xs leading-relaxed text-slate-muted">
            {{ $hint }}
        </p>
    @endif

    @error($name)
        <p id="{{ $inputId }}-error" role="alert" class="text-xs font-medium text-status-error-fg">
            {{ $message }}
        </p>
    @enderror
</div>
