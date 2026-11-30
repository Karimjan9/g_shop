export function productVariantEditor(initial = {}, errors = {}) {
    let sequence = 0;
    const row = (value = {}) => ({
        id: value.id || '', label: value.label || '',
        translations: { ru: value.translations?.ru || '', en: value.translations?.en || '' },
        swatch: value.swatch || '', _remove: Boolean(value._remove), _key: ++sequence,
    });

    return {
        groups: Object.fromEntries(['material', 'size', 'color', 'method'].map(group => [group, Array.isArray(initial[group]) ? initial[group].map(row) : []])),
        activeCount(group) { return this.groups[group].filter(choice => !choice._remove).length; },
        rowErrors(group, index) { return Object.entries(errors).filter(([key]) => key.startsWith(`variant_options.${group}.${index}.`)).map(([, message]) => message); },
        rowHasTranslationError(group, index) { return Object.keys(errors).some(key => key.startsWith(`variant_options.${group}.${index}.translations.`)); },
        rowHasContent(choice) { return Boolean(choice.id || choice.label.trim() || choice.translations.ru.trim() || choice.translations.en.trim() || choice.swatch); },
        inputName(group, index, field, locale = '') { return `variant_options[${group}][${index}][${field}]${locale ? `[${locale}]` : ''}`; },
        add(group) {
            if (this.activeCount(group) >= 20) return;
            this.groups[group].push(row());
            this.$nextTick(() => document.getElementById(`variant-${group}-${this.groups[group].at(-1)._key}`)?.focus());
        },
        toggleRemove(group, index) {
            const choice = this.groups[group][index];
            if (choice._remove && this.activeCount(group) >= 20) return;
            choice._remove = !choice._remove;
        },
        clearGroup(group) { this.groups[group].forEach(choice => { choice._remove = true; }); },
        ensureId(group, index) {
            const choice = this.groups[group][index];
            if (choice.id || !choice.label.trim()) return;
            const stem = choice.label.toLowerCase().normalize('NFKD').replace(/[‘’ʻʼ'`]/g, '').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 55).replace(/-+$/g, '') || `variant-${Date.now().toString(36)}`;
            const ids = new Set(this.groups[group].filter(other => other !== choice && !other._remove).map(other => other.id));
            let id = stem;
            let suffix = 2;
            while (ids.has(id)) id = `${stem}-${suffix++}`;
            choice.id = id;
        },
    };
}
