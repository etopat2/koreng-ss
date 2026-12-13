@extends('layouts.public')
@section('title', $page->title.' | '.setting('school.name', 'Koreng Secondary School'))
@section('description', $page->meta_description ?? $page->title)
@section('content')
    <section class="page-hero"><x-sun-rays class="page-rays"/><p class="eyebrow">{{ setting('school.name', 'Koreng Secondary School') }}</p><h1>{{ $page->title }}</h1></section>
    <div class="public-page">@foreach ($blocks as $block)@php($blockData = is_array($block->data ?? null) ? $block->data : (array) json_decode($block->data ?? '{}', true))<section class="public-card page-block page-block--{{ $block->type }}">@if ($block->heading)<x-ribbon-title>{{ $block->heading }}</x-ribbon-title>@endif
        @switch($block->type)
            @case('image') @if (!empty($blockData['url']))<figure><img src="{{ $blockData['url'] }}" alt="{{ $blockData['alt'] ?? $block->heading }}" loading="lazy"><figcaption>{{ $block->body }}</figcaption></figure>@endif @break
            @case('button') @if (!empty($blockData['url']))<a class="public-button" href="{{ $blockData['url'] }}">{{ $blockData['label'] ?? $block->body }}</a>@endif @break
            @case('quote')<blockquote>{{ $block->body }}</blockquote>@break
            @case('accordion')<details><summary>{{ $block->heading }}</summary><p>{{ $block->body }}</p></details>@break
            @case('map') @if (!empty($blockData['url']))<p><a href="{{ $blockData['url'] }}" rel="noopener">Open this location on a map</a></p>@endif<p>{{ $block->body }}</p>@break
            @case('key-figures') @if (!empty($blockData['figures']) && is_array($blockData['figures']))<dl class="key-figures">@foreach ($blockData['figures'] as $figure)<div><dt>{{ $figure['label'] ?? '' }}</dt><dd>{{ $figure['value'] ?? '' }}</dd></div>@endforeach</dl>@endif<p>{{ $block->body }}</p>@break
            @case('timeline') @if (!empty($blockData['items']) && is_array($blockData['items']))<ol>@foreach ($blockData['items'] as $item)<li><strong>{{ $item['date'] ?? '' }}</strong> {{ $item['text'] ?? '' }}</li>@endforeach</ol>@endif<p>{{ $block->body }}</p>@break
            @case('table') @if (!empty($blockData['rows']) && is_array($blockData['rows']))<div class="table-scroll"><table><tbody>@foreach ($blockData['rows'] as $row)<tr>@foreach ((array) $row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody></table></div>@endif<p>{{ $block->body }}</p>@break
            @case('gallery') @if (!empty($blockData['images']) && is_array($blockData['images']))<div class="page-gallery">@foreach ($blockData['images'] as $image)<img src="{{ $image['url'] ?? '' }}" alt="{{ $image['alt'] ?? '' }}" loading="lazy">@endforeach</div>@endif<p>{{ $block->body }}</p>@break
            @default <p>{{ $block->body }}</p>
        @endswitch
    </section>@endforeach
        @isset($partners)<div class="partner-list">@foreach ($partners as $partner)<article class="public-card"><h2>{{ $partner->title }}</h2><p>{{ $partner->description }}</p></article>@endforeach</div>@endisset
        @isset($subjects)<section class="public-card"><h2>Subjects</h2>@if (count($subjects))<ul class="open-book-list">@foreach ($subjects as $subject)<li>{{ $subject->name }} <span>({{ ucfirst($subject->type) }})</span></li>@endforeach</ul>@else<p>The current subject list is being confirmed by the school.</p>@endif</section>@endisset
        @isset($houses)<section class="public-card"><h2>Houses</h2>@if (count($houses))<ul class="open-book-list">@foreach ($houses as $house)<li>{{ $house->name === 'House 1' ? 'House name to be confirmed' : $house->name }}@if ($house->motto) — {{ $house->motto }}@endif</li>@endforeach</ul>@else<p>House details are being confirmed by the school.</p>@endif</section>@endisset
        @isset($clubs)<section class="public-card"><h2>Clubs and societies</h2>@if (count($clubs))<ul class="open-book-list">@foreach ($clubs as $club)<li>{{ $club->name === 'School Club' ? 'Club name to be confirmed' : $club->name }}@if ($club->meeting_day) — {{ $club->meeting_day }}@endif</li>@endforeach</ul>@else<p>Club details are being confirmed by the school.</p>@endif</section>@endisset
        @if ($page->slug === 'about')<p><a href="/history">Explore our history →</a></p>@endif
    </div>
@endsection
