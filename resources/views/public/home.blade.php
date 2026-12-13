@extends('layouts.public')

@php
    $schoolName = setting('school.name', 'Koreng Secondary School');
    $schoolTagline = setting('brand.tagline', 'Unity Fosters Change');
    $schoolPlace = trim(implode(', ', array_filter([setting('school.village', 'Koreng Village'), setting('school.district', 'Bukedea District'), setting('school.country', 'Uganda')])));
@endphp

@section('title', $schoolName.' | '.$schoolTagline)
@section('description', $schoolName.' in '.$schoolPlace.'. A community secondary school founded in '.setting('school.established_year', 2017).'.')

@section('content')
    <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@'.'type' => 'School', 'name' => $schoolName, 'description' => $schoolTagline, 'url' => config('app.url'), 'logo' => asset('brand/koreng-crest-1600.png'), 'address' => ['@'.'type' => 'PostalAddress', 'streetAddress' => setting('school.address', 'Koreng Village, Koreng Parish, Kangole Sub-county'), 'addressLocality' => 'Bukedea', 'addressCountry' => 'UG']], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <section class="home-hero public-hero">
        <x-sun-rays class="hero-rays" />
        <x-brand-logo variant="crest" class="hero-crest" :alt="$schoolName.' crest'" />
        <div class="hero-copy"><p class="eyebrow">{{ $schoolPlace }} · Growing since {{ setting('school.established_year', 2017) }}</p>
            <h1>{{ $schoolTagline }}</h1>
            <p>A community school bringing secondary education closer to families in Bukedea.</p>
            <a class="primary-link" href="/admissions">Ask about admission</a> <a class="secondary-link" href="/about">Meet the school</a>
        </div>
    </section>
    <section class="key-figures" aria-label="School at a glance"><div><strong>2017</strong><span>Founded by the community</span></div><div><strong>S.1–S.4</strong><span>Current learning levels</span></div><div><strong>3</strong><span>Sister parishes working together</span></div></section>
    <section class="home-section story-preview"><div><x-ribbon-title>Our story</x-ribbon-title><p>Koreng Secondary School began so children would not have to make long daily journeys to schools in neighbouring sub-counties. It grew through the work of families, local leaders and partners.</p><a class="text-link" href="/history">Read our history →</a></div><figure class="arch-photo photo-placeholder" aria-label="School photo placeholder"><div role="img" aria-label="School photo to be added">School photo to be added</div><figcaption>Koreng Secondary School · Photo pending</figcaption></figure></section>
    <section class="home-section home-section-tint"><x-ribbon-title>Why Koreng</x-ribbon-title><div class="value-grid"><article><h3>Learning close to home</h3><p>Built to make secondary education more reachable for local families.</p></article><article><h3>Community at the heart</h3><p>Koreng, Kamailuk and Kadacar helped make the school possible.</p></article><article><h3>Growing together</h3><p>Students, staff and families shape the school's next chapter.</p></article><article><h3>Unity in action</h3><p>Our motto is a daily reminder: {{ $schoolTagline }}.</p></article></div></section>
    @if ($news->isNotEmpty())<section class="home-section"><x-ribbon-title>Latest news</x-ribbon-title><div class="listing-grid">@foreach ($news as $post)<article class="public-card"><p class="eyebrow">{{ optional($post->published_at)->format('j F Y') }}</p><h3><a href="{{ route('public.news.show', $post->slug) }}">{{ $post->title }}</a></h3><p>{{ $post->excerpt }}</p></article>@endforeach</div><p><a class="text-link" href="/news">All school news →</a></p></section>@endif
    @if ($vacancies->isNotEmpty())<section class="home-section home-section-tint"><x-ribbon-title>Work with us</x-ribbon-title><div class="listing-grid">@foreach ($vacancies as $job)<article class="public-card"><h3><a href="{{ route('public.vacancies.show', $job->slug) }}">{{ $job->title }}</a></h3><p>{{ $job->description }}</p></article>@endforeach</div><p><a class="text-link" href="/vacancies">View vacancies →</a></p></section>@endif
    <section class="home-section gallery-teaser"><x-ribbon-title>Life at Koreng</x-ribbon-title><div class="photo-placeholder" role="img" aria-label="School photos to be added">Approved school photos will appear here.</div><p><a class="text-link" href="/gallery">Visit the school gallery →</a></p></section>
    <section class="home-section"><x-ribbon-title>Friends and partners</x-ribbon-title><div class="partner-list">@foreach ($partners as $partner)<span>{{ $partner->title }}</span>@endforeach</div><p><a class="text-link" href="/friends-and-partners">Meet our partners →</a></p></section>
    <section class="cta-band"><h2>Be part of Koreng's story</h2><p>Ask about admissions, support a learner or get in touch with the school.</p><a class="light-link" href="/contact">Contact the school</a> <a class="light-link" href="/support-koreng">Support Koreng</a></section>
@endsection
