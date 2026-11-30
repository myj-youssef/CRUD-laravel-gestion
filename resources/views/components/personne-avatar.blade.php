@props(['personne'])

@php($avatar = \App\Support\PersonneAvatar::forId((string) $personne->getKey()))

<svg class="personne-avatar" viewBox="0 0 64 64" width="52" height="52" aria-hidden="true" focusable="false">
    <rect width="64" height="64" rx="12" fill="{{ $avatar['background'] }}" />
    <path d="M10 53c2-11 10-16 22-16s20 5 22 16Z" fill="{{ $avatar['shirt'] }}" />
    <path d="M27 33h10v10a5 5 0 0 1-10 0Z" fill="{{ $avatar['skin'] }}" />
    <ellipse cx="32" cy="25" rx="14" ry="16" fill="{{ $avatar['skin'] }}" />
    <path d="{{ $avatar['hairPath'] }}" fill="{{ $avatar['hair'] }}" />
    <circle cx="27" cy="26" r="1.25" fill="#26213b" />
    <circle cx="37" cy="26" r="1.25" fill="#26213b" />
    <path d="M29 33q3 2 6 0" fill="none" stroke="#633c42" stroke-width="1.2" stroke-linecap="round" />
    @if($avatar['glasses'])
        <path d="M23 24h7v5h-7Zm11 0h7v5h-7Zm-4 2h4" fill="none" stroke="#26213b" stroke-width="1.1" stroke-linejoin="round" />
    @endif
    <rect y="53" width="64" height="11" fill="#fff" opacity=".87" />
    <text x="32" y="61" text-anchor="middle" font-family="monospace" font-size="{{ strlen($avatar['code']) > 12 ? 5 : 7 }}" font-weight="bold" fill="#30274c">{{ $avatar['code'] }}</text>
</svg>
