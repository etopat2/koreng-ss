@extends('layouts.public')
@section('title', 'Contact | '.setting('school.name', 'Koreng Secondary School'))
@section('description', 'Contact '.setting('school.name', 'Koreng Secondary School').' in Bukedea, Uganda.')
@section('content')
<section class="page-hero"><x-sun-rays class="page-rays"/><p class="eyebrow">{{ setting('school.name', 'Koreng Secondary School') }}</p><h1>Contact the school</h1></section>
<section class="public-page contact-grid">
    <div class="public-card"><h2>Visit or call</h2><p>{{ setting('school.address', 'Koreng Village, Koreng Parish, Kangole Sub-county, Bukedea District, Uganda') }}</p>
        @if (setting('school.phone'))<p><a href="tel:{{ setting('school.phone') }}">{{ setting('school.phone') }}</a></p>@endif
        @if (setting('school.email'))<p><a href="mailto:{{ setting('school.email') }}">{{ setting('school.email') }}</a></p>@endif
        <a href="https://maps.google.com/?q={{ urlencode(setting('school.address', 'Koreng Village, Bukedea District, Uganda')) }}">Open map directions</a>
        @if (setting('school.phone'))<p><a href="https://wa.me/{{ preg_replace('/\D+/', '', setting('school.phone')) }}">Chat with the school on WhatsApp</a></p>@endif
    </div>
    <form class="public-card enquiry-form" method="post" action="{{ route('public.contact.submit') }}">@csrf<h2>Send an enquiry</h2><p>Your message goes to the school office. Please do not include private student information.</p>
        @if (session('success'))<p class="form-success" role="status">{{ session('success') }}</p>@endif
        @if ($errors->any())<div class="form-errors" role="alert">Please check the details below.<ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <label>Your name<input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}"></label>
        <label>Email address<input name="email" type="email" maxlength="255" autocomplete="email" value="{{ old('email') }}"></label>
        <label>Phone number<input name="phone" type="tel" maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
        <label>What is your enquiry about?<input name="subject" required maxlength="160" value="{{ old('subject') }}"></label>
        <label>Your message<textarea name="message" required maxlength="5000" rows="5">{{ old('message') }}</textarea></label>
        <div class="honeypot" aria-hidden="true"><label>Leave this field empty<input name="website" tabindex="-1" autocomplete="off"></label></div><button class="primary-link" type="submit">Send enquiry</button>
    </form>
</section>
@endsection
