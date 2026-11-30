export const navigationDestinations = ['katalog', 'maxsus-kashta', 'ishlarimiz', 'atelye', 'aloqa'];
export const approvedNavigationConcept = 'dastxat';
export const navigationConcepts = {
    ip: {
        name: 'Oltin ip',
        description: 'Nafis serif harflar va oltin ipga o‘xshash nozik chiziqlar.',
        labels: {
            uz: ['Kashtali buyumlar', 'Maxsus kashta', 'Kashta galereyasi', 'Atelye haqida', 'Bog‘lanish'],
            ru: ['Изделия с вышивкой', 'Вышивка на заказ', 'Галерея вышивки', 'Об ателье', 'Контакты'],
            en: ['Embroidered pieces', 'Custom embroidery', 'Embroidery gallery', 'About the atelier', 'Contact'],
        },
    },
    dastxat: {
        name: 'Atelye dastxati',
        description: 'Qo‘lyozma harflar, mato tusidagi yorliq va chetidagi mayda choklar.',
        labels: {
            uz: ['Kashta kolleksiyasi', 'Siz uchun kashta', 'Naqshlar galereyasi', 'Atelye hikoyasi', 'Bizga yozing'],
            ru: ['Коллекция вышивки', 'Вышивка для вас', 'Галерея узоров', 'История ателье', 'Напишите нам'],
            en: ['Embroidery collection', 'Embroidery for you', 'Pattern gallery', 'Atelier story', 'Write to us'],
        },
    },
    zardoz: {
        name: 'Zardo‘z lavha',
        description: 'Klassik harflar, kashta belgisi va oltin hoshiya bilan ajratilgan lavhalar.',
        labels: {
            uz: ['Kashta katalogi', 'Kashta buyurtmasi', 'Ish namunalari', 'Gulzoda atelyesi', 'Aloqa'],
            ru: ['Каталог вышивки', 'Заказать вышивку', 'Примеры работ', 'Ателье Gulzoda', 'Контакты'],
            en: ['Embroidery catalogue', 'Order embroidery', 'Work examples', 'Gulzoda atelier', 'Contact'],
        },
    },
};

const marks = [
    '<path d="M12 8C7 0 1 7 8 11C0 16 8 23 12 16C17 24 24 16 16 11C23 6 16 0 12 8Z"/><circle cx="12" cy="12" r="2.2"/>',
    '<path d="m5 20 12-15c2-2 5 0 3 3L5 20Z"/><path d="m16 7 2-2M5 20c-6-8 8-5 3-13"/>',
    '<path d="m12 2 8 10-8 10-8-10 8-10Z"/><path d="m12 7 4 5-4 5-4-5 4-5Z"/>',
    '<path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-8h6v8"/><path d="M10 8h4"/>',
    '<path d="M5 5h14v11H9l-4 4V5Z"/><path d="M8 9h8M8 12h5"/>',
];

export function navigationMark(index) {
    return `<svg class="g-nav-mark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.15" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${marks[index]}</svg>`;
}

export function decorateNavigationLink(link, label, index) {
    link.replaceChildren();
    const mark = document.createElement('span');
    mark.className = 'g-nav-symbol';
    mark.setAttribute('aria-hidden', 'true');
    mark.innerHTML = navigationMark(index);
    const title = document.createElement('span');
    title.className = 'g-nav-title';
    title.textContent = label;
    link.append(mark, title);
}

function mountNavigationPreview() {
    if (document.body.dataset.selected !== 'true') return;
    const requested = new URLSearchParams(location.search).get('menyu');
    const selected = Object.hasOwn(navigationConcepts, requested) ? requested : approvedNavigationConcept;
    const header = document.querySelector('.site-header');
    if (!header) return;
    const locale = document.documentElement.lang in navigationConcepts.ip.labels ? document.documentElement.lang : 'uz';
    const links = navigationDestinations.map(id => [...header.querySelectorAll(`a[href="#${id}"]`)]);
    document.body.classList.add('g-nav-skin');
    header.classList.add('g-nav-context');
    header.querySelectorAll('.main-nav, .mobile-menu').forEach(nav => nav.classList.add('g-concept-nav'));

    let choices;
    if (selected !== approvedNavigationConcept) {
        document.body.dataset.navPreview = 'true';
        const tools = document.createElement('details');
        tools.className = 'nav-concept-tools';
        tools.open = matchMedia('(min-width: 601px)').matches;
        tools.innerHTML = `<summary>Gulzoda · menyu variantlari</summary><div class="nav-concept-tools-body"><nav aria-label="Menyu uslubini tanlash"></nav><div class="nav-concept-tools-meta"><a href="/design/gulzoda/menyular/">Uchalasini taqqoslash</a><a data-original-menu>Tanlangan ko‘rinishga qaytish</a></div></div>`;
        choices = tools.querySelector('nav');
        const original = new URL(location.href);
        original.searchParams.delete('menyu');
        tools.querySelector('[data-original-menu]').href = original.href;
        for (const [key, concept] of Object.entries(navigationConcepts)) {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.navConcept = key;
            button.textContent = concept.name;
            button.addEventListener('click', () => apply(key));
            choices.append(button);
        }
        document.body.append(tools);
    }

    function updateCurrent() {
        links.flat().forEach(link => {
            if (link.hash === location.hash) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
    }
    function apply(key, updateUrl = true) {
        document.body.dataset.navConcept = key;
        links.forEach((targets, index) => targets.forEach(link => decorateNavigationLink(link, navigationConcepts[key].labels[locale][index], index)));
        choices?.querySelectorAll('button').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.navConcept === key)));
        if (updateUrl) {
            const next = new URL(location.href);
            next.searchParams.set('menyu', key);
            history.replaceState(history.state, '', next);
        }
        updateCurrent();
    }
    window.addEventListener('hashchange', updateCurrent);
    apply(selected, false);
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountNavigationPreview, {once:true});
else mountNavigationPreview();
