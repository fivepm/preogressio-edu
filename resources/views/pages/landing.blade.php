@extends('layouts.app', [
    'meta' => $landing['meta'],
    'brand' => $landing['brand'],
])

@section('content')
    <x-landing.navbar
        :brand="$landing['brand']"
        :navigation="$landing['navigation']"
        :wa-url="$waUrl()"
    />

    <main id="konten-utama">
        <x-landing.hero
            :brand="$landing['brand']"
            :hero="$landing['hero']"
            :wa-url="$waUrl()"
            :wa-url-builder="$waUrl"
        />

        <x-landing.skd-composition :skd="$landing['skd_composition']" />

        <x-landing.programs
            :programs="$landing['programs']"
            :wa-url="$waUrl"
        />

        <x-landing.learning-flow :flow="$landing['learning_flow']" />

        <!-- <x-landing.pricing
            :pricing="$landing['pricing']"
            :wa-url="$waUrl"
        /> -->

        <!-- <x-landing.mentors-testimonials :data="$landing['mentors_testimonials']" /> -->

        <x-landing.faq
            :faq="$landing['faq']"
            :wa-url="$waUrl()"
        />
    </main>

    <x-landing.footer-cta
        :brand="$landing['brand']"
        :contact="$landing['contact']"
        :navigation="$landing['navigation']"
        :cta="$landing['closing_cta']"
        :wa-url="$waUrl()"
    />
@endsection
