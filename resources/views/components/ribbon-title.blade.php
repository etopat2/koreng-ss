@props(['class' => ''])

<h2 {{ $attributes->class(['ribbon-title', $class]) }}><span>{{ $slot }}</span></h2>
