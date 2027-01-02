@php
    $pkgName = (string) ($report['package']['name'] ?? $attempt->package?->name ?? 'Try Out SKD');
    $participantName = $attempt->user?->name ?? 'Peserta';
@endphp

<x-master.layout
    title="Report Peserta: {{ $participantName }}"
    subtitle="{{ $pkgName }} · Pengerjaan #{{ $attempt->number }}"
    description="Report lengkap skor SKD, akurasi sub materi, statistik waktu per soal, tren skor, dan rekomendasi belajar peserta."
    active="results"
>
    @include('exam.partials.report-content', [
        'attempt' => $attempt,
        'report' => $report,
        'scoreTrend' => $scoreTrend,
        'isMasterView' => true,
        'backUrl' => route('master.results.index', $attempt->package_id ? ['package_id' => $attempt->package_id] : []),
        'backLabel' => 'Kembali ke Hasil Peserta',
        'reviewRouteName' => 'master.results.review',
        'reportRouteName' => 'master.results.report',
    ])
</x-master.layout>
