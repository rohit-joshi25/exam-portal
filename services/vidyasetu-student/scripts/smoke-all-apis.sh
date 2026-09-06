#!/usr/bin/env bash
# Full student-service API curl matrix (admin + student + superadmin).
#
# Run on the shared host (or any machine that can reach identity :3001 + student :3012):
#   export INTERNAL_SERVICE_KEY='…'   # required
#   ./scripts/smoke-all-apis.sh
#
# Optional env:
#   STUDENT_BASE   default http://127.0.0.1:3012
#   IDENTITY_BASE  default http://127.0.0.1:3001
#   ADMIN_EMAIL / ADMIN_PASSWORD
#   SA_EMAIL / SA_PASSWORD
#   STUDENT_EMAIL / STUDENT_PASSWORD
#   OTP            default 123456 (static OTP on shared host)
#   SHOW_BODY=1    print JSON bodies (default on)
#   KEEP_CREATED=1 skip cleanup of create/delete fixtures

set -uo pipefail

STUDENT_BASE="${STUDENT_BASE:-http://127.0.0.1:3012}"
IDENTITY_BASE="${IDENTITY_BASE:-http://127.0.0.1:3001}"
KEY="${INTERNAL_SERVICE_KEY:-${AUTH_INTERNAL_SERVICE_KEY:-}}"
ADMIN_EMAIL="${ADMIN_EMAIL:-rohitjoshiofficial2899@gmail.com}"
ADMIN_PASSWORD="${ADMIN_PASSWORD:-SmokeAdmin!234}"
SA_EMAIL="${SA_EMAIL:-govindkrsingh0605@gmail.com}"
SA_PASSWORD="${SA_PASSWORD:-Ic9j3Ali7p4OsLMz}"
STUDENT_EMAIL="${STUDENT_EMAIL:-webrtc.smoke@test.local}"
STUDENT_PASSWORD="${STUDENT_PASSWORD:-SmokeStudent!234}"
OTP="${OTP:-123456}"
SHOW_BODY="${SHOW_BODY:-1}"
KEEP_CREATED="${KEEP_CREATED:-0}"

if [[ -z "$KEY" ]]; then
  if [[ -f "${HOME}/backend/vidyasetu-student/.env" ]]; then
    KEY=$(grep -E '^INTERNAL_SERVICE_KEY=' "${HOME}/backend/vidyasetu-student/.env" | head -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//')
  fi
fi
if [[ -z "$KEY" ]]; then
  echo "ERROR: set INTERNAL_SERVICE_KEY (or run where ~/backend/vidyasetu-student/.env exists)" >&2
  exit 1
fi

H_JSON=(-H "Content-Type: application/json" -H "Accept: application/json" -H "X-OEMS-Internal-Key: ${KEY}")
H_KEY=(-H "Accept: application/json" -H "X-OEMS-Internal-Key: ${KEY}")

pass=0
fail=0
TS=$(date +%s)
WORKDIR=$(mktemp -d)
trap 'rm -rf "$WORKDIR"' EXIT
BODY_FILE="${WORKDIR}/body.json"
RESULTS_FILE="${WORKDIR}/results.jsonl"
: >"$RESULTS_FILE"

json_get() {
  python3 -c "import sys,json; d=json.load(sys.stdin); print(($1) or '')" 2>/dev/null || true
}

login_otp() {
  local actor="$1" email="$2" password="$3"
  local login_path verify_path
  case "$actor" in
    admin) login_path=/api/v1/admin/login; verify_path=/api/v1/admin/otp/verify ;;
    superadmin) login_path=/api/v1/superadmin/login; verify_path=/api/v1/superadmin/otp/verify ;;
    *) echo "bad actor $actor" >&2; return 1 ;;
  esac
  local login
  login=$(curl -sS -X POST "${IDENTITY_BASE}${login_path}" "${H_JSON[@]}" \
    -d "{\"email\":\"${email}\",\"password\":\"${password}\"}")
  local challenge
  challenge=$(printf '%s' "$login" | json_get "d.get('challenge_id')")
  if [[ -z "$challenge" ]]; then
    echo "ERROR: ${actor} login failed: $login" >&2
    return 1
  fi
  local verify
  verify=$(curl -sS -X POST "${IDENTITY_BASE}${verify_path}" "${H_JSON[@]}" \
    -d "{\"challenge_id\":\"${challenge}\",\"otp\":\"${OTP}\"}")
  printf '%s' "$verify" | json_get "d.get('token') or d.get('access_token') or (d.get('tokens') or {}).get('access_token')"
}

login_student() {
  local login
  login=$(curl -sS -X POST "${IDENTITY_BASE}/api/v1/student/login" "${H_JSON[@]}" \
    -d "{\"email\":\"${STUDENT_EMAIL}\",\"password\":\"${STUDENT_PASSWORD}\"}")
  local token
  token=$(printf '%s' "$login" | json_get "d.get('token') or d.get('access_token')")
  if [[ -n "$token" ]]; then
    printf '%s' "$token"
    return 0
  fi
  local challenge
  challenge=$(printf '%s' "$login" | json_get "d.get('challenge_id')")
  if [[ -z "$challenge" ]]; then
    echo "ERROR: student login failed: $login" >&2
    return 1
  fi
  local verify
  verify=$(curl -sS -X POST "${IDENTITY_BASE}/api/v1/student/otp/verify" "${H_JSON[@]}" \
    -d "{\"challenge_id\":\"${challenge}\",\"otp\":\"${OTP}\"}")
  printf '%s' "$verify" | json_get "d.get('token') or d.get('access_token')"
}

call() {
  local name="$1" method="$2" path="$3" token="${4:-}" data="${5:-}" expect="${6:-200 201 204}"
  local url="${STUDENT_BASE}${path}"
  local args=(-sS -o "$BODY_FILE" -w "%{http_code}" -X "$method" "${H_KEY[@]}")
  [[ -n "$token" ]] && args+=(-H "Authorization: Bearer ${token}")
  if [[ -n "$data" ]]; then
    args+=(-H "Content-Type: application/json" -d "$data")
  fi
  local code
  code=$(curl "${args[@]}" "$url" || echo "000")
  local ok=0
  for e in $expect; do
    [[ "$code" == "$e" ]] && ok=1 && break
  done
  if [[ $ok -eq 1 ]]; then
    pass=$((pass + 1))
    printf 'PASS  %s  %s\n' "$code" "$name"
  else
    fail=$((fail + 1))
    printf 'FAIL  %s  %s\n' "$code" "$name"
  fi
  if [[ "$SHOW_BODY" == "1" ]]; then
    python3 - "$name" "$method" "$url" "$code" "$BODY_FILE" <<'PY' | tee -a "$RESULTS_FILE" >/dev/null
import json, sys
name, method, url, code, path = sys.argv[1:6]
raw = open(path, encoding="utf-8", errors="replace").read()
try:
    body = json.loads(raw) if raw else None
except Exception:
    body = {"_raw": raw[:2000]}

def scrub(o):
    if isinstance(o, dict):
        out = {}
        for k, v in o.items():
            if k == "download_url" and isinstance(v, str) and len(v) > 80:
                out[k] = "<signed-url>"
            else:
                out[k] = scrub(v)
        return out
    if isinstance(o, list):
        return [scrub(x) for x in o]
    return o

rec = {"name": name, "method": method, "url": url, "status": int(code), "body": scrub(body)}
print(json.dumps(rec, ensure_ascii=False))
print(json.dumps(rec, indent=2, ensure_ascii=False), file=sys.stderr)
PY
  fi
  # expose last body for ID extraction
  LAST_BODY=$(cat "$BODY_FILE" 2>/dev/null || true)
}

call_multipart() {
  local name="$1" path="$2" token="$3"
  shift 3
  local url="${STUDENT_BASE}${path}"
  local code
  code=$(curl -sS -o "$BODY_FILE" -w "%{http_code}" -X POST "${H_KEY[@]}" \
    -H "Authorization: Bearer ${token}" "$@" "$url" || echo "000")
  if [[ "$code" == "200" || "$code" == "201" ]]; then
    pass=$((pass + 1))
    printf 'PASS  %s  %s\n' "$code" "$name"
  else
    fail=$((fail + 1))
    printf 'FAIL  %s  %s\n' "$code" "$name"
  fi
  if [[ "$SHOW_BODY" == "1" ]]; then
    python3 - "$name" "$url" "$code" "$BODY_FILE" <<'PY' | tee -a "$RESULTS_FILE" >/dev/null
import json, sys
name, url, code, path = sys.argv[1:5]
raw = open(path, encoding="utf-8", errors="replace").read()
try:
    body = json.loads(raw) if raw else None
except Exception:
    body = {"_raw": raw[:2000]}
rec = {"name": name, "method": "POST", "url": url, "status": int(code), "body": body}
print(json.dumps(rec, ensure_ascii=False))
print(json.dumps(rec, indent=2, ensure_ascii=False), file=sys.stderr)
PY
  fi
  LAST_BODY=$(cat "$BODY_FILE" 2>/dev/null || true)
}

echo "== auth =="
AT=$(login_otp admin "$ADMIN_EMAIL" "$ADMIN_PASSWORD") || exit 1
SAT=$(login_otp superadmin "$SA_EMAIL" "$SA_PASSWORD") || exit 1
ST=$(login_student) || exit 1
echo "tokens: admin=${#AT} sa=${#SAT} student=${#ST}"

# Resolve fixture IDs from live APIs / defaults
PROFILE=$(curl -sS "${H_KEY[@]}" -H "Authorization: Bearer ${ST}" "${STUDENT_BASE}/api/v1/student/profile")
SID=$(printf '%s' "$PROFILE" | json_get "d.get('profile',{}).get('id')")
SGRADE=$(printf '%s' "$PROFILE" | json_get "d.get('profile',{}).get('grade') or '12'")
SSCHOOL=$(printf '%s' "$PROFILE" | json_get "d.get('profile',{}).get('school_id') or 1")
[[ -z "$SID" ]] && SID=3
[[ -z "$SGRADE" || "$SGRADE" == "None" ]] && SGRADE=12

# Ensure grade set for elearning class routes
call "PUT admin/students/{id} (ensure grade)" PUT "/api/v1/admin/students/${SID}" "$AT" \
  "{\"grade\":\"${SGRADE}\",\"phone_number\":\"9999900001\",\"address\":\"Curl Smoke Address\"}"

RESULTS=$(curl -sS "${H_KEY[@]}" -H "Authorization: Bearer ${ST}" "${STUDENT_BASE}/api/v1/student/results")
ATTEMPT=$(printf '%s' "$RESULTS" | python3 -c "import sys,json;d=json.load(sys.stdin); items=d.get('data') or d.get('results') or []; print(items[0].get('id') if items else '')" 2>/dev/null || true)
[[ -z "$ATTEMPT" ]] && ATTEMPT=3

EL=$(curl -sS "${H_KEY[@]}" -H "Authorization: Bearer ${AT}" "${STUDENT_BASE}/api/v1/admin/elearning" \
  | python3 -c "import sys,json;d=json.load(sys.stdin); rows=d.get('data') or d.get('contents') or d.get('elearnings') or [];
print(next((r.get('id') for r in rows if (r.get('pdf_file') or '').startswith('media:')), rows[0]['id'] if rows else ''))" 2>/dev/null || true)

OTHER_SCHOOL=3
echo "fixtures: SID=$SID GRADE=$SGRADE SCHOOL=$SSCHOOL ATTEMPT=$ATTEMPT EL=$EL"
echo

echo "== health =="
call "GET /health" GET "/health" "" ""

echo "== admin students =="
call "GET admin/students" GET "/api/v1/admin/students" "$AT"
call "GET admin/students/next-admission-number" GET "/api/v1/admin/students/next-admission-number" "$AT"
call "GET admin/students/{id}" GET "/api/v1/admin/students/${SID}" "$AT"
call "PUT admin/students/{id}" PUT "/api/v1/admin/students/${SID}" "$AT" \
  "{\"grade\":\"${SGRADE}\",\"phone_number\":\"9999900001\",\"address\":\"Curl Smoke Address\"}"
call "POST admin/students/{id}/profile" POST "/api/v1/admin/students/${SID}/profile" "$AT" \
  "{\"phone_number\":\"9999900001\",\"address\":\"Curl Smoke Address\",\"grade\":\"${SGRADE}\",\"section\":\"A\"}"
call "POST admin/students/batch-grade" POST "/api/v1/admin/students/batch-grade" "$AT" \
  "{\"student_ids\":[${SID}],\"grade\":\"${SGRADE}\"}"
call "POST admin/students/bulk-profiles" POST "/api/v1/admin/students/bulk-profiles" "$AT" \
  "{\"profiles\":[{\"id\":${SID},\"phone_number\":\"9999900001\",\"address\":\"Curl Smoke Address\",\"grade\":\"${SGRADE}\"}]}"

NEMAIL="curl.smoke.${TS}@test.local"
call "POST admin/students" POST "/api/v1/admin/students" "$AT" \
  "{\"name\":\"Curl Smoke\",\"email\":\"${NEMAIL}\",\"password\":\"TempPass!234\",\"phone_number\":\"9876543210\",\"address\":\"Somewhere\",\"grade\":\"10\",\"section\":\"A\"}" \
  "200 201"
CID=$(printf '%s' "$LAST_BODY" | json_get "d.get('student',{}).get('id') or d.get('id')")

cat >"${WORKDIR}/bulk.csv" <<CSV
name,email,password,phone_number,address,grade,section
Bulk Smoke,bulk.smoke.${TS}@test.local,TempPass!234,9876543212,Addr,10,A
CSV
call_multipart "admin/students/bulk-import" "/api/v1/admin/students/bulk-import" "$AT" \
  -F "file=@${WORKDIR}/bulk.csv;type=text/csv"

if [[ -n "$CID" ]]; then
  call "POST admin/students/{id}/password/reset" POST "/api/v1/admin/students/${CID}/password/reset" "$AT" \
    '{"password":"TempPass!999","password_confirmation":"TempPass!999"}'
fi

echo "== admin elearning =="
call "GET admin/elearning" GET "/api/v1/admin/elearning" "$AT"
printf '%%PDF-1.1\n1 0 obj<<>>endobj\ntrailer<<>>\n%%%%EOF\n' >"${WORKDIR}/smoke.pdf"
call_multipart "admin/elearning" "/api/v1/admin/elearning" "$AT" \
  -F "class_id=${SGRADE}" -F "topic=CurlSmoke ${TS}" -F "pdf_file=@${WORKDIR}/smoke.pdf;type=application/pdf"
EL_NEW=$(printf '%s' "$LAST_BODY" | json_get "d.get('content',{}).get('id')")
[[ -n "$EL_NEW" ]] && EL="$EL_NEW"

if [[ -n "$EL" ]]; then
  call "GET admin/elearning/{id}" GET "/api/v1/admin/elearning/${EL}" "$AT"
  call "GET admin/elearning/{id}/download-url" GET "/api/v1/admin/elearning/${EL}/download-url" "$AT"
  call "PUT admin/elearning/{id}" PUT "/api/v1/admin/elearning/${EL}" "$AT" \
    '{"topic":"CurlSmoke Updated"}'
fi

# second elearning only for delete cleanup
call_multipart "admin/elearning (to-delete)" "/api/v1/admin/elearning" "$AT" \
  -F "class_id=${SGRADE}" -F "topic=ToDelete ${TS}" -F "pdf_file=@${WORKDIR}/smoke.pdf;type=application/pdf"
EL_DEL=$(printf '%s' "$LAST_BODY" | json_get "d.get('content',{}).get('id')")

echo "== student =="
call "GET student/dashboard" GET "/api/v1/student/dashboard" "$ST"
call "GET student/profile" GET "/api/v1/student/profile" "$ST"
call "PUT student/profile" PUT "/api/v1/student/profile" "$ST" \
  '{"phone_number":"9888877777","address":"Student Addr"}'
call "GET student/instructions" GET "/api/v1/student/instructions" "$ST"
call "GET student/elearning" GET "/api/v1/student/elearning" "$ST"
call "GET student/elearning/classes/{class}" GET "/api/v1/student/elearning/classes/${SGRADE}" "$ST"
if [[ -n "$EL" ]]; then
  call "GET student/elearning/{id}/download-url" GET "/api/v1/student/elearning/${EL}/download-url" "$ST"
fi
call "GET student/results" GET "/api/v1/student/results" "$ST"
call "GET student/exams/history" GET "/api/v1/student/exams/history" "$ST"
if [[ -n "$ATTEMPT" ]]; then
  call "GET student/results/{attempt}" GET "/api/v1/student/results/${ATTEMPT}" "$ST"
  call "GET student/results/{attempt}/marksheet" GET "/api/v1/student/results/${ATTEMPT}/marksheet" "$ST"
fi

# Seed notification via API if list empty is hard; mark-all / sound still work
call "GET student/notifications" GET "/api/v1/student/notifications" "$ST"
call "GET student/notifications/unread-count" GET "/api/v1/student/notifications/unread-count" "$ST"
call "GET student/notifications/sound-preference" GET "/api/v1/student/notifications/sound-preference" "$ST"
call "POST student/notifications/sound-preference" POST "/api/v1/student/notifications/sound-preference" "$ST" \
  '{"tone":"chime"}'
call "POST student/notifications/mark-all-read" POST "/api/v1/student/notifications/mark-all-read" "$ST" '{}'

NOTIF=$(printf '%s' "$(curl -sS "${H_KEY[@]}" -H "Authorization: Bearer ${ST}" "${STUDENT_BASE}/api/v1/student/notifications")" \
  | python3 -c "import sys,json;d=json.load(sys.stdin); items=d.get('data') or []; print(items[0]['id'] if items else '')" 2>/dev/null || true)
if [[ -n "$NOTIF" ]]; then
  call "POST student/notifications/{id}/unread" POST "/api/v1/student/notifications/${NOTIF}/unread" "$ST" '{}'
  call "POST student/notifications/{id}/read" POST "/api/v1/student/notifications/${NOTIF}/read" "$ST" '{}'
  call "DELETE student/notifications/{id}" DELETE "/api/v1/student/notifications/${NOTIF}" "$ST"
else
  echo "SKIP  notification id routes (no notifications for student)"
fi

echo "== superadmin =="
# Create a disposable student for SA lifecycle if CID missing
if [[ -z "$CID" ]]; then
  call "POST admin/students (sa fixture)" POST "/api/v1/admin/students" "$AT" \
    "{\"name\":\"Curl SA\",\"email\":\"curl.sa.${TS}@test.local\",\"password\":\"TempPass!234\",\"phone_number\":\"9876543210\",\"address\":\"Somewhere\",\"grade\":\"10\"}" \
    "200 201"
  CID=$(printf '%s' "$LAST_BODY" | json_get "d.get('student',{}).get('id')")
fi

call "GET superadmin/students" GET "/api/v1/superadmin/students" "$SAT"
call "GET superadmin/students/{id}" GET "/api/v1/superadmin/students/${SID}" "$SAT"
if [[ -n "$CID" ]]; then
  call "POST superadmin/students/{id}/transfer" POST "/api/v1/superadmin/students/${CID}/transfer" "$SAT" \
    "{\"school_id\":${OTHER_SCHOOL}}"
  call "POST superadmin/students/{id}/toggle-status" POST "/api/v1/superadmin/students/${CID}/toggle-status" "$SAT" '{}'
  call "POST superadmin/students/bulk-action" POST "/api/v1/superadmin/students/bulk-action" "$SAT" \
    "{\"selected_students\":[${CID}],\"action\":\"unblock\"}"
fi

echo "== cleanup =="
if [[ "$KEEP_CREATED" != "1" ]]; then
  [[ -n "$CID" ]] && call "DELETE superadmin/students/{id}" DELETE "/api/v1/superadmin/students/${CID}" "$SAT"
  [[ -n "$EL_DEL" ]] && call "DELETE admin/elearning/{id}" DELETE "/api/v1/admin/elearning/${EL_DEL}" "$AT"
fi

OUT_JSON="${OUT_JSON:-./student-api-curl-results-${TS}.json}"
if [[ "$SHOW_BODY" == "1" && -s "$RESULTS_FILE" ]]; then
  python3 - "$RESULTS_FILE" "$OUT_JSON" <<'PY'
import json, sys
rows = [json.loads(l) for l in open(sys.argv[1]) if l.strip()]
json.dump({"count": len(rows), "results": rows}, open(sys.argv[2], "w"), indent=2, ensure_ascii=False)
print(f"wrote {sys.argv[2]} ({len(rows)} responses)", file=sys.stderr)
PY
fi

echo
echo "==== SUMMARY pass=${pass} fail=${fail} ===="
[[ "$fail" -eq 0 ]]
