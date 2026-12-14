@extends('layouts.public')

@php
    $schoolName = setting('school.name', 'Koreng Secondary School');
    $schoolTagline = setting('brand.tagline', 'Unity Fosters Change');
    $schoolPlace = trim(implode(', ', array_filter([setting('school.village', 'Koreng Village'), setting('school.district', 'Bukedea District'), setting('school.country', 'Uganda')])));
    $figures = setting('website.home_figures', [
        ['value' => (string) setting('school.established_year', 2017), 'label' => 'Founded by the community'],
        ['value' => 'S1–S4', 'label' => 'Current learning levels'],
        ['value' => '3', 'label' => 'Sister parishes working together'],
    ]);
@endphp

@section('title', $schoolName.' | '.$schoolTagline)
@section('description', $schoolName.' in '.$schoolPlace.'. A community secondary school founded in '.setting('school.established_year', 2017).'.')

@section('content')
    @php($sectionOrder = array_flip(array_map('trim', explode(',', (string) setting('website.section_order', 'figures,story,values,events,news,vacancies,gallery,partners,cta')))))
    <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@'.'type' => 'School', 'name' => $schoolName, 'description' => $schoolTagline, 'url' => config('app.url'), 'logo' => asset('brand/koreng-crest-1600.png'), 'address' => ['@'.'type' => 'PostalAddress', 'streetAddress' => setting('school.address', 'Koreng Village, Koreng Parish, Kangole Sub-county'), 'addressLocality' => 'Bukedea', 'addressCountry' => 'UG']], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <section class="home-hero public-hero">
        <x-sun-rays class="hero-rays" />
        <div class="hero-copy"><p class="eyebrow">{{ $schoolPlace }} · Growing since {{ setting('school.established_year', 2017) }}</p>
            <h1><span>{{ setting('website.hero_heading', $schoolTagline) }}</span></h1>
            <p>{{ setting('website.hero_intro', 'A community school bringing secondary education closer to families in Bukedea.') }}</p>
            <a class="primary-link" href="/admissions">{{ setting('website.hero_primary_label', 'Ask about admission') }}</a> <a class="secondary-link" href="/about">{{ setting('website.hero_secondary_label', 'Meet the school') }}</a>
        </div>
        <figure class="arch-photo hero-photo">
            @if ($heroPhotoUrl)
                <img src="{{ $heroPhotoUrl }}" alt="{{ setting('website.hero_photo_alt', 'Koreng Secondary School') }}" fetchpriority="high" width="720" height="900">
            @else
                <div class="photo-placeholder" role="img" aria-label="School photo to be added"><x-brand-logo variant="crest" class="hero-crest" :alt="$schoolName.' crest'" /><span>Approved school photo coming soon</span></div>
            @endif
            <figcaption>{{ setting('website.hero_photo_caption', $schoolName.' · '.$schoolPlace) }}</figcaption>
        </figure>
    </section>
    @if (setting('website.show_figures', true))<section class="key-figures" style="order:{{ $sectionOrder['figures'] ?? 0 }}" aria-label="School at a glance">@foreach ($figures as $figure)<div><strong>{{ $figure['value'] ?? '' }}</strong><span>{{ $figure['label'] ?? '' }}</span></div>@endforeach</section>@endif
    @if (setting('website.show_story', true))<section class="home-section story-preview"><div><x-ribbon-title>Our story</x-ribbon-title><p>Koreng Secondary School began so children would not have to make long daily journeys to schools in neighbouring sub-counties. It grew through the work of families, local leaders and partners.</p><a class="text-link" href="/history">Read our history →</a></div><ol class="story-timeline" aria-label="Koreng school history">@foreach ($story as $chapter)<li><span class="timeline-dot" aria-hidden="true"></span><div><h3>{{ $chapter->heading }}</h3><p>{{ $chapter->body }}</p></div></li>@endforeach</ol></section>@endif
    @if (setting('website.show_values', true))<section class="home-section home-section-tint"><x-ribbon-title>Why Koreng</x-ribbon-title><div class="value-grid"><article><span class="value-number">01</span><h3>Learning close to home</h3><p>Built to make secondary education more reachable for local families.</p></article><article><span class="value-number">02</span><h3>Community at the heart</h3><p>Koreng, Kamailuk and Kadacar helped make the school possible.</p></article><article><span class="value-number">03</span><h3>Growing together</h3><p>Students, staff and families shape the school's next chapter.</p></article><article><span class="value-number">04</span><h3>Unity in action</h3><p>Our motto is a daily reminder: {{ $schoolTagline }}.</p></article></div></section>@endif
    @if (setting('website.show_events', true) && $events->isNotEmpty())<section class="home-section"><x-ribbon-title>Coming up</x-ribbon-title><div class="listing-grid">@foreach ($events->take(3) as $event)<article class="public-card event-card"><p class="eyebrow">{{ \Illuminate\Support\Carbon::parse($event->starts_on)->format('j M Y') }} · {{ $event->category ?? 'School event' }}</p><h3>{{ $event->name }}</h3>@if ($event->description)<p>{{ $event->description }}</p>@endif</article>@endforeach</div><p><a class="text-link" href="/events">See the school calendar →</a></p></section>@endif
    @if (setting('website.show_news', true) && $news->isNotEmpty())<section class="home-section"><x-ribbon-title>Latest news</x-ribbon-title><div class="listing-grid">@foreach ($news as $post)<article class="public-card"><p class="eyebrow">{{ optional($post->published_at)->format('j F Y') }}</p><h3><a href="{{ route('public.news.show', $post->slug) }}">{{ $post->title }}</a></h3><p>{{ $post->excerpt }}</p></article>@endforeach</div><p><a class="text-link" href="/news">All school news →</a></p></section>@endif
    @if (setting('website.show_vacancies', true) && $vacancies->isNotEmpty())<section class="home-section home-section-tint"><x-ribbon-title>Work with us</x-ribbon-title><div class="listing-grid">@foreach ($vacancies as $job)<article class="public-card"><h3><a href="{{ route('public.vacancies.show', $job->slug) }}">{{ $job->title }}</a></h3><p>{{ $job->description }}</p></article>@endforeach</div><p><a class="text-link" href="/vacancies">View vacancies →</a></p></section>@endif
    @if (setting('website.show_gallery', true))<section class="home-section gallery-teaser"><x-ribbon-title>Life at Koreng</x-ribbon-title><div class="photo-placeholder gallery-teaser-art" role="img" aria-label="Approved school photos will appear in the gallery"><x-sun-rays class="teaser-rays"/><x-brand-logo variant="crest" alt="" aria-hidden="true"/><span>Approved school photos will appear here.</span></div><p><a class="text-link" href="/gallery">Visit the school gallery →</a></p></section>@endif
    @if (setting('website.show_partners', true))<section class="home-section"><x-ribbon-title>Friends and partners</x-ribbon-title><div class="partner-list">@foreach ($partners as $partner)<article>@if ($partner->image_url)<img loading="lazy" src="{{ $partner->image_url }}" alt="{{ $partner->title }} logo">@endif<span>{{ $partner->title }}</span></article>@endforeach</div><p><a class="text-link" href="/friends-and-partners">Meet our partners →</a></p></section>@endif
    @if (setting('website.show_cta', true))<section class="cta-band"><h2>Be part of Koreng's story</h2><p>Ask about admissions, support a learner or get in touch with the school.</p><a class="light-link" href="/contact">Contact the school</a> <a class="light-link" href="/support-koreng">Support Koreng</a></section>@endif
@endsection
