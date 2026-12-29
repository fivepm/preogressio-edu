<x-auth.layout
    title="Ujian: {{ $packageName }}"
    description="Halaman ujian CAT Progressio Edu Solutions."
    max-width="max-w-5xl"
>
    <x-auth.card title="{{ $packageName }}" subtitle="Pengerjaan #{{ $attempt->number }}">
        <p class="text-sm text-slate-body">
            Ujian aktif dengan {{ count($questions) }} soal. Sisa waktu: <span class="tabular-nums">{{ $remainingSeconds }}</span> detik.
        </p>
    </x-auth.card>
</x-auth.layout>
