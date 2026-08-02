# OEMS Platform Memory

Last updated: 2026-08-02 (admin+student PDF gaps filled for DevOps handoff)

## Source of truth

- **Repo/ownership map:** `OEMS-microservices-repo-code-mapping.pdf`
- **Ports:** `serice&portnumber.jpeg` only (`3000–3013`). Do not invent ports.
- **Web phases:** `docs/vidyasetu-web-phases.md`

## Rule

App-dev implements **only** what PDF lists. Ports / Kafka / Helm = ops.

## Admin `:3005` + Student `:3012` (PDF complete for handoff)

- **admin:** staff CRUD/block, roles-permissions matrix, admins, requests, sub-SA
- **student:** admin roster+delete, SA cross-school+transfer+bulk+delete, admin elearning CRUD, portal APIs
- Staff onboarding wizard still **school-service** (`staff_requests`) — PDF/monolith flow

## notification

- Scaffold exists; **port TBD** (not on port-map). Kafka = DevOps.

## App-dev still open

- web phases, monolith→BFF cutover, wire monolith Blade to new SA student / elearning / roles APIs if not already
