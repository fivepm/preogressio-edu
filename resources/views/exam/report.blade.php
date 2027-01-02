@php
    $pkgName = (string) ($report['package']['name'] ?? $attempt->package?->name ?? 'Try Out SKD');
@endphp

<x-user.layout
    title="Report Pengerjaan #1: {{ $pkgName }}"
    description="Report lengkap skor SKD, akurasi sub materi, statistik waktu per soal, tren skor, dan rekomendasi belajar."
    active="my-packages"
    max-width="max-w-6xl"
>
    @include('exam.partials.report-content', [
        'attempt' => $attempt,
        'report' => $report,
        'scoreTrend' => $scoreTrend,
        'isMasterView' => false,
        'reviewRouteName' => 'exam.review',
        'reportRouteName' => 'exam.report',
    ])
</x-user.layout>
