@php
    $illustrations = [
        'visitors' => '<rect x="12" y="18" width="40" height="31" rx="6"/><path d="M26 18v-4a6 6 0 0 1 12 0v4M29 22h6M36 31h9m-9 6h6"/><circle cx="24" cy="31" r="4"/><path d="M17 43a7 7 0 0 1 14 0"/>',
        'operations' => '<path d="M24 20v-5a3 3 0 0 1 3-3h10a3 3 0 0 1 3 3v5"/><rect x="11" y="20" width="42" height="30" rx="6"/><path d="M11 30q21 10 42 0"/><rect x="28" y="32" width="8" height="7" rx="2"/>',
        'clients' => '<circle cx="41" cy="23" r="8"/><path d="M31 45v-2a11 11 0 0 1 23 0v2Z"/><circle cx="25" cy="24" r="10"/><path d="M10 50v-2a15 13 0 0 1 30 0v2Z"/>',
        'attendance' => '<rect x="11" y="15" width="36" height="33" rx="6"/><path d="M11 25h36M20 11v8m18-8v8M19 33h3m5 0h3m-11 7h3"/><circle cx="43" cy="42" r="12"/><path d="M43 35v7l5 3"/>',
        'accounts' => '<path d="M11 26q0-5 5-6l25-7q4-1 4 4v8"/><rect x="11" y="22" width="40" height="28" rx="6"/><path d="M54 31H40a6 6 0 0 0 0 12h14Z"/><circle cx="41" cy="37" r="1"/>',
        'employers' => '<path d="M34 50V22l16 5v23ZM14 50V18l20-7v39ZM10 50h44M21 23h5m-5 7h5m-5 7h5m15-5h2m-2 7h2M22 50v-6h4v6"/>',
        'tasks' => '<rect x="16" y="12" width="32" height="40" rx="5"/><path d="M24 12v-3a4 4 0 0 1 16 0v3M24 26h16M24 34h12M24 42h8"/>',
    ];
@endphp
@if (isset($illustrations[$module['key']]))
    <svg class="module-art" viewBox="0 0 64 64" aria-hidden="true">
        <rect width="50" height="50" x="7" y="7" rx="15" fill="currentColor" opacity=".13" transform="rotate(-12 32 32)"/>
        <g stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="var(--card-base)">
            {!! $illustrations[$module['key']] !!}
        </g>
    </svg>
@else
    @include('partials.icon', ['name' => $module['icon'] ?? 'grid'])
@endif
