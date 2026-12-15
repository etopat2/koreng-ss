@extends('layouts.public')
@section('title', 'Check an application | '.setting('school.name', 'Koreng Secondary School'))
@section('content')
<section class="page-hero"><p class="eyebrow">Admissions</p><h1>Check an application</h1><p>Use the application number and guardian phone number from your acknowledgement.</p></section>
<main class="public-page"><form class="public-card" data-admission-track><label>Application number<input name="application_no" required autocomplete="off"></label><label>Guardian phone number<input name="phone" type="tel" required autocomplete="tel"></label><button class="primary-link">Check status</button><p data-status role="status" aria-live="polite"></p><a href="/apply">Start a new application</a></form></main>
@vite('resources/js/public/admissions.ts')
@endsection
