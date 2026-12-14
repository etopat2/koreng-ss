@extends('layouts.public')
@section('title', $item->title.' | '.setting('school.name', 'Koreng Secondary School'))
@section('description', $item->excerpt ?? $item->description ?? $item->title)
@section('content')
<article class="public-page detail-page">
    <p class="eyebrow">{{ $type === 'news' ? optional($item->published_at)->format('j F Y') : 'Vacancy' }}</p>
    <h1>{{ $item->title }}</h1>
    @if ($type === 'vacancies')
        <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@'.'type' => 'JobPosting', 'title' => $item->title, 'description' => $item->description, 'datePosted' => $item->created_at, 'validThrough' => $item->closes_at, 'hiringOrganization' => ['@'.'type' => 'Organization', 'name' => setting('school.name', 'Koreng Secondary School'), 'sameAs' => config('app.url')]], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
    @if ($type === 'news' && $item->public_cover_url)
        <img class="detail-cover" src="{{ $item->public_cover_url }}" @if ($item->cover_consent_public && \Illuminate\Support\Str::isUlid((string) $item->cover_media)) srcset="{{ route('public.media.image', ['id' => $item->cover_media, 'width' => 480]) }} 480w, {{ route('public.media.image', ['id' => $item->cover_media, 'width' => 960]) }} 960w" @endif sizes="(max-width: 700px) 100vw, 850px" width="1200" height="750" fetchpriority="high" alt="{{ $item->title }}">
    @endif
    <p>{{ $item->excerpt ?? $item->description }}</p>
    <div class="detail-body">{{ $item->body ?? '' }}</div>
    @if ($type === 'vacancies')
        @php($vacancyData = is_string($item->data ?? null) ? json_decode($item->data, true) : (array) ($item->data ?? []))
        @foreach (['department' => 'Department', 'subjects' => 'Subjects', 'qualifications' => 'Qualifications', 'duties' => 'Duties', 'terms' => 'Terms', 'posts' => 'Number of posts'] as $key => $label)
            @if (filled($vacancyData[$key] ?? null))<h2>{{ $label }}</h2><p>{{ $vacancyData[$key] }}</p>@endif
        @endforeach
        <h2>How to apply</h2><p>{{ $vacancyData['how_to_apply'] ?? 'Please contact the school office for application instructions.' }}</p>
    @endif
    <p><a href="/{{ $type === 'news' ? 'news' : 'vacancies' }}">← Back to {{ $type }}</a></p>
</article>
@endsection
