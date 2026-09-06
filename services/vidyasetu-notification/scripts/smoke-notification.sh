#!/usr/bin/env bash
set -euo pipefail

BASE="${BASE_URL:-http://127.0.0.1:3017}"
KEY="${INTERNAL_SERVICE_KEY:-change-me-shared-internal-key}"

echo "== health =="
curl -sS "$BASE/health" | tee /tmp/notif-health.json
echo

echo "== 403 without key =="
code=$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$BASE/api/v1/events" -H 'Content-Type: application/json' -d '{"event":"noop"}')
echo "status=$code"
test "$code" = "403"

echo "== events registration.paid (mail may log) =="
curl -sS -X POST "$BASE/api/v1/events" \
  -H "Content-Type: application/json" \
  -H "X-OEMS-Internal-Key: $KEY" \
  -d '{"event":"registration.paid","registration_id":1,"exam_id":1,"name":"Smoke","email":"smoke@example.com","is_new_account":false}' \
  | tee /tmp/notif-event.json
echo

echo "== email endpoint =="
curl -sS -X POST "$BASE/api/v1/notifications/email" \
  -H "Content-Type: application/json" \
  -H "X-OEMS-Internal-Key: $KEY" \
  -d '{"to":"smoke@example.com","subject":"Smoke","body":"hello from notification-service"}' \
  | tee /tmp/notif-email.json
echo

echo "OK"
