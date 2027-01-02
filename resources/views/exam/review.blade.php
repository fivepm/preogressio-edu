<x-user.layout
    title="Pembahasan Pengerjaan #{{ $attempt->number }}"
    description="Pembahasan lengkap TWK, TIU, TKP dan KEY MASTER."
    active="my-packages"
    max-width="max-w-7xl"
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
        'isMasterView' => false,
        'reviewRouteName' => 'exam.review',
    ])
</x-user.layout>
