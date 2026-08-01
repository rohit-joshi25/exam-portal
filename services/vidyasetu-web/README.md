# Vidyasetu Web (Laravel Blade UI)

Port **3013** — browser-facing portals (marketing, student, admin, superadmin).

| Item | Value |
|------|-------|
| Port | `3013` |
| Stack | Laravel + Blade (React/Node deferred) |
| Talks to | BFFs `:3015` / `:3016` / `:3017` + identity for login |

## Run

```bash
cp .env.example .env
composer install
php artisan key:generate
# ensure database/database.sqlite exists if using file sqlite
php artisan serve --host=127.0.0.1 --port=3013
```

## Owns / does not own

**Owns:** Blade UI, session cookie holding JWT, BFF HTTP clients  
**Does not own:** domain DB, business APIs, `INTERNAL_SERVICE_KEY` in browser  

Phase plan: `docs/vidyasetu-web-phases.md` (ticks update every slice)  
Short pointer: `PHASES.md`
