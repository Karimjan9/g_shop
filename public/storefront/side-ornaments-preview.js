const concepts = {
    islimiy: 'Oltin islimiy',
    suzana: 'Suzana gullari',
    zardoz: 'Zardo‘z hoshiya',
};

function mountOrnamentPreview() {
    if (document.body.dataset.selected !== 'true') return;
    const approved = 'islimiy';
    const requested = new URLSearchParams(location.search).get('naqsh');
    const selected = Object.hasOwn(concepts, requested) ? requested : approved;
    const main = document.querySelector('#app > main');
    if (!main) return;
    document.body.dataset.sideOrnament = selected;
    const syncMotionVisibility = () => document.body.toggleAttribute('data-ornament-motion-paused', document.hidden);
    document.addEventListener('visibilitychange', syncMotionVisibility);
    syncMotionVisibility();

    for (const side of ['left', 'right']) {
        const ornament = document.createElement('div');
        ornament.className = `atelier-side-ornament atelier-side-ornament--${side}`;
        ornament.setAttribute('aria-hidden', 'true');
        ornament.inert = true;
        main.append(ornament);
    }

    // The approved ornament belongs to the normal storefront, without controls.
    // Keep other concepts accessible only through their historical preview links.
    if (selected === approved) return;

    const tools = document.createElement('details');
    tools.className = 'ornament-preview-tools';
    tools.open = true;
    tools.innerHTML = `<summary>Gulzoda · naqsh variantlari</summary>
        <div class="ornament-preview-body">
            <nav class="ornament-preview-choices" aria-label="Chet naqshini tanlash"></nav>
            <p class="ornament-preview-narrow">Chet naqshlari 1440 px va undan keng ekranda ko‘rinadi. Namunalarni taqqoslash sahifasida ham ko‘rishingiz mumkin.</p>
            <div class="ornament-preview-meta"><span>Qo‘shimcha variant</span><a href="/design/gulzoda/naqshlar/">Uchalasini taqqoslash</a><a data-approved-ornament>Tanlangan naqshga qaytish</a></div>
        </div>`;
    const choices = tools.querySelector('nav');
    const approvedUrl = new URL(location.href);
    approvedUrl.searchParams.delete('naqsh');
    tools.querySelector('[data-approved-ornament]').href = approvedUrl.href;
    for (const [key, title] of Object.entries(concepts)) {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.ornament = key;
        button.textContent = title;
        button.addEventListener('click', () => apply(key));
        choices.append(button);
    }
    document.body.append(tools);

    function apply(key) {
        document.body.dataset.sideOrnament = key;
        for (const button of choices.children) {
            button.setAttribute('aria-pressed', String(button.dataset.ornament === key));
        }
        const next = new URL(location.href);
        next.searchParams.set('naqsh', key);
        history.replaceState(history.state, '', next);
    }
    apply(selected);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountOrnamentPreview, {once:true});
} else {
    mountOrnamentPreview();
}
