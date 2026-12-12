@props(['src', 'alt', 'class' => ''])

<figure {{ $attributes->class(['arch-photo', $class]) }}>
    <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" decoding="async">
    @if (isset($caption))
        <figcaption>{{ $caption }}</figcaption>
    @endif
</figure>
