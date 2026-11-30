const artwork = {
 garment: '<path d="m8 3-5 3 2 5 3-1v11h8V10l3 1 2-5-5-3"/><path d="M8 3c0 4 8 4 8 0M10 11l2 2 2-2m-2 2v5"/><path d="M10 18h4" stroke-dasharray="1 2"/>',
 suzani: '<rect x="4" y="2.5" width="16" height="19" rx="1.5"/><path d="m12 6 5 6-5 6-5-6 5-6Z"/><path d="M12 9c-4-4-5 2-1 3-4 1-1 5 1 2 2 3 5-1 1-2 4-1 3-7-1-3Z"/><path d="M7 4h10M7 20h10" stroke-dasharray="1 2"/>',
 cushion: '<path d="M4 4c4 1 12 1 16 0-1 4-1 12 0 16-4-1-12-1-16 0 1-4 1-12 0-16Z"/><path d="m12 7 4 5-4 5-4-5 4-5Z"/><path d="M7 7h.01M17 7h.01M7 17h.01M17 17h.01" stroke-width="2"/>',
 bag: '<path d="M5 7h14l1 14H4L5 7Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/><path d="m12 11 3 4-3 4-3-4 3-4Z"/><path d="M6 19h2m8 0h2"/>',
 accessory: '<path d="m8 3 4 4 4-4M8 21l4-4 4 4M3 8l4 4-4 4m18-8-4 4 4 4"/><path d="M12 7c-5-7-10 1-4 5-6 4-1 12 4 5 5 7 10-1 4-5 6-4 1-12-4-5Z"/><circle cx="12" cy="12" r="2"/>',
 atelier: '<path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-8h6v8"/><path d="M10 8h4M12 15v3"/>',
 gallery: '<rect x="3" y="5" width="18" height="15" rx="2"/><path d="m3 16 5-5 5 5 3-3 5 5M7 2h10"/><circle cx="16" cy="10" r="1.4"/>',
 needle: '<path d="M4 21 17.1 4a2 2 0 0 1 3 2.6L4 21Z"/><path d="m17.4 6 1.2-1.4M18 5C15 1 8 1 6.3 4.8c-1.8 4 4.2 3.7 3 7.7"/>',
 custom: '<circle cx="12" cy="13" r="8.4"/><path d="M9.5 5V2h5v3M8 2h8"/><path d="m9 9.5 1.5 1L12 8l1.5 2.5 1.5-1V12a3 3 0 0 1-6 0V9.5ZM12 15v4m0-1c-2.5 0-4-1.5-4-3 2.5 0 4 1.5 4 3m0-1c2.5 0 4-1.5 4-3-2.5 0-4 1.5-4 3"/>',
 heart: '<path d="M20 5c-2-2-5-2-7 0l-1 1-1-1C5-1-2 7 4 13l8 8 8-8c3-3 3-6 0-8Z"/><path d="m7 9 3 3m4 0 3-3m-7 6 2 2 2-2" stroke-dasharray="1 2"/>',
 order: '<path d="M7 4H4v18h16V4h-3M9 2h6v4H9V2Z"/><path d="m8 12 2 2 5-5M8 18h8"/>',
 steps: '<circle cx="5" cy="5" r="2"/><circle cx="19" cy="12" r="2"/><circle cx="5" cy="19" r="2"/><path d="M7 5h8a4 4 0 0 1 0 7H9a4 4 0 0 0 0 7h8"/>',
 delivery: '<path d="m3 7 9-5 9 5v11l-9 5-9-5V7Z"/><path d="m3 7 9 5 9-5M12 12v11M7 4l10 6"/>',
 help: '<circle cx="12" cy="12" r="9"/><path d="M9 9a3 3 0 1 1 5 2c-2 1-2 2-2 3m0 3h.01"/>',
 chat: '<path d="M5 4h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-8l-6 4v-4H3V6a2 2 0 0 1 2-2Z"/><path d="M7 9h10M7 13h7"/>',
 telegram: '<path d="m21 3-4 18-6-5-4 3 1-7 13-9ZM8 12l-5-2 18-7M8 12l3 4 6-9"/>',
 instagram: '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor" stroke="none"/>',
 phone: '<path d="m5 3 4 5-2 3c2 3 3 4 6 6l3-2 5 4c-1 7-8 4-14-2S-2 4 5 3Z"/>',
 sources: '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="m3 16 5-5 5 5 3-3 5 5"/><circle cx="16" cy="8" r="1.5"/>',
 top: '<path d="M12 20V5m-6 6 6-6 6 6M5 2h14"/>',
};

export function footerIcon(name) {
 const key = Object.hasOwn(artwork, name) ? name : 'accessory';
 return `<svg class="fc-icon" data-footer-icon="${key}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${artwork[key]}</svg>`;
}
