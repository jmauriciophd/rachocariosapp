<svg class="hotel-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($icon)
    @case('hotel')<path d="M3 21h18M5 21V9l7-6 7 6v12M9 21v-6h6v6M10 10h4"/>@break
    @case('list')<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 9h8m-8 6h8"/>@break
    @case('check')<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>@break
    @case('backup')<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>@break
    @case('bars')<path d="M4 20h16M7 16V9m5 7V4m5 12v-5"/>@break
    @case('permissions')<path d="M12 22s7-3.5 7-10V5l-7-3-7 3v7c0 6.5 7 10 7 10z"/><path d="m9 12 2 2 4-4"/>@break
    @case('rules')<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2m6 2V2M9 9h6m-6 4h6m-6 4h4"/>@break
    @case('edit')<path d="M14.5 5.5l4 4M4 20l4.7-1 11-11a2.8 2.8 0 0 0-4-4l-11 11L4 20z"/>@break
    @case('settings')<path d="M5 6h14M5 12h14M5 18h14"/><circle cx="9" cy="6" r="2" fill="currentColor"/><circle cx="15" cy="12" r="2" fill="currentColor"/><circle cx="9" cy="18" r="2" fill="currentColor"/>@break
    @case('plus')<path d="M12 5v14M5 12h14"/>@break
    @case('exit')<path d="M10 4H5v16h5m4-12 4 4-4 4m-5-4h9"/>@break
    @case('mic')<rect x="9" y="3" width="6" height="12" rx="3"/><path d="M6 11a6 6 0 0 0 12 0m-6 6v4"/>@break
    @case('room')<path d="M5 21V4h14v17M3 21h18m-6-9h.1"/>@break
    @case('star')<path d="m12 2.5 2.9 5.9 6.5 1-4.7 4.6 1.1 6.5-5.8-3.1-5.8 3.1 1.1-6.5-4.7-4.6 6.5-1z"/>@break
    @case('robot')<rect x="4" y="8" width="16" height="12" rx="3"/><path d="M12 4v4m-8 6H2m20 0h-2m-11 1h.01m6 0h.01"/>@break
    @case('smartphone')<rect x="6" y="3" width="12" height="18" rx="2"/><path d="M11 17h2"/>@break
    @case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
    @case('person')<circle cx="12" cy="8" r="3"/><path d="M5 20v-2a7 7 0 0 1 14 0v2z"/>@break
    @case('search')<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/>@break
    @case('filter')<path d="M3 5h18l-7 8v5l-4 2v-7z"/>@break
    @case('calendar')<rect x="4" y="6" width="16" height="14" rx="2"/><path d="M8 3v5m8-5v5M4 11h16"/>@break
    @case('alert')<path d="M12 3 2 20h20L12 3zm0 6v5m0 3h.01"/>@break
    @case('inbox')<path d="m3 13 3-7h12l3 7v6H3zM3 13h5l2 3h4l2-3h5"/>@break
    @case('bell')<path d="M18 8a6 6 0 0 0-12 0c0 7-2 7-2 9h16c0-2-2-2-2-9m-8 12a2 2 0 0 0 4 0"/>@break
    @case('dashboard')<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>@break
@endswitch
</svg>
