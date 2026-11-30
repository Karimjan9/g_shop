import { iconConcepts, decorateIcon } from '/storefront/icon-concepts-preview.js';

const labels = {
    search: { text: 'Qidiruv', action: 'Mahsulot qidirishni ochish' },
    saved: { text: 'Sevimlilar', action: 'Sevimli mahsulotlarni ochish' },
    cart: { text: 'Savat', action: 'Savatni ochish' },
};
const details = {
    ip: 'Ingichka chiziq · igna · oltin ip',
    chok: 'Mato fakturasi · chok izi · bordo yurak',
    meros: 'Bordo nishon · oltin bezak · nafis gul',
};
const target = document.querySelector('#icon-concepts');

for (const [index, key] of ['ip', 'chok', 'meros'].entries()) {
    const concept = iconConcepts[key];
    const article = document.createElement('article');
    article.className = 'icon-concept g-icon-skin';
    article.dataset.iconConcept = key;
    article.setAttribute('aria-labelledby', `concept-${key}`);

    const heading = document.createElement('div');
    heading.className = 'concept-heading';
    const number = document.createElement('p');
    number.className = 'concept-number';
    number.textContent = key === 'chok' ? 'TANLANGAN VARIANT' : `0${index + 1} / VARIANT`;
    const title = document.createElement('h2');
    title.id = `concept-${key}`;
    title.textContent = concept.name;
    const description = document.createElement('p');
    description.className = 'concept-description';
    description.textContent = concept.description;
    heading.append(number, title, description);

    const stage = document.createElement('div');
    stage.className = 'concept-stage';
    const list = document.createElement('ul');
    list.className = 'sample-list';
    list.setAttribute('aria-label', `${concept.name}: uchta ikonka`);
    for (const [role, label] of Object.entries(labels)) {
        const item = document.createElement('li');
        item.className = 'sample-item';
        const link = document.createElement('a');
        link.className = 'icon-sample';
        link.href = `/?ikonka=${key}&belgi=${role}`;
        link.setAttribute('aria-label', `${concept.name}: ${label.action}`);
        decorateIcon(link, key, role);
        if (role === 'cart') {
            const count = document.createElement('span');
            count.className = 'count';
            count.textContent = '3';
            count.setAttribute('aria-hidden', 'true');
            link.append(count);
        }
        const text = document.createElement('span');
        text.className = 'sample-label';
        text.textContent = label.text;
        item.append(link, text);
        list.append(item);
    }
    stage.append(list);

    const detail = document.createElement('p');
    detail.className = 'concept-detail';
    detail.textContent = details[key];
    const bottom = document.createElement('div');
    bottom.className = 'concept-bottom';
    const open = document.createElement('a');
    open.className = 'concept-open';
    open.href = key === 'chok' ? '/' : `/?ikonka=${key}`;
    open.setAttribute('aria-label', `${concept.name} variantini saytda ko‘rish`);
    const openLabel = document.createElement('span');
    openLabel.textContent = key === 'chok' ? 'Asosiy sahifada ko‘rish' : 'Saytda ko‘rish';
    const arrow = document.createElement('span');
    arrow.textContent = '↗';
    arrow.setAttribute('aria-hidden', 'true');
    open.append(openLabel, arrow);
    bottom.append(open);
    article.append(heading, stage, detail, bottom);
    target.append(article);
}
