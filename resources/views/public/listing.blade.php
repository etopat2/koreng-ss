@extends('layouts.public')
@php($titles = ['news' => 'News', 'events' => 'Events', 'gallery' => 'Gallery', 'downloads' => 'Downloads', 'staff' => 'Our Staff', 'leadership' => 'Leadership', 'vacancies' => 'Vacancies'])
@section('title', $titles[$type].' | '.setting('school.name', 'Koreng Secondary School'))
@section('description', $titles[$type].' from '.setting('school.name', 'Koreng Secondary School').'.')
@section('content')
    <section class="page-hero"><x-sun-rays class="page-rays"/><p class="eyebrow">{{ setting('school.name', 'Koreng Secondary School') }}</p><h1>{{ $titles[$type] }}</h1>@if ($type === 'events')<p><a class="primary-link" href="{{ route('public.events.ics') }}">Add dates to your calendar</a></p>@endif</section>
    <section class="public-page"><div class="listing-grid">
        @forelse ($items as $item)
            <article class="public-card">
                @if (filled($item->image_url ?? null))
                    <img loading="lazy" width="640" height="400" src="{{ $item->image_url }}" @if ($type === 'news' && ($item->cover_consent_public ?? false) && \Illuminate\Support\Str::isUlid((string) ($item->cover_media ?? ''))) srcset="{{ route('public.media.image', ['id' => $item->cover_media, 'width' => 480]) }} 480w, {{ route('public.media.image', ['id' => $item->cover_media, 'width' => 960]) }} 960w" @endif sizes="(max-width: 700px) 100vw, 50vw" alt="{{ $item->title ?? '' }}">
                @elseif ($type === 'gallery')
                    <div class="photo-placeholder" role="img" aria-label="Album photos to be added">Photos to be added</div>
                @endif
                <p class="eyebrow">{{ $item->starts_on ?? ($item->published_at ?? '') }}</p>
                @if (($item->featured ?? false) && $type === 'news')<p class="eyebrow">Featured story</p>@endif
                @if ($type === 'events')<p class="eyebrow">{{ $item->category ?? 'School event' }} @if ($item->featured) · Featured @endif</p><script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@'.'type' => 'Event', 'name' => $item->name, 'startDate' => $item->starts_on, 'endDate' => $item->ends_on ?: $item->starts_on, 'description' => $item->description, 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode', 'location' => ['@'.'type' => 'Place', 'name' => setting('school.name', 'Koreng Secondary School'), 'address' => setting('school.address', 'Koreng Village, Bukedea District, Uganda')]], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>@endif
                <h2>
                    @if (in_array($type, ['news', 'vacancies'], true))
                        <a href="{{ route('public.'.($type === 'news' ? 'news' : 'vacancies').'.show', $item->slug) }}">{{ $item->title }}</a>
                    @elseif ($type === 'gallery')
                        <a href="{{ route('public.gallery.show', $item->slug) }}">{{ $item->title }}</a>
                    @else
                        {{ $item->title ?? $item->name }}
                    @endif
                </h2>
                <p>{{ $item->excerpt ?? $item->description ?? $item->subtitle ?? '' }}</p>
                @if ($type === 'vacancies' && isset($item->closes_at) && $item->closes_at)
                    <p>Apply by {{ \Illuminate\Support\Carbon::parse($item->closes_at)->format('j F Y') }}</p>
                @endif
                @if ($type === 'downloads' && (filled($item->file_url ?? null) || filled($item->data ?? null)))
                    @php($downloadData = is_string($item->data) ? json_decode($item->data, true) : (array) $item->data)
                    @if (filled($item->file_url ?? ($downloadData['url'] ?? null)))
                        <a class="primary-link" href="{{ \Illuminate\Support\Str::isUlid((string) ($item->file_url ?? '')) ? route('public.downloads.file', $item->slug) : ($item->file_url ?? $downloadData['url']) }}" download>{{ $downloadData['label'] ?? 'Download file' }}</a>
                    @endif
                @endif
                @if ($type === 'vacancies' && $item->slug)
                    <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@'.'type' => 'JobPosting', 'title' => $item->title, 'description' => $item->description, 'datePosted' => $item->created_at, 'validThrough' => $item->closes_at, 'hiringOrganization' => ['@'.'type' => 'Organization', 'name' => setting('school.name', 'Koreng Secondary School'), 'sameAs' => config('app.url')]], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
                @endif
            </article>
        @empty
            <article class="empty-card"><x-sun-rays class="empty-rays"/><h2>{{ $type === 'vacancies' ? 'No open vacancies' : 'Nothing to show just yet' }}</h2><p>{{ $type === 'vacancies' ? 'Please check again later or contact the school office.' : 'School updates will appear here when they are published.' }}</p></article>
        @endforelse
    </div></section>
@endsection
