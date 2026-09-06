Alpine.data('supportUnreadBadge', (url) => ({
    count: 0,
    async init() {
        try {
            const r = await fetch(url, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });
            if (!r.ok) return;
            const j = await r.json();
            this.count = Number(j.count || 0);
        } catch (e) {}
    },
}));
