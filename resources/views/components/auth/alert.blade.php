@props([
    'type' => 'info',
])

@php
    $styles = match ($type) {
        'success' => 'border-status-success-border bg-status-success-bg text-status-success-fg',
        'error' => 'border-status-error-border bg-status-error-bg text-status-error-fg',
        default => 'border-line bg-mist text-navy-ink',
    };
    $role = $type === 'error' ? 'alert' : 'status';
@endphp

<div
    role="{{ $role }}"
    {{ $attributes->merge(['class' => "rounded-xl border px-4 py-3 text-sm leading-relaxed font-medium {$styles}"]) }}
>
    {{ $slot }}
</div>
