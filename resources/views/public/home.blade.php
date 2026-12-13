@extends('layouts.public')

@php
    $schoolName = setting('school.name', 'Koreng Secondary School');
    $schoolTagline = setting('brand.tagline', 'Unity Fosters Change');
@endphp

@section('title', $schoolName.' | '.$schoolTagline)

@section('header')
    <header class="site-header">
        <a href="/" aria-label="{{ $schoolName }} home"><x-brand-logo variant="horizontal" :alt="$schoolName" class="site-logo" /></a>
        <nav aria-label="Main navigation" class="site-nav">
            <a href="#about">About</a>
            <a href="#learning">Academics</a>
            <a href="#contact">Contact</a>
        </nav>
    </header>
@endsection

@section('content')
    <section class="home-hero">
        <x-sun-rays class="hero-rays" />
        <x-brand-logo variant="crest" class="hero-crest" />
        <div class="hero-copy">
            <p class="eyebrow">Bukedea, Uganda</p>
            <h1>{{ $schoolTagline }}</h1>
            <p>A community school helping every learner grow with confidence and purpose.</p>
            <a class="primary-link" href="#about">Meet Koreng</a>
        </div>
    </section>
    <section id="about" class="home-section">
        <x-ribbon-title>Our school</x-ribbon-title>
        <p>Koreng Secondary School is proud to learn and grow with the families of Bukedea.</p>
    </section>
    <section id="learning" class="home-section home-section-tint">
        <x-ribbon-title>Learning together</x-ribbon-title>
        <p>Strong foundations, caring teachers and a bright future for every learner.</p>
    </section>
@endsection

@section('footer')
    <footer id="contact" class="site-footer">
        <x-brand-logo variant="mark" class="footer-mark" />
        <span>{{ $schoolName }} · {{ setting('school.district', 'Bukedea District') }}, Uganda</span>
        <span>{{ $schoolTagline }}</span>
    </footer>
@endsection
