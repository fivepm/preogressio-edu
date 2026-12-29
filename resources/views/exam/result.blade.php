<x-auth.layout
    title="Hasil Ujian"
    description="Hasil pengerjaan try out SKD."
    max-width="max-w-4xl"
>
    <x-auth.card title="Hasil Pengerjaan #{{ $attempt->number }}" subtitle="{{ $pkgSnapshot['name'] ?? $attempt->package?->name }}">
        <p class="text-sm text-slate-body tabular-nums">
            Total Skor: {{ $attempt->score_total }} ({{ $attempt->passed ? 'LULUS' : 'TIDAK LULUS' }})
        </p>
    </x-auth.card>
</x-auth.layout>
