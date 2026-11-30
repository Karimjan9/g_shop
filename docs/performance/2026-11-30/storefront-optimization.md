# Storefront optimization

The approved Nafis layout, Meros footer/logo, Dastxat navigation, Chok icons and animated Islimiy borders remain in place. The original catalog photographs and approved artwork remain unchanged; responsive delivery uses the separate derivatives documented in [image-delivery.md](image-delivery.md).

The main page now loads one versioned Vite JavaScript entry and one compiled stylesheet. This removes the stylesheet `@import` waterfall and the separate JavaScript module requests while keeping the original stylesheet cascade and module initialization order. Font files remain local and receive content hashes through the build. The historic design comparison pages retain their existing source modules.

Known images receive intrinsic dimensions, responsive source sets and display-size hints. The hero receives an early preload and high fetch priority; the logo, favicon and touch icon use appropriately sized copies. Below-page photographs and the map retain native lazy loading. Product dialogs use larger responsive photographs, thumbnails and cart rows use smaller copies, and enlarging a photograph still opens the unchanged original. Unknown admin uploads retain their original safe URL without a new public image-processing endpoint.

Catalog search and cart lookup reuse an immutable product index; price labels reuse one number formatter. Search, filters, product options, saved items and order payloads retain their existing behavior.

## Local verification

- [Functional checks](storefront-local-verification.json): 76 passed across Uzbek, Russian and English at 1440 px and 390 px. Search, category filters, variant selection, cart add/remove, original-photo zoom, gallery, fonts, footer and responsive delivery passed. No JavaScript errors, CSP violations, failed application assets or business submissions occurred.
- The existing selected-homepage feature tests passed: 3 tests / 21 assertions. Their asset assertions now accept content-hashed build output.
- [Desktop screenshot](storefront-local-1440.png) and [mobile screenshot](storefront-local-390.png) were visually reviewed.
- Three cold mobile runs before and after used 390 × 844 px, DPR 1, 1.6 Mbps download, 150 ms latency and 4× CPU throttling: [before](storefront-before.json), [after](storefront-after.json). Initial observed resource count fell from 42 to 16 and encoded resource bytes from 8,649,758 to 1,005,171, an 88.4% reduction. This window includes nearby lazy images and is not the entire site's asset size.

Local timing was affected by concurrent test processes, so use the isolated production comparison for the main timing conclusion. `longTaskBlockingTime` in the local diagnostic includes startup work before first paint; it is not Lighthouse Total Blocking Time or a field Core Web Vitals result. No improvement to that diagnostic is claimed. The local layout-shift median after optimization was zero; other devices and real user networks require ongoing observation.
