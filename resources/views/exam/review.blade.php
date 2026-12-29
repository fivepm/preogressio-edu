<x-auth.layout
    title="Pembahasan Ujian"
    description="Pembahasan soal dan KEY MASTER."
    max-width="max-w-5xl"
>
    <x-auth.card title="Pembahasan Pengerjaan #{{ $attempt->number }}" subtitle="{{ $pkgSnapshot['name'] ?? $attempt->package?->name }}">
        <p class="text-sm text-slate-body">Pembahasan untuk pengerjaan #{{ $attempt->number }}.</p>
    </x-auth.card>
</x-auth.layout>
