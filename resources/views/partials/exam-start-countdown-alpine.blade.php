Alpine.data('examStartCountdown', (startsAtUnix) => ({
    startsAt: Number(startsAtUnix) * 1000,
    remaining: 0,
    timer: null,
    get showHours() {
        return this.remaining >= 3600;
    },
    get urgent() {
        return this.remaining > 0 && this.remaining <= 300;
    },
    get hh() {
        return String(Math.floor(Math.max(0, this.remaining) / 3600)).padStart(2, '0');
    },
    get mm() {
        return String(Math.floor((Math.max(0, this.remaining) % 3600) / 60)).padStart(2, '0');
    },
    get ss() {
        return String(Math.max(0, this.remaining) % 60).padStart(2, '0');
    },
    get label() {
        return this.showHours
            ? `${this.hh}:${this.mm}:${this.ss}`
            : `${this.mm}:${this.ss}`;
    },
    get human() {
        const s = Math.max(0, this.remaining);
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        const sec = s % 60;
        if (s <= 300) {
            return m > 0 ? `${m}m ${String(sec).padStart(2, '0')}s` : `${sec}s`;
        }
        if (h > 0) {
            return m > 0 ? `${h}h ${m}m` : `${h}h`;
        }
        return `${Math.max(1, m)}m`;
    },
    tick() {
        this.remaining = Math.max(0, Math.floor((this.startsAt - Date.now()) / 1000));
        if (this.remaining <= 0) {
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
            }
            window.location.reload();
            return;
        }
        if (!this.timer) {
            this.timer = setInterval(() => this.tick(), 1000);
        }
    },
}));
