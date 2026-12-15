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
        @if ($page->slug === 'admissions')
            <section class="public-card">
                <h2>Open admission calls</h2>
                @forelse (($admissionIntakes ?? collect()) as $intake)
                    <article>
                        <h3>{{ $intake->name }} · {{ $intake->level }} · {{ $intake->year }}</h3>
                        <p>
                            @if ($intake->seats !== null)
                                {{ max(0, $intake->seats - $intake->applications_count) }} places available.
                            @endif
                            @if ($intake->closes_on)
                                Apply by {{ $intake->closes_on->format('j F Y') }}.
                            @endif
                        </p>
                        <a class="public-button" href="/apply">Apply for this intake</a>
                    </article>
                @empty
                    <p>There are no open admission calls at the moment. Please contact the school office to ask about future places.</p>
                @endforelse
            </section>
        @endif
        @isset($partners)<div class="partner-list">@foreach ($partners as $partner)<article class="public-card"><h2>{{ $partner->title }}</h2><p>{{ $partner->description }}</p></article>@endforeach</div>@endisset
        @isset($subjects)<section class="public-card"><h2>Subjects</h2>@if (count($subjects))<ul class="open-book-list">@foreach ($subjects as $subject)<li>{{ $subject->name }} <span>({{ ucfirst($subject->type) }})</span></li>@endforeach</ul>@else<p>The current subject list is being confirmed by the school.</p>@endif</section>@endisset
        @isset($houses)<section class="public-card"><h2>Houses</h2>@if (count($houses))<ul class="open-book-list">@foreach ($houses as $house)<li>{{ $house->name === 'House 1' ? 'House name to be confirmed' : $house->name }}@if ($house->motto) — {{ $house->motto }}@endif</li>@endforeach</ul>@else<p>House details are being confirmed by the school.</p>@endif</section>@endisset
        @isset($clubs)<section class="public-card"><h2>Clubs and societies</h2>@if (count($clubs))<ul class="open-book-list">@foreach ($clubs as $club)<li>{{ $club->name === 'School Club' ? 'Club name to be confirmed' : $club->name }}@if ($club->meeting_day) — {{ $club->meeting_day }}@endif</li>@endforeach</ul>@else<p>Club details are being confirmed by the school.</p>@endif</section>@endisset
        @if (isset($impactReports) && $impactReports->isNotEmpty())<section class="public-card"><h2>Impact reports</h2><ul class="open-book-list">@foreach ($impactReports as $report)<li><a href="{{ \Illuminate\Support\Str::isUlid((string) ($report->file_url ?? '')) ? route('public.downloads.file', $report->slug) : ($report->file_url ?? '#') }}">{{ $report->title }}</a>@if ($report->description) — {{ $report->description }}@endif</li>@endforeach</ul></section>@endif
        @if ($page->slug === 'about')<p><a href="/history">Explore our history →</a></p>@endif
        @if ($page->slug === 'support-koreng')
            <form class="public-card enquiry-form support-form" method="post" action="{{ route('public.support.submit') }}">@csrf<h2>Offer support</h2><p>Share how you would like to help. The school office will contact you to discuss next steps. No payment is taken through this form.</p>
                @if (session('success'))<p class="form-success" role="status">{{ session('success') }}</p>@endif
                @if ($errors->any())<div class="form-errors" role="alert">Please check the details below.<ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                <label>Your name<input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}"></label>
                <label>Email address<input name="email" type="email" maxlength="255" autocomplete="email" value="{{ old('email') }}"></label>
                <label>Phone number<input name="phone" type="tel" maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
                <label>How would you like to help?<select name="interest" required><option value="">Choose one</option><option value="school_support">Support school needs</option><option value="learner_sponsorship">Sponsor a learner</option><option value="learning_materials">Provide learning materials</option><option value="other">Something else</option></select></label>
                <label>Message (optional)<textarea name="message" maxlength="3000" rows="4">{{ old('message') }}</textarea></label>
                <div class="honeypot" aria-hidden="true"><label>Leave this field empty<input name="website" tabindex="-1" autocomplete="off"></label></div><button class="primary-link" type="submit">Ask the school to follow up</button>
            </form>
        @endif
    </div>
@endsection
