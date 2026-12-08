{{-- Illustration used when a property has no photo yet --}}
<svg {{ $attributes->merge(['class' => 'block h-full w-full']) }} viewBox="0 0 400 200" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Apartment building">
    <defs>
        <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#cfe3f7"/><stop offset="1" stop-color="#eef4fb"/></linearGradient>
    </defs>
    <rect width="400" height="200" fill="url(#sky)"/>
    <circle cx="330" cy="46" r="18" fill="#fff6d6"/>
    {{-- trees --}}
    <g fill="#7fb77e"><circle cx="40" cy="160" r="26"/><circle cx="70" cy="168" r="20"/><circle cx="352" cy="162" r="24"/><circle cx="378" cy="170" r="18"/></g>
    {{-- main block --}}
    <rect x="120" y="40" width="160" height="150" rx="4" fill="#b5654a"/>
    <rect x="120" y="40" width="160" height="10" fill="#9a523b"/>
    {{-- side block --}}
    <rect x="280" y="78" width="56" height="112" fill="#c9785b"/>
    <rect x="86" y="92" width="34" height="98" fill="#c9785b"/>
    {{-- windows --}}
    <g fill="#f4efe6">
        @foreach (range(0, 6) as $row)
            @foreach (range(0, 5) as $col)
                <rect x="{{ 132 + $col * 24 }}" y="{{ 58 + $row * 18 }}" width="14" height="10" rx="1.5"/>
            @endforeach
        @endforeach
        @foreach (range(0, 4) as $row)
            <rect x="290" y="{{ 90 + $row * 18 }}" width="12" height="10" rx="1.5"/><rect x="312" y="{{ 90 + $row * 18 }}" width="12" height="10" rx="1.5"/>
            <rect x="96" y="{{ 104 + $row * 16 }}" width="14" height="9" rx="1.5"/>
        @endforeach
    </g>
    <rect x="186" y="168" width="28" height="22" rx="2" fill="#5b3a2e"/>
    <rect x="0" y="188" width="400" height="12" fill="#9bc39a"/>
</svg>
