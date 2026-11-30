// Original vector drawings for the Gulzoda header icon previews.
// Inner SVG markup only; the consumer supplies viewBox="0 0 32 32".
// Keep each symbol recognisable at the header's small display size.
export const iconConceptArt = {
  ip: {
    search: `
      <g fill="none" stroke="var(--ic-ink, currentColor)" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20.3 13.1a7.2 7.2 0 1 1-14.4 0 7.2 7.2 0 0 1 14.4 0Z"/>
        <path d="m18.3 18.3 2.1 2.1"/>
      </g>
      <g fill="none" stroke="var(--ic-detail, #b18a47)" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9.2 12.6a4.1 4.1 0 0 1 4.1-3.6"/>
        <path d="m20 19.9 5.9 6.2c.3.3.7-.1.5-.5l-4.8-7.1c-.7-1-2.5.6-1.6 1.4Z"/>
        <path d="m21.4 20 .8.9"/>
      </g>`,
    saved: `
      <path d="M16 25.9C13.6 24 6 18.5 6 12.4c0-3.3 2-5.7 5-5.7 2.2 0 3.8 1.5 5 3.3 1.2-1.8 2.8-3.3 5-3.3 3 0 5 2.4 5 5.7 0 6.1-7.6 11.6-10 13.5Z" fill="none" stroke="var(--ic-ink, currentColor)" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round"/>
      <g fill="none" stroke="var(--ic-detail, #b18a47)" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M10.1 10c1.6-1.6 3.3-.5 4.5 1.2"/>
        <path d="M16.1 20.6c1.2-.4 2.7-1.7 3.7-3.1"/>
      </g>`,
    cart: `
      <g fill="none" stroke="var(--ic-ink, currentColor)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="m8.5 11.7-1.6 14h18.2l-1.6-14h-15Z"/>
        <path d="M11.5 12V9.7a4.5 4.5 0 0 1 9 0V12"/>
      </g>
      <g fill="none" stroke="var(--ic-detail, #b18a47)" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M15.9 23v-6.1m0 3.7c-2.3-.1-3.3-1.3-3.1-2.8 1.9-.1 3.1.9 3.1 2.8Zm.1-1.8c2.3-.1 3.3-1.3 3.1-2.8-1.9-.1-3.1.9-3.1 2.8Z"/>
        <path d="M10.2 23.2h2"/>
      </g>`,
  },
  chok: {
    search: `
      <g fill="none" stroke="var(--ic-ink, currentColor)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20.5 13.2a7.3 7.3 0 1 1-14.6 0 7.3 7.3 0 0 1 14.6 0Z"/>
        <path d="m18.6 18.6 6.5 6.5"/>
      </g>
      <g fill="none" stroke="var(--ic-detail, #b18a47)" stroke-width="1.15" stroke-linecap="round">
        <circle cx="13.2" cy="13.2" r="4.75" stroke-dasharray="1.6 2.5"/>
        <path d="m20.7 22.1 1.4-1.4m.6 3.4 1.4-1.4"/>
      </g>`,
    saved: `
      <path d="M16 26C12.4 23.3 5.8 18.3 5.8 12.3c0-3.5 2.1-5.9 5.2-5.9 2.2 0 3.9 1.4 5 3.2 1.1-1.8 2.8-3.2 5-3.2 3.1 0 5.2 2.4 5.2 5.9 0 6-6.6 11-10.2 13.7Z" fill="var(--ic-ink, currentColor)"/>
      <path d="M9 12.5c0 4.2 4.8 8.4 7 10.1 2.2-1.7 7-5.9 7-10.1" fill="none" stroke="var(--ic-detail, #b18a47)" stroke-width="1.2" stroke-dasharray="1.7 2.5" stroke-linecap="round"/>
      <g fill="none" stroke="var(--ic-detail, #b18a47)" stroke-width="1.15" stroke-linecap="round">
        <path d="m14.8 13.3 2.4 2.4m0-2.4-2.4 2.4"/>
      </g>`,
    cart: `
      <g fill="none" stroke="var(--ic-ink, currentColor)" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
        <path d="M8.3 11.6h15.4l1.1 14.1H7.2l1.1-14.1Z"/>
        <path d="M11.7 12.1V9.3a4.3 4.3 0 0 1 8.6 0v2.8"/>
      </g>
      <g fill="none" stroke="var(--ic-detail, #b18a47)" stroke-width="1.15" stroke-linecap="round" stroke-linejoin="round">
        <path d="M10.2 14.6 9.5 23h13l-.7-8.4" stroke-dasharray="1.5 2.2"/>
        <path d="m14 16.9 4 4m0-4-4 4"/>
      </g>`,
  },
  meros: {
    search: `
      <g fill="none" stroke="var(--ic-ink, currentColor)" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="13.3" cy="13.3" r="6.9"/>
        <path d="m18.3 18.3 1.7 1.7m-.2-.1 5.8 5.8m-4.5-7 4.5 7-7-4.5"/>
        <path d="M9.7 13.3a3.6 3.6 0 0 1 3.6-3.6"/>
      </g>
      <path d="m13.3 5.2 1.2 1.2-1.2 1.2-1.2-1.2 1.2-1.2Z" fill="var(--ic-detail, #b18a47)"/>
      <path d="m6.4 12.1 1.2 1.2-1.2 1.2-1.2-1.2 1.2-1.2Z" fill="var(--ic-detail, #b18a47)"/>`,
    saved: `
      <path d="M16 25.9C12.6 23.3 6.1 18.2 6.1 12.3c0-3.2 1.9-5.5 4.9-5.5 2.2 0 4 1.5 5 3.3 1-1.8 2.8-3.3 5-3.3 3 0 4.9 2.3 4.9 5.5 0 5.9-6.5 11-9.9 13.6Z" fill="none" stroke="var(--ic-ink, currentColor)" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round"/>
      <g fill="none" stroke="var(--ic-detail, #b18a47)" stroke-width="1.15" stroke-linecap="round" stroke-linejoin="round">
        <path d="M16 21v-6m0 3.3c-2.4 0-3.7-1.6-3.5-3.2 2.3-.1 3.5 1.1 3.5 3.2Zm0 0c2.4 0 3.7-1.6 3.5-3.2-2.3-.1-3.5 1.1-3.5 3.2Z"/>
        <path d="m16 11.9 1.3 1.5-1.3 1.5-1.3-1.5 1.3-1.5Z"/>
      </g>`,
    cart: `
      <g fill="none" stroke="var(--ic-ink, currentColor)" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round">
        <path d="m8.7 11.9-1.4 13.7h17.4l-1.4-13.7H8.7Z"/>
        <path d="M11.4 11.9V9.6a4.6 4.6 0 0 1 9.2 0v2.3"/>
        <path d="M13.8 10.1V9a2.2 2.2 0 0 1 4.4 0v1.1"/>
      </g>
      <g fill="none" stroke="var(--ic-detail, #b18a47)" stroke-width="1.15" stroke-linecap="round" stroke-linejoin="round">
        <path d="M16 22.9v-3.2m0 .2c-2.2 0-3.6-1.5-3.6-3.6 2 .1 3.6 1.4 3.6 3.6Zm0 0c2.2 0 3.6-1.5 3.6-3.6-2 .1-3.6 1.4-3.6 3.6Z"/>
        <path d="M16 19.7c-1.4-1.1-1.5-3.1 0-4.8 1.5 1.7 1.4 3.7 0 4.8Z"/>
      </g>`,
  },
};
