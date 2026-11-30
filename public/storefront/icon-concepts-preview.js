import { iconConceptArt } from './icon-concepts-art.js';

export const iconConcepts = {
    ip: { name: 'Oltin ip', description: 'Ingichka oltin halqa, igna dastali qidiruv va nozik gul novdasi.' },
    chok: { name: 'Kashta yorlig‘i', description: 'Mato tusidagi yorliq, ko‘rinadigan choklar va kashtali yurak.' },
    meros: { name: 'Meros nishoni', description: 'Bordo gul shaklidagi nishon, oltin chiziqlar va milliy kashta detallari.' },
};

// Replace only the decorative SVG. Keep the real button, labels, counters and actions.
export function decorateIcon(element, key, role) {
    if (!Object.hasOwn(iconConceptArt, key) || !Object.hasOwn(iconConceptArt[key], role)) return;
    const glyph = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    glyph.classList.add('g-craft-glyph');
    glyph.setAttribute('viewBox', '0 0 32 32');
    glyph.setAttribute('aria-hidden', 'true');
    glyph.setAttribute('focusable', 'false');
    glyph.innerHTML = iconConceptArt[key][role];
    const previous = element.querySelector(':scope > svg');
    if (previous) previous.replaceWith(glyph);
    else element.prepend(glyph);
    element.classList.add('g-craft-icon');
    element.dataset.iconRole = role;
    if (element.hasAttribute('aria-label')) element.title = element.getAttribute('aria-label');
}

function mountIconPreview() {
    const params = new URLSearchParams(location.search);
    if (document.body.dataset.selected !== 'true') return;
    const approved = 'chok';
    const requested = params.get('ikonka');
    const selected = Object.hasOwn(iconConcepts, requested) ? requested : approved;
    const header = document.querySelector('.site-header');
    if (!header) return;
    const targets = {
        search: header.querySelector('.header-actions [data-search-focus]'),
        saved: header.querySelector('.header-actions [data-saved-only]'),
        cart: header.querySelector('.header-actions [data-open-cart]'),
    };
    if (Object.values(targets).some(target => !target)) return;
    document.body.classList.add('g-icon-skin');

    let choices;
    if (selected !== approved) {
        document.body.dataset.iconPreview = 'true';
        const tools = document.createElement('details');
        tools.className = 'icon-concept-tools';
        tools.open = matchMedia('(min-width: 601px)').matches;
        tools.innerHTML = '<summary>Gulzoda · ikonka variantlari</summary><div class="icon-concept-tools-body"><nav aria-label="Ikonka uslubini tanlash"></nav><div class="icon-concept-tools-meta"><a href="/design/gulzoda/ikonkalar/">Uchalasini taqqoslash</a><a data-original-icons>Tanlangan ko‘rinishga qaytish</a></div></div>';
        choices = tools.querySelector('nav');
        const original = new URL(location.href);
        original.searchParams.delete('ikonka');
        original.searchParams.delete('belgi');
        tools.querySelector('[data-original-icons]').href = original.href;
        for (const [key, concept] of Object.entries(iconConcepts)) {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.iconConcept = key;
            button.textContent = concept.name;
            button.addEventListener('click', () => apply(key));
            choices.append(button);
        }
        document.body.append(tools);
    }

    function apply(key, updateUrl = true) {
        document.body.dataset.iconConcept = key;
        for (const [role, target] of Object.entries(targets)) decorateIcon(target, key, role);
        choices?.querySelectorAll('button').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.iconConcept === key)));
        if (updateUrl) {
            const next = new URL(location.href);
            next.searchParams.set('ikonka', key);
            history.replaceState(history.state, '', next);
        }
    }
    apply(selected, false);

    // The comparison page can open an existing storefront action directly.
    const action = params.get('belgi');
    if (Object.hasOwn(targets, action)) requestAnimationFrame(() => targets[action].click());
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountIconPreview, { once: true });
else mountIconPreview();
