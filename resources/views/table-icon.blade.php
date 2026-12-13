<svg class="data-table__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($icon)
        @case('add') <path d="M12 5v14M5 12h14"/> @break
        @case('history') <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/> @break
        @case('loss') <path d="M12 3 2.5 20h19L12 3Z"/><path d="M12 9v4M12 17h.01"/> @break
        @case('edit') <path d="m4 20 4-.8L19 8.2 15.8 5 4.8 16 4 20Z"/><path d="m14.5 6.3 3.2 3.2"/> @break
        @case('download') <path d="M12 3v12m-4-4 4 4 4-4M4 17v3h16v-3"/> @break
        @case('undo') <path d="M9 7 4 12l5 5M4 12h9a6 6 0 0 1 6 6"/> @break
        @case('resume') <path d="M20 12a8 8 0 1 1-2.3-5.7L20 8"/><path d="M20 3v5h-5M12 8v4l3 2"/> @break
        @case('confirm') <path d="m5 12 4 4L19 6"/> @break
        @case('view') <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/> @break
    @endswitch
</svg>
