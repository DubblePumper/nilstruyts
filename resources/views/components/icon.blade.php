@props(['name'])
<svg {{ $attributes->class('icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('grip') <path stroke-width="3" d="M9 5h.01M15 5h.01M9 12h.01M15 12h.01M9 19h.01M15 19h.01"/> @break
        @case('to-top') <path d="M4 4h16M12 21V8m-6 6 6-6 6 6"/> @break
        @case('grid') <path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/> @break
        @case('list') <path d="M8 5h13M8 12h13M8 19h13M3 5h2M3 12h2M3 19h2"/> @break
        @case('expand') <path d="M3 9V3h6m6 0h6v6M3 15v6h6m6 0h6v-6"/> @break
        @case('close') <path d="M5 5l14 14M19 5 5 19"/> @break
        @case('arrow') <path d="M3 12h17M13 5l7 7-7 7"/> @break
        @case('external') <path d="M5 19 19 5M6 5h13v13"/> @break
        @case('play') <path fill="currentColor" stroke="none" d="M6.5 4.7a1 1 0 0 1 1.53-.85l11.6 7.3a1 1 0 0 1 0 1.7l-11.6 7.3a1 1 0 0 1-1.53-.85Z"/> @break
        @case('pause') <path stroke-width="4" d="M8 5v14M16 5v14"/> @break
        @case('plus') <path d="M4 12h16M12 4v16"/> @break
        @case('mail') <rect x="2" y="4.5" width="20" height="15" rx="3"/><path d="m3 6 9 7 9-7"/> @break
        @case('phone') <path d="M4 3h4l2 5-2.5 2a16 16 0 0 0 6.5 6.5l2-2.5 5 2v4c0 1-1 2-3 1.5C10 20 4 14 2.5 6 2 4 3 3 4 3Z"/> @break
        @case('instagram')
            <rect x="2.5" y="2.5" width="19" height="19" rx="5.5" stroke-width="2"/>
            <circle cx="12" cy="12" r="4.3" stroke-width="2"/>
            <circle cx="17.7" cy="6.4" r="1.25" fill="currentColor" stroke="none"/>
            @break
        @case('facebook')
            <path fill="currentColor" stroke="none" d="M22 12a10 10 0 1 0-11.6 9.87v-7H7.86V12h2.54V9.8c0-2.52 1.5-3.9 3.8-3.9 1.1 0 2.25.2 2.25.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.55V12h2.77l-.44 2.87h-2.33v7A10 10 0 0 0 22 12Z"/>
            @break
        @case('linkedin')
            <rect x="2.5" y="2.5" width="19" height="19" rx="3" stroke-width="2"/>
            <circle cx="7.5" cy="8" r="1.15" fill="currentColor" stroke="none"/>
            <path stroke-width="2" d="M7.5 11.5v5M11.5 16.5v-5m0 2.2a2.5 2.5 0 0 1 5 0v2.8"/>
            @break
        @case('photo') <path d="M3.5 6.5H7l1.8-3h6.4l1.8 3h3.5a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-17a2 2 0 0 1-2-2v-10a2 2 0 0 1 2-2Z"/><circle cx="12" cy="13" r="4.25"/><path d="M18.5 9.5h.5"/> @break
        @case('camera') <rect x="2" y="5" width="13" height="14" rx="3"/><path d="m15 10 7-4v12l-7-4z"/> @break
        @case('cut') <circle cx="6" cy="6" r="3.3"/><circle cx="6" cy="18" r="3.3"/><path d="M8.5 8.5 20 20M8.5 15.5 20 4"/> @break
        @case('live') <circle cx="12" cy="12" r="2"/><path d="M7.5 7.5a6.4 6.4 0 0 0 0 9m9 0a6.4 6.4 0 0 0 0-9M4.6 4.6a10.5 10.5 0 0 0 0 14.8m14.8 0a10.5 10.5 0 0 0 0-14.8"/> @break
        @default <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 3v18M17 3v18M3 9h4M17 9h4M3 15h4M17 15h4"/>
    @endswitch
</svg>
