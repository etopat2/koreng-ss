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
                    <picture>@if ($photo->avif_url)<source srcset="{{ $photo->avif_url }}" type="image/avif">@endif @if ($photo->webp_url)<source srcset="{{ $photo->webp_url }}" type="image/webp">@endif
                        <img src="{{ $photo->image_url }}" @if ($photo->srcset) srcset="{{ $photo->srcset }}" sizes="(max-width: 640px) 100vw, 33vw" @endif width="640" height="480" loading="lazy" alt="{{ $photo->caption ?: 'Koreng school photo' }}">
                    </picture>
                    @if ($photo->caption)<span>{{ $photo->caption }}</span>@endif
                </a>
            @endforeach
        </div>
    @endif
    <dialog class="gallery-lightbox" aria-label="Photo viewer"><button class="lightbox-close" type="button" aria-label="Close photo">Close</button><div class="lightbox-controls"><button type="button" data-photo-previous aria-label="Previous photo">Previous</button><img alt=""><button type="button" data-photo-next aria-label="Next photo">Next</button></div><p></p></dialog>
</section>
<script>
    (() => {
        const dialog = document.querySelector('.gallery-lightbox')
        if (!(dialog instanceof HTMLDialogElement)) return
        const image = dialog.querySelector('img')
        const caption = dialog.querySelector('p')
        const links = Array.from(document.querySelectorAll('[data-lightbox-src]'))
        let current = 0
        let touchStart = 0
        const show = (index) => {
            current = (index + links.length) % links.length
            const link = links[current]
            image.src = link.dataset.lightboxSrc
            image.srcset = link.dataset.lightboxSrcset || ''
            image.alt = link.dataset.lightboxCaption || 'Koreng school photo'
            caption.textContent = link.dataset.lightboxCaption || ''
            const next = links[(current + 1) % links.length]
            const previous = links[(current - 1 + links.length) % links.length]
            ;[next, previous].forEach(item => { const preload = new Image(); preload.src = item.dataset.lightboxSrc })
        }
        links.forEach((link, index) => link.addEventListener('click', (event) => {
            event.preventDefault()
            show(index)
            dialog.showModal()
        }))
        dialog.querySelector('[data-photo-next]').addEventListener('click', () => show(current + 1))
        dialog.querySelector('[data-photo-previous]').addEventListener('click', () => show(current - 1))
        dialog.querySelector('.lightbox-close').addEventListener('click', () => dialog.close())
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close() })
        dialog.addEventListener('keydown', event => { if (event.key === 'ArrowRight') show(current + 1); if (event.key === 'ArrowLeft') show(current - 1) })
        dialog.addEventListener('pointerdown', event => { touchStart = event.clientX })
        dialog.addEventListener('pointerup', event => { const delta = event.clientX - touchStart; if (Math.abs(delta) > 50) show(current + (delta < 0 ? 1 : -1)) })
    })()
</script>
@endsection
