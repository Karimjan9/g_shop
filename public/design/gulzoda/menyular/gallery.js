import {navigationConcepts, navigationDestinations, decorateNavigationLink, approvedNavigationConcept} from '/storefront/nav-concepts-preview.js?v=selected-dastxat-20261130';

const container = document.getElementById('navigation-concepts');
const captions = {
    ip: ['Serif harflar · oltin ip', 'Cormorant Garamond'],
    dastxat: ['Qo‘lyozma · kashta choklari', 'Marck Script'],
    zardoz: ['Klassik yozuv · kashta belgisi', 'Forum'],
};
let number = 0;
for (const [key, concept] of Object.entries(navigationConcepts)) {
    const card = document.createElement('article');
    card.className = 'navigation-concept g-nav-skin';
    const isSelected = key === approvedNavigationConcept;
    card.classList.toggle('is-selected', isSelected);
    card.dataset.navConcept = key;
    card.innerHTML = `<div class="concept-heading"><div><p class="gallery-eyebrow"></p><h2></h2><p class="concept-description"></p></div><a class="concept-open" href="/?menyu=${key}">Saytda ko‘rish</a></div><div class="g-nav-context"><nav class="g-concept-nav g-concept-sample" aria-label="${concept.name} menyusi"></nav></div>`;
    card.querySelector('.gallery-eyebrow').textContent = captions[key][0];
    card.querySelector('h2').textContent = `${++number}. ${concept.name}`;
    if (isSelected) {
        const badge = document.createElement('span');
        badge.className = 'concept-selected';
        badge.textContent = 'Tanlangan menyu';
        card.querySelector('h2').append(badge);
        card.querySelector('.concept-open').href = '/';
        card.querySelector('.concept-open').textContent = 'Asosiy sahifada ochish';
    }
    card.querySelector('.concept-description').textContent = concept.description;
    const nav = card.querySelector('nav');
    navigationDestinations.forEach((id, index) => {
        const link = document.createElement('a');
        link.href = isSelected ? `/#${id}` : `/?menyu=${key}#${id}`;
        decorateNavigationLink(link, concept.labels.uz[index], index);
        nav.append(link);
    });
    container.append(card);
}
