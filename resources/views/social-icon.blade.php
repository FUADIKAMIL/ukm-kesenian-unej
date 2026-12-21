<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($icon)
@case('instagram')
<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor"/>
@break
@case('youtube')
<rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 6 3-6 3z" fill="currentColor" stroke="none"/>
@break
@case('email')
<rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/>
@break
@case('facebook')
<path d="M14 22v-9h3l.6-4H14V7c0-1 .4-2 2-2h2V2h-3c-4 0-6 2.5-6 6v1H6v4h3v9" fill="currentColor" stroke="none"/>
@break
@case('discord')
<path d="M8 5 5 6C3 9 2 13 2 17l5 2 1-2m8-12 3 1c2 3 3 7 3 11l-5 2-1-2M7 15c3 2 7 2 10 0M8 6c3-1 5-1 8 0"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/>
@break
@endswitch
</svg>
