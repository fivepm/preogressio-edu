@props([
    'active' => 'operators',
])

@php
    $items = [
        [
            'key' => 'operators',
            'label' => 'Operator Soal',
            'href' => route('admin.operators.index'),
        ],
        [
            'key' => 'packages',
            'label' => 'Paket Try Out',
            'href' => route('admin.packages.index'),
        ],
    ];
    if (\Illuminate\Support\Facades\Route::has('admin.transactions.index')) {
        $items[] = [
            'key' => 'transactions',
            'label' => 'Transaksi & Akses',
            'href' => route('admin.transactions.index'),
        ];
    }
@endphp

<nav aria-label="Navigasi panel admin" class="flex flex-wrap items-center gap-2 rounded-xl border border-line bg-card p-2">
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
