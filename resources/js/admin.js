import './bootstrap';
import '../css/admin.css';
import '../scss/admin.scss';
import '../scss/workspace.scss';
import '../scss/login.scss';
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { initDropdowns } from 'flowbite';
import { productVariantEditor } from './admin/product-variants';
import { adminWorkspaceNavigation } from './admin/navigation';
import { initAdminBannerEditors } from './admin/banner-editor';

window.Alpine = Alpine;
Alpine.data('productVariantEditor', productVariantEditor);
Alpine.data('adminWorkspaceNavigation', adminWorkspaceNavigation);
Livewire.start();

let adminSwiperDependenciesPromise;

const loadAdminSwiperDependencies = async () => {
    if (!adminSwiperDependenciesPromise) {
        adminSwiperDependenciesPromise = Promise.all([
            import('swiper'),
            import('swiper/modules'),
            import('swiper/css'),
            import('swiper/css/pagination'),
        ]).then(([swiperModule, modules]) => ({
            Swiper: swiperModule.default,
            modules,
        }));
    }

    return adminSwiperDependenciesPromise;
};

const initAdminTheme = () => {
    const storageKey = 'gulzoda-admin-theme';
    const metaTheme = document.querySelector('meta[name="theme-color"]');
    const palette = {
        atelier: '#800827',
        nocturne: '#271e22',
    };

    const normalizeTheme = (value) => value === 'nocturne' ? 'nocturne' : 'atelier';

    const applyTheme = (value) => {
        const theme = normalizeTheme(value);

        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.style.colorScheme = theme === 'nocturne' ? 'dark' : 'light';

        if (metaTheme) {
            metaTheme.setAttribute('content', palette[theme] || palette.atelier);
        }

        document.querySelectorAll('[data-admin-theme-toggle]').forEach((toggle) => {
            toggle.setAttribute('data-active-theme', theme);
            toggle.setAttribute('aria-pressed', theme === 'nocturne' ? 'true' : 'false');
        });
    };

    applyTheme(document.documentElement.getAttribute('data-theme'));

    document.querySelectorAll('[data-admin-theme-toggle]').forEach((toggle) => {
        if (toggle.dataset.themeReady === 'true') {
            return;
        }

        toggle.dataset.themeReady = 'true';

        toggle.addEventListener('click', () => {
            const currentTheme = normalizeTheme(document.documentElement.getAttribute('data-theme'));
            const nextTheme = currentTheme === 'nocturne' ? 'atelier' : 'nocturne';

            applyTheme(nextTheme);

            try {
                window.localStorage.setItem(storageKey, nextTheme);
            } catch {}
        });
    });
};

const initAdminSwipers = async () => {
    const elements = Array.from(document.querySelectorAll('[data-admin-swiper]'))
        .filter((element) => element.dataset.swiperReady !== 'true' && element.dataset.swiperReady !== 'loading');

    if (!elements.length) {
        return;
    }

    elements.forEach((element) => {
        element.dataset.swiperReady = 'loading';
    });

    try {
        const {
            Swiper,
            modules: { Autoplay, Pagination },
        } = await loadAdminSwiperDependencies();

        elements.forEach((element) => {
            new Swiper(element, {
                modules: [Autoplay, Pagination],
                slidesPerView: 1.08,
                spaceBetween: 16,
                autoplay: {
                    delay: 5000,
                },
                pagination: {
                    el: element.parentElement?.querySelector('.swiper-pagination'),
                    clickable: true,
                },
                breakpoints: {
                    960: {
                        slidesPerView: 2.05,
                    },
                },
            });

            element.dataset.swiperReady = 'true';
        });
    } catch {
        elements.forEach((element) => {
            delete element.dataset.swiperReady;
        });
    }
};

const bootAdminUi = () => {
    initAdminTheme();
    initDropdowns();
    void initAdminSwipers();
    initAdminForms();
    initAdminBannerEditors();
    initAdminNavigation();
};

const initAdminNavigation = () => {
    const navigation = document.getElementById('admin-navigation');
    const trigger = document.querySelector('.admin-menu-toggle');
    if (!navigation || !trigger || navigation.dataset.ready) return;
    navigation.dataset.ready = 'true';
    const mobile = window.matchMedia('(max-width: 1023px)');
    let wasOpen = false;
    const update = () => {
        const open = mobile.matches && navigation.classList.contains('is-open');
        navigation.inert = mobile.matches && !open;
        if (open) {
            navigation.setAttribute('role', 'dialog');
            navigation.setAttribute('aria-modal', 'true');
            if (!wasOpen) navigation.querySelector('input[type="search"]')?.focus();
        } else {
            navigation.removeAttribute('role');
            navigation.removeAttribute('aria-modal');
            if (wasOpen && mobile.matches) trigger.focus();
        }
        wasOpen = open;
    };
    new MutationObserver(update).observe(navigation, { attributes: true, attributeFilter: ['class'] });
    mobile.addEventListener('change', update);
    navigation.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab' || !mobile.matches || !navigation.classList.contains('is-open')) return;
        const focusable = [...navigation.querySelectorAll('a[href], button, input')].filter((node) => node.getClientRects().length && !node.disabled);
        const first = focusable[0];
        const last = focusable.at(-1);
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
    });
    update();
};

const initAdminForms = () => {
    document.querySelectorAll('[data-admin-edit-form]').forEach((form) => {
        if (form.dataset.ready) return;
        form.dataset.ready = 'true';
        let dirty = false;
        let submitting = false;
        const status = form.querySelector('[data-admin-dirty-status]');
        const markDirty = () => {
            dirty = true;
            form.dataset.dirty = 'true';
            if (status) status.textContent = 'Saqlanmagan o‘zgarishlar bor';
        };
        form.addEventListener('input', markDirty);
        form.addEventListener('change', markDirty);
        form.addEventListener('submit', () => {
            submitting = true;
            if (status) status.textContent = 'Saqlanmoqda…';
            form.querySelectorAll('[data-admin-save-button]').forEach((button) => {
                button.disabled = true;
                button.textContent = 'Saqlanmoqda…';
            });
        });
        window.addEventListener('beforeunload', (event) => {
            if (!dirty || submitting) return;
            event.preventDefault();
            event.returnValue = '';
        });
        document.addEventListener('click', (event) => {
            const link = event.target.closest('a[href]');
            if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target === '_blank' || link.hasAttribute('download')) return;
            const url = new URL(link.href, location.href);
            if (url.origin === location.origin && url.pathname === location.pathname && url.search === location.search && url.hash) return;
            if (dirty && !submitting) {
                if (!window.confirm('Saqlanmagan o‘zgarishlar bor. Saqlamasdan chiqasizmi?')) event.preventDefault();
                else dirty = false;
            }
        });
    });
};

document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-admin-section-open], [data-admin-error-link]');
    if (!link) return;
    const target = document.getElementById(link.hash.slice(1));
    if (!target) return;
    event.preventDefault();
    const section = target.closest('.admin-form-section') || target;
    window.dispatchEvent(new CustomEvent('admin-section-open', { detail: section.id }));
    requestAnimationFrame(() => requestAnimationFrame(() => {
        target.scrollIntoView({ behavior: 'instant', block: 'start' });
        if (link.hasAttribute('data-admin-error-link')) target.querySelector('input:not([type="hidden"]), select, textarea, [tabindex]')?.focus({ preventScroll: true });
    }));
});

document.addEventListener('DOMContentLoaded', bootAdminUi);
document.addEventListener('livewire:init', bootAdminUi);
