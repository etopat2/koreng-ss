@extends('layouts.public')
@section('title', $album->title.' | Gallery | '.setting('school.name', 'Koreng Secondary School'))
@section('description', $album->description ?: $album->title.' at '.setting('school.name', 'Koreng Secondary School').'.')
@section('content')
<section class="page-hero"><x-sun-rays class="page-rays"/><p class="eyebrow"><a href="/gallery">Gallery</a></p><h1>{{ $album->title }}</h1>@if ($album->description)<p>{{ $album->description }}</p>@endif</section>
<section class="public-page">
    @if ($photos->isEmpty())
        <div class="empty-card"><h2>Photos are being prepared</h2><p>Approved school photos will appear in this album.</p></div>
    @else
        <div class="gallery-grid">
            @foreach ($photos as $photo)
                <a class="gallery-photo" href="{{ $photo->image_url }}" data-lightbox-src="{{ $photo->webp_url ?: $photo->image_url }}" data-lightbox-srcset="{{ $photo->srcset }}" data-lightbox-caption="{{ $photo->caption }}">
                    <picture>@if ($photo->webp_url)<source srcset="{{ $photo->webp_url }}" type="image/webp">@endif
                        <img src="{{ $photo->image_url }}" @if ($photo->srcset) srcset="{{ $photo->srcset }}" sizes="(max-width: 640px) 100vw, 33vw" @endif width="640" height="480" loading="lazy" alt="{{ $photo->caption ?: 'Koreng school photo' }}">
                    </picture>
                    @if ($photo->caption)<span>{{ $photo->caption }}</span>@endif
                </a>
            @endforeach
        </div>
    @endif
    <dialog class="gallery-lightbox" aria-label="Photo viewer"><button class="lightbox-close" type="button" aria-label="Close photo">Close</button><img alt=""><p></p></dialog>
</section>
<script>
    (() => {
        const dialog = document.querySelector('.gallery-lightbox')
        if (!(dialog instanceof HTMLDialogElement)) return
        const image = dialog.querySelector('img')
        const caption = dialog.querySelector('p')
        document.querySelectorAll('[data-lightbox-src]').forEach((link) => link.addEventListener('click', (event) => {
            event.preventDefault()
            image.src = link.dataset.lightboxSrc
            image.srcset = link.dataset.lightboxSrcset || ''
            image.alt = link.dataset.lightboxCaption || 'Koreng school photo'
            caption.textContent = link.dataset.lightboxCaption || ''
            dialog.showModal()
        }))
        dialog.querySelector('.lightbox-close').addEventListener('click', () => dialog.close())
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close() })
    })()
</script>
@endsection
