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
        'user' => 'M12 12a4.500 4.500 0 1 0 0-9 4.500 4.500 0 0 0 0 9zM4 21a8 8 0 0 1 16 0',
        'menu' => 'M3 6h18M3 12h18M3 18h18',
        'close' => 'M5 5l14 14M19 5 5 19',
    ];
@endphp
<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $paths[$name] }}"/></svg>
