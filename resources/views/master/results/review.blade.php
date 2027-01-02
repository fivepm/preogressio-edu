@php
    $pkgName = (string) ($pkgSnapshot['name'] ?? $attempt->package?->name ?? 'Try Out SKD');
    $participantName = $attempt->user?->name ?? 'Peserta';
@endphp

<x-master.layout
    title="Jawaban Peserta: {{ $participantName }}"
    subtitle="{{ $pkgName }} · Pengerjaan #{{ $attempt->number }} · Semua jawaban benar, salah, ragu-ragu, dan kosong"
    description="Tinjauan lengkap seluruh jawaban peserta beserta kunci jawaban, poin TKP, waktu pengerjaan, pembahasan, dan KEY MASTER."
    active="results"
>
    @push('head')
        @vite(['resources/css/exam.css', 'resources/js/exam.js'])
    @endpush

    @include('exam.partials.review-content', [
        'attempt' => $attempt,
        'pkgSnapshot' => $pkgSnapshot,
        'reviewItems' => $reviewItems,
        'tabCounts' => $tabCounts,
        'savedHistory' => $savedHistory,
        'isMasterView' => true,
        'backUrl' => route('master.results.index', $attempt->package_id ? ['package_id' => $attempt->package_id] : []),
        'backLabel' => 'Kembali ke Hasil Peserta',
        'reviewRouteName' => 'master.results.review',
        'reportUrl' => route('master.results.report', $attempt),
    ])
</x-master.layout>
