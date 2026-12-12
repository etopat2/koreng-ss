@extends('layouts.public')

@section('title', 'Brand preview | '.config('app.name'))

@section('content')
    <div class="brand-page">
        <header class="brand-heading">
            <p class="eyebrow">Local development preview</p>
            <h1>Koreng brand tokens</h1>
            <p>Colour, type and signature motifs for the public site and school portal.</p>
        </header>

        <section aria-labelledby="palette-title" class="brand-section">
            <h2 id="palette-title">Palette and contrast</h2>
            <div class="swatch-grid">
                @foreach ($swatches as $swatch)
                    <article class="swatch-card" style="--swatch: {{ $swatch['hex'] }}">
                        <div class="swatch-color" aria-hidden="true"></div>
                        <div class="swatch-details">
                            <strong>{{ $swatch['name'] }}</strong>
                            <code>{{ $swatch['hex'] }}</code>
                            <span>{{ number_format($swatch['white_ratio'], 2) }}:1 on white</span>
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="brand-note">Gold is for accents, not text on white. Ribbon, coral, bright green and sky are for large graphics or fills; use the text-safe tokens for small text.</p>
        </section>

        <section class="brand-section">
            <h2>Type scale</h2>
            <div class="type-samples">
                @foreach ([12, 14, 16, 18, 20, 24, 30, 36, 48] as $size)
                    <p style="--sample-size: {{ $size }}px"><span>{{ $size }} px</span> Unity Fosters Change</p>
                @endforeach
            </div>
            <p class="serif-sample">Source Serif 4 · A school for learning, hope and community.</p>
        </section>

        <section class="brand-section">
            <h2>Logo variants</h2>
            <div class="logo-grid">
                <figure><x-brand-logo variant="crest" /><figcaption>Crest</figcaption></figure>
                <figure><x-brand-logo variant="horizontal" /><figcaption>Horizontal</figcaption></figure>
                <figure class="logo-mark-panel"><x-brand-logo variant="mark" /><figcaption>Mark</figcaption></figure>
            </div>
        </section>

        <section class="brand-section motif-grid">
            <div><h2>Sun rays</h2><x-sun-rays class="preview-rays" /></div>
            <div><h2>Ribbon title</h2><x-ribbon-title>Our school</x-ribbon-title></div>
            <div><h2>Arch photo</h2><x-arch-photo src="{{ asset('brand/koreng-crest-512.png') }}" alt="Koreng school crest in an arch frame" /></div>
        </section>
    </div>
@endsection
