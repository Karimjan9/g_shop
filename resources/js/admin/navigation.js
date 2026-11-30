export const adminWorkspaceNavigation = (group = null) => ({
    sidebarOpen: false,
    navQuery: '',
    navGroup: group,
    normalizeNavigation(value) {
        return String(value).toLocaleLowerCase().replace(/['‘’ʻʼ`]/g, '').replace(/\s+/g, ' ').trim();
    },
    navMatches(value) {
        const haystack = this.normalizeNavigation(value);
        return this.normalizeNavigation(this.navQuery).split(' ').every(word => haystack.includes(word));
    },
    navHasMatches(entries) {
        return entries.some(entry => this.navMatches(entry));
    },
    navGroupOpen(value) {
        return Boolean(this.navQuery.trim()) || this.navGroup === value;
    },
    toggleNavGroup(value) {
        if (this.navQuery.trim()) return;
        this.navGroup = this.navGroup === value ? null : value;
    },
});
