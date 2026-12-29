@props([
    'active' => 'dashboard',
])

@php
    $items = [
        [
            'key' => 'dashboard',
            'label' => 'Ringkasan',
            'href' => route('operator.dashboard'),
        ],
        [
            'key' => 'questions',
            'label' => 'Bank Soal',
            'href' => route('operator.questions.index'),
        ],
        [
            'key' => 'create',
            'label' => 'Tambah Soal',
            'href' => route('operator.questions.create'),
        ],
    ];
    if (\Illuminate\Support\Facades\Route::has('operator.questions.import.show')) {
        $items[] = [
            'key' => 'import',
            'label' => 'Import Excel',
            'href' => route('operator.questions.import.show'),
        ];
    }
@endphp

<nav aria-label="Navigasi panel operator" class="flex flex-wrap items-center gap-2 rounded-xl border border-line bg-card p-2">
    @foreach ($items as $item)
        @php($isActive = $active === $item['key'])
        <a
            href="{{ $item['href'] }}"
            @if ($isActive) aria-current="page" @endif
            class="inline-flex min-h-10 items-center rounded-lg px-4 py-2 text-sm font-semibold transition-colors {{ $isActive ? 'bg-navy text-white dark:bg-yellow dark:text-navy' : 'text-heading hover:bg-mist' }}"
        >
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
