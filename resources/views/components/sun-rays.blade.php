@props(['class' => '', 'label' => ''])

<svg {{ $attributes->class($class) }} viewBox="0 0 320 180" fill="none" aria-hidden="{{ $label === '' ? 'true' : 'false' }}" @if ($label !== '') role="img" aria-label="{{ $label }}" @endif xmlns="http://www.w3.org/2000/svg">
    <g stroke="var(--kss-gold)" stroke-linecap="round" stroke-width="3">
        <path d="M160 116 160 20" />
        <path d="m142 118-26-83" />
        <path d="m178 118 26-83" />
        <path d="m126 128-50-66" />
        <path d="m194 128 50-66" />
        <path d="m113 142-68-42" />
        <path d="m207 142 68-42" />
    </g>
    <path d="M120 146a40 40 0 0 1 80 0" fill="var(--kss-gold)" />
    <path d="M96 150h128" stroke="var(--kss-navy)" stroke-linecap="round" stroke-width="4" />
</svg>
