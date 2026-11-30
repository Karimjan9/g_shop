import '../../scss/_workspace-theme.scss';
import '../../scss/login.scss';

// Login needs two small controls; the workspace's Livewire runtime loads after login.
const password = document.getElementById('password');
const passwordToggle = document.querySelector('.admin-login-password-toggle');
passwordToggle?.addEventListener('click', () => {
    const visible = password.type === 'password';
    password.type = visible ? 'text' : 'password';
    passwordToggle.setAttribute('aria-pressed', String(visible));
    passwordToggle.querySelector('span').textContent = visible ? 'Yashirish' : 'Ko‘rish';
});

const themeToggle = document.querySelector('[data-admin-theme-toggle]');
const applyTheme = (value) => {
    const theme = value === 'nocturne' ? 'nocturne' : 'atelier';
    document.documentElement.dataset.theme = theme;
    document.documentElement.style.colorScheme = theme === 'nocturne' ? 'dark' : 'light';
    document.querySelector('meta[name="theme-color"]').content = theme === 'nocturne' ? '#271e22' : '#800827';
    themeToggle.dataset.activeTheme = theme;
    themeToggle.setAttribute('aria-pressed', String(theme === 'nocturne'));
};
applyTheme(document.documentElement.dataset.theme);
themeToggle.addEventListener('click', () => {
    const theme = document.documentElement.dataset.theme === 'nocturne' ? 'atelier' : 'nocturne';
    applyTheme(theme);
    try { localStorage.setItem('gulzoda-admin-theme', theme); } catch {}
});
