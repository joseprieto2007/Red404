@props(['name'])
<svg {{ $attributes->class('ui-icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('paragraph') <path d="M12 20V4H9a4 4 0 0 0 0 8h3m5 8V4H9" /> @break
        @case('heading') <path d="M5 5v14m14-14v14M5 12h14" /> @break
        @case('align-left') <path d="M4 6h16M4 10h11M4 14h16M4 18h11" /> @break
        @case('align-center') <path d="M4 6h16M7 10h10M4 14h16M7 18h10" /> @break
        @case('align-right') <path d="M4 6h16M9 10h11M4 14h16M9 18h11" /> @break
        @case('bold') <path d="M7 12h7a4 4 0 0 1 0 8H7V4h6a4 4 0 0 1 0 8" /> @break
        @case('italic') <path d="M10 4h8M6 20h8m2-16L8 20" /> @break
        @case('bulletList') <path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01" /> @break
        @case('orderedList') <path d="M10 6h10m-10 6h10m-10 6h10M4 4h1v5M4 9h2m-2 6a1.5 1.5 0 0 1 2 1.5L4 19h3" /> @break
        @case('link') <path d="m10 13 4-4m-5 6-2 2a3 3 0 0 1-4-4l4-4a3 3 0 0 1 4 0m2 1 2-2a3 3 0 0 1 4 4l-4 4a3 3 0 0 1-4 0" /> @break
        @case('blockquote') <path d="M10 11H5V7h5v6a4 4 0 0 1-4 4m13-6h-5V7h5v6a4 4 0 0 1-4 4" /> @break
        @case('code') <path d="m8 6-6 6 6 6m8-12 6 6-6 6m-2-14-4 16" /> @break
        @case('github') <g transform="scale(1.5)" fill="currentColor" stroke="none"><path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27s1.36.09 2 .27c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8Z" /></g> @break
        @case('codeBlock') <rect x="3" y="4" width="18" height="16" rx="2" /><path d="m9 9-3 3 3 3m6-6 3 3-3 3" /> @break
        @case('highlight') <path d="m15 4 5 5-8 8H7v-5Zm-8 8 5 5M4 20h16" /> @break
        @case('image') <rect x="3" y="4" width="18" height="16" rx="2" /><circle cx="9" cy="9" r="1.5" /><path d="m3 17 5-4 4 3 4-5 5 5" /> @break
        @case('undo') <path d="m9 6-5 5 5 5m-5-5h10a5 5 0 0 1 5 5v2" /> @break
        @case('redo') <path d="m15 6 5 5-5 5m5-5H10a5 5 0 0 0-5 5v2" /> @break
        @case('preview') <path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12Z" /><circle cx="12" cy="12" r="2.5" /> @break
        @case('back') <path d="m10 6-6 6 6 6M4 12h16" /> @break
        @case('send') <path d="m3 4 18 8-18 8 3-8-3-8Zm3 8h15" /> @break
        @case('check') <path d="m5 12 5 5L20 7" /> @break
        @case('alert') <circle cx="12" cy="12" r="9" /><path d="M12 7.5V13m0 3.5h.01" /> @break
        @case('user') <circle cx="12" cy="8" r="3" /><path d="M5 20v-2a7 7 0 0 1 14 0v2" /> @break
        @case('mail') <rect x="3" y="5" width="18" height="14" rx="2" /><path d="m4 7 8 6 8-6" /> @break
        @case('lock') <rect x="5" y="10" width="14" height="11" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2" /> @break
        @case('unlock') <rect x="5" y="10" width="14" height="11" rx="2" /><path d="M8 10V7a4 4 0 0 1 7.5-2" /> @break
        @case('devices') <rect x="2" y="4" width="15" height="11" rx="2" /><rect x="14" y="9" width="8" height="12" rx="2" /><path d="M9 15v4m-4 0h7" /> @break
        @case('trash') <path d="M4 6h16M9 6V3h6v3m3 0-1 15H7L6 6m4 4v7m4-7v7" /> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="2" /><path d="M8 3v4m8-4v4M3 10h18" /> @break
        @case('bell') <path d="M18 9a6 6 0 0 0-12 0c0 5-2 6-2 7h16c0-1-2-2-2-7m-8 10a2 2 0 0 0 4 0" /> @break
        @case('bell-off') <path d="M13.73 21a2 2 0 0 1-3.46 0M18.63 13A17.89 17.89 0 0 1 18 9a6 6 0 0 0-9.33-5M6.26 6.26A5.86 5.86 0 0 0 6 9c0 5-2 6-2 7h14" /><path d="m2 2 20 20" /> @break
        @case('bookmark') <path d="M6 4h12v16l-6-4-6 4z" /> @break
        @case('pin') <path d="m15 4 5 5-3 3v5l-2 2-3-3-4 4-2-2 4-4-3-3 2-2h5Z" /> @break
        @case('shield') <path d="m12 3 7 3v5c0 5-4 8-7 10-3-2-7-5-7-10V6l7-3Z" /> @break
        @case('logout') <path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5m4-14 6 6-6 6m6-6H9" /> @break
        @case('light') <circle cx="12" cy="12" r="4" /><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19m0-14-1.5 1.5m-11 11L5 19" /> @break
        @case('dark') <path d="M20.8 15.3A9 9 0 0 1 8.7 3.2a9 9 0 1 0 12.1 12.1Z" /> @break
        @case('system') <rect x="3" y="4" width="18" height="13" rx="2" /><path d="M12 17v4m-4 0h8" /> @break
        @case('search') <circle cx="10.5" cy="10.5" r="6.5" /><path d="m16 16 4 4" /> @break
        @case('table') <rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 9h18M9 9v11M15 9v11M3 15h18" /> @break
        @case('insertTable') <rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 9h18M9 9v11M15 9v11M3 15h18M21 2v4m-2-2h4" /> @break
        @case('addRowBefore') <rect x="3" y="6" width="18" height="14" rx="1" /><path d="M3 13h18M12 2v6m-3-3h6" /> @break
        @case('addRowAfter') <rect x="3" y="4" width="18" height="14" rx="1" /><path d="M3 11h18M12 16v6m-3-3h6" /> @break
        @case('deleteRow') <rect x="3" y="6" width="18" height="14" rx="1" /><path d="M3 13h18M9 2l6 6m0-6-6 6" /> @break
        @case('addColumnBefore') <rect x="6" y="3" width="14" height="18" rx="1" /><path d="M13 3v18M2 12h6m-3-3v6" /> @break
        @case('addColumnAfter') <rect x="4" y="3" width="14" height="18" rx="1" /><path d="M11 3v18M16 12h6m-3-3v6" /> @break
        @case('deleteColumn') <rect x="6" y="3" width="14" height="18" rx="1" /><path d="M13 3v18M2 9l6 6m0-6-6 6" /> @break
        @case('toggleHeaderRow') <rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 10h18M7 7h.01M12 7h.01M17 7h.01" /> @break
        @case('deleteTable') <rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 9h18M9 9v11M15 9v11M3 15h18M5 2l14 20" /> @break
        @case('tableLines') <rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 9h18M9 9v11M15 9v11M3 15h18" stroke-dasharray="2 2" /> @break
        @case('tableSmall') <rect x="6" y="6" width="12" height="12" rx="1" /><path d="M6 10h12M10 10v8M14 10v8" /> @break
        @case('tableMedium') <rect x="4" y="5" width="16" height="14" rx="1" /><path d="M4 10h16M9 10v9M15 10v9" /> @break
        @case('tableLarge') <rect x="3" y="4" width="18" height="16" rx="1" /><path d="M3 9h18M9 9v11M15 9v11M3 15h18" /> @break
        @case('tableFull') <rect x="2" y="5" width="20" height="14" rx="1" /><path d="M2 10h20M8 10v9M16 10v9M2 15h20" /> @break
        @case('database') <ellipse cx="12" cy="5" rx="8" ry="3" /><path d="M4 5v7c0 1.7 3.6 3 8 3s8-1.3 8-3V5m-16 7v7c0 1.7 3.6 3 8 3s8-1.3 8-3v-7" /> @break
        @case('monitor') <rect x="3" y="4" width="18" height="13" rx="2" /><path d="M8 21h8m-4-4v4" /> @break
        @case('server') <rect x="4" y="3" width="16" height="7" rx="2" /><rect x="4" y="14" width="16" height="7" rx="2" /><path d="M8 6h.01M8 17h.01M12 6h5M12 17h5" /> @break
        @case('cpu') <rect x="7" y="7" width="10" height="10" rx="1" /><path d="M9 1v4m6-4v4M9 19v4m6-4v4M1 9h4m-4 6h4m14-6h4m-4 6h4M9 9h6v6H9z" /> @break
        @case('braces') <path d="M9 4H7a2 2 0 0 0-2 2v3a3 3 0 0 1-3 3 3 3 0 0 1 3 3v3a2 2 0 0 0 2 2h2m6-16h2a2 2 0 0 1 2 2v3a3 3 0 0 0 3 3 3 3 0 0 0-3 3v3a2 2 0 0 1-2 2h-2" /> @break
        @case('wrench') <path d="m14 6 4-4 4 4-4 4m-4-4L9 11m-1 1-5 5a2.8 2.8 0 1 0 4 4l5-5m-4-4 4 4" /> @break
        @case('tag') <path d="M20 13 13 20a2 2 0 0 1-3 0l-6-6V4h10l6 6a2 2 0 0 1 0 3Z" /><circle cx="8" cy="8" r="1" /> @break
        @case('heart') <path d="M20.5 5.5a5.3 5.3 0 0 0-7.5 0l-1 1-1-1a5.3 5.3 0 0 0-7.5 7.5L12 21l8.5-8a5.3 5.3 0 0 0 0-7.5Z" /> @break
        @case('comment') <path d="M20 11.5a8 8 0 0 1-8 8H5l1.5-3A8 8 0 1 1 20 11.5Z" /><path d="M9 10h6m-6 3h4" /> @break
        @case('reply') <path d="m9 7-5 5 5 5m-5-5h10a6 6 0 0 1 6 6" /> @break
        @case('flag') <path d="M5 21V4m0 1c5-4 9 4 15 0v10c-6 4-10-4-15 0" /> @break
        @case('edit') <path d="m4 16-1 5 5-1L20 8a2.8 2.8 0 0 0-4-4L4 16Zm10-10 4 4" /> @break
        @case('close') <path d="M6 6l12 12M18 6 6 18" /> @break
        @case('more') <circle cx="5" cy="12" r="1" fill="currentColor" stroke="none" /><circle cx="12" cy="12" r="1" fill="currentColor" stroke="none" /><circle cx="19" cy="12" r="1" fill="currentColor" stroke="none" /> @break
        @case('plus') <path d="M12 5v14M5 12h14" /> @break
    @endswitch
</svg>
