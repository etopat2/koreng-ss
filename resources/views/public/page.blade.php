@extends('layouts.public')
@section('title', $page->title.' | '.setting('school.name', 'Koreng Secondary School'))
@section('description', $page->meta_description ?? $page->title)
@section('content')
    <section class="page-hero"><x-sun-rays class="page-rays"/><p class="eyebrow">{{ setting('school.name', 'Koreng Secondary School') }}</p><h1>{{ $page->title }}</h1></section>
    <div class="public-page">@foreach ($blocks as $block)<section class="public-card page-block"><x-ribbon-title>{{ $block->heading }}</x-ribbon-title><p>{{ $block->body }}</p></section>@endforeach
        @isset($partners)<div class="partner-list">@foreach ($partners as $partner)<article class="public-card"><h2>{{ $partner->title }}</h2><p>{{ $partner->description }}</p></article>@endforeach</div>@endisset
        @isset($subjects)<section class="public-card"><h2>Subjects</h2>@if (count($subjects))<ul class="open-book-list">@foreach ($subjects as $subject)<li>{{ $subject->name }} <span>({{ ucfirst($subject->type) }})</span></li>@endforeach</ul>@else<p>The current subject list is being confirmed by the school.</p>@endif</section>@endisset
        @isset($houses)<section class="public-card"><h2>Houses</h2>@if (count($houses))<ul class="open-book-list">@foreach ($houses as $house)<li>{{ $house->name === 'House 1' ? 'House name to be confirmed' : $house->name }}@if ($house->motto) — {{ $house->motto }}@endif</li>@endforeach</ul>@else<p>House details are being confirmed by the school.</p>@endif</section>@endisset
        @isset($clubs)<section class="public-card"><h2>Clubs and societies</h2>@if (count($clubs))<ul class="open-book-list">@foreach ($clubs as $club)<li>{{ $club->name === 'School Club' ? 'Club name to be confirmed' : $club->name }}@if ($club->meeting_day) — {{ $club->meeting_day }}@endif</li>@endforeach</ul>@else<p>Club details are being confirmed by the school.</p>@endif</section>@endisset
        @if ($page->slug === 'about')<p><a href="/history">Explore our history →</a></p>@endif
    </div>
@endsection
