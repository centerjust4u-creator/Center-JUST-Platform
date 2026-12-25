@props(['name'])
@php
    $paths = [
        'scale' => 'M12 3v18M7 21h10M4 7h16M4 7l-3 7a3 3 0 0 0 6 0zM20 7l-3 7a3 3 0 0 0 6 0z',
        'people' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21v-1a7 7 0 0 1 14 0v1M16 3.5a4 4 0 0 1 0 7M18 14a7 7 0 0 1 4 6v1',
        'screen' => 'M3 4h18v12H3zM8 21h8M12 16v5',
        'book' => 'M12 6C10 4.5 7 4 3 4v14c4 0 7 .5 9 2 2-1.5 5-2 9-2V4c-4 0-7 .5-9 2zM12 6v14',
        'play' => 'M3 4h18v16H3zM10 8.500v7l6-3.500z',
        'check' => 'M5 3h14v18H5zM8.500 12l2.500 2.500 4.500-5',
        'chat' => 'M3 4h18v13H10l-5 4v-4H3zM8 9h8M8 12.500h5',
        'mail' => 'M3 5h18v14H3zM3 6l9 7 9-7',
        'phone' => 'M5 3h4l2 5-2.500 1.500a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z',
        'user' => 'M12 12a4.500 4.500 0 1 0 0-9 4.500 4.500 0 0 0 0 9zM4 21a8 8 0 0 1 16 0',
        'home' => 'M3 11l9-8 9 8M5 9.500V21h14V9.500M10 21v-6h4v6',
        'file' => 'M6 3h8l5 5v13H6zM14 3v5h5M9 13h7M9 17h7',
        'chart' => 'M4 20V4M4 20h16M8 16v-4M12.500 16V8M17 16v-6',
        'lock' => 'M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4',
        'done' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM8 12l3 3 5-6',
        'award' => 'M12 15a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM8.500 14 7 21l5-2.500L17 21l-1.500-7',
        'flag' => 'M5 21V4h13l-3 4.500L18 13H5',
        'wallet' => 'M3 7h16v13H3zM3 7l12-4v4M14.500 13.500H19',
        'megaphone' => 'M4 10v4h3l9 5V5L7 10zM8 14v5h3v-3.500M19 9.500a4 4 0 0 1 0 5',
        'bell' => 'M6 17V11a6 6 0 0 1 12 0v6l2 2H4zM10 21h4',
        'menu' => 'M3 6h18M3 12h18M3 18h18',
        'close' => 'M5 5l14 14M19 5 5 19',
    ];
@endphp
<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $paths[$name] }}"/></svg>
