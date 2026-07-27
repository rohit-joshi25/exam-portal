# OEMS Platform Memory

Last updated: 2026-07-27

## Service status updates

- `vidyasetu-reporting` (`3010`): **Created**. Security logs + report analytics APIs. Monolith SuperAdmin/Admin security logs and report summaries fail-hard via `ReportingServiceClient`. Identity can POST `/api/v1/events/auth`. `SecurityLogger` writes via reporting (fire-and-forget). Admin exam-detail/violation evidence still monolith.
- `vidyasetu-platform` (`3008`): Created earlier — health + microservice `/health` aggregation; SuperAdmin dashboard system health fail-hard.
- `vidyasetu-registration` (`3009`), `vidyasetu-settings` (`3011`), `vidyasetu-student` (`3012`): Fail-hard wiring completed earlier.

## Env notes

- `REPORTING_SERVICE_PREFER_FALLBACK=false`
- `PLATFORM_SERVICE_PREFER_FALLBACK=false`
- Identity optional: `REPORTING_SERVICE_URL=http://...:3010`

## Remaining from port map

- `vidyasetu-web` (`3013`) — not created
