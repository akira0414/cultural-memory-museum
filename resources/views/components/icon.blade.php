@props(['type' => 'all'])
<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
@switch($type)
@case('arrow-right') <path d="M4 12h16m-6-6 6 6-6 6"/> @break
@case('arrow-left') <path d="M20 12H4m6-6-6 6 6 6"/> @break
@case('arrow-up-right') <path d="M6 18 18 6M6 6h12v12"/> @break
@case('plus') <path d="M12 4v16M4 12h16"/> @break
@case('close') <path d="m6 6 12 12M6 18 18 6"/> @break
@case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
@case('upload') <path d="M12 16V3m-5 5 5-5 5 5M4 15v5a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-5"/> @break
@case('reset') <path d="M3 10a9 9 0 1 1 1.8 7M3 4v6h6"/> @break
@case('sliders') <path d="M4 7h5m4 0h7M4 17h9m4 0h3"/><circle cx="11" cy="7" r="2"/><circle cx="15" cy="17" r="2"/> @break
@case('check') <path d="m5 12 4 4L19 6"/> @break
@case('type') <path d="M3 7V4h18v3M12 4v16M8 20h8"/> @break
@case('font-plus') <path d="m3 19 5-14 5 14M5 14h6m5-4h6m-3-3v6"/> @break
@case('font-minus') <path d="m3 19 5-14 5 14M5 14h6m5-4h6"/> @break
@case('maximize') <path d="M4 9V4h5m6 0h5v5M4 15v5h5m6 0h5v-5"/> @break
@case('照片') <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8" cy="9" r="1.5"/><path d="m4 18 6-6 4 4 3-3 4 5"/> @break
@case('影片') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9 5 3-5 3Z"/> @break
@case('文檔') <path d="M6 3h8l4 4v14H6ZM14 3v5h4M9 12h6M9 16h6"/> @break
@case('音檔') <path d="M9 18V5l11-2v13M9 8l11-2"/><ellipse cx="6" cy="18" rx="3" ry="2.5"/><ellipse cx="17" cy="16" rx="3" ry="2.5"/> @break
@case('search') <circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/> @break
@case('all') <rect x="3" y="3" width="6" height="6"/><rect x="15" y="3" width="6" height="6"/><rect x="3" y="15" width="6" height="6"/><rect x="15" y="15" width="6" height="6"/> @break
@default <rect x="3" y="3" width="6" height="6"/><rect x="15" y="3" width="6" height="6"/><rect x="3" y="15" width="6" height="6"/><rect x="15" y="15" width="6" height="6"/>
@endswitch
</svg>
