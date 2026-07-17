#!/usr/bin/env python3
"""Full identity-service feature suite against a running instance."""

from __future__ import annotations

import json
import sys
import urllib.error
import urllib.request
from typing import Any

BASE = "http://127.0.0.1:3001"
KEY = "change-me-shared-internal-key"
OTP = "123456"  # local env fixed OTP
REDIS_CONTAINER = "vidyasetu-redis"
REDIS_CACHE_DB = "1"

PASS = 0
FAIL = 0
RESULTS: list[tuple[str, bool, str]] = []


def clear_rate_and_otp_locks() -> None:
    """Drop Laravel throttle + OTP send locks so the suite can exercise many logins."""
    import subprocess

    subprocess.run(
        [
            "docker",
            "exec",
            REDIS_CONTAINER,
            "redis-cli",
            "-n",
            REDIS_CACHE_DB,
            "FLUSHDB",
        ],
        check=False,
        capture_output=True,
    )


def record(name: str, ok: bool, detail: str = "") -> None:
    global PASS, FAIL
    if ok:
        PASS += 1
        print(f"  PASS  {name}" + (f" — {detail}" if detail else ""))
    else:
        FAIL += 1
        print(f"  FAIL  {name} — {detail}")
    RESULTS.append((name, ok, detail))


def req(
    method: str,
    path: str,
    body: dict | None = None,
    auth: str | None = None,
    internal: bool = True,
) -> tuple[int, Any]:
    headers = {"Accept": "application/json", "Content-Type": "application/json"}
    if internal:
        headers["X-OEMS-Internal-Key"] = KEY
    if auth:
        headers["Authorization"] = f"Bearer {auth}"
    data = None if body is None else json.dumps(body).encode()
    request = urllib.request.Request(BASE + path, data=data, headers=headers, method=method)
    try:
        with urllib.request.urlopen(request, timeout=30) as resp:
            raw = resp.read().decode()
            return resp.status, (json.loads(raw) if raw else None)
    except urllib.error.HTTPError as e:
        raw = e.read().decode()
        try:
            parsed = json.loads(raw) if raw else None
        except json.JSONDecodeError:
            parsed = raw
        return e.code, parsed


def expect_status(name: str, status: int, expected: int | set[int], body: Any = None) -> bool:
    expected_set = {expected} if isinstance(expected, int) else expected
    ok = status in expected_set
    detail = f"HTTP {status}"
    if body is not None and isinstance(body, dict):
        detail += f" body_keys={list(body.keys())[:6]}"
    record(name, ok, detail if not ok or True else detail)
    return ok


def main() -> int:
    print("\n=== OPS ===")
    s, b = req("GET", "/health", internal=False)
    expect_status("health", s, 200)
    record("health.redis_ok", isinstance(b, dict) and b.get("redis") == "ok", str(b))

    s, b = req("GET", "/.well-known/jwks.json", internal=False)
    expect_status("jwks", s, 200)
    record("jwks.has_key", isinstance(b, dict) and len(b.get("keys", [])) >= 1, str(b)[:120])

    s, _ = req("POST", "/api/v1/student/login", {"email": "x@y.com", "password": "x"}, internal=False)
    expect_status("internal_key_required", s, 403)

    # ---------- STUDENT ----------
    print("\n=== STUDENT ===")
    s, login = req(
        "POST",
        "/api/v1/student/login",
        {"email": "e2e.student@example.com", "password": "Password123!"},
    )
    ok = expect_status("student.login", s, 200) and isinstance(login, dict) and login.get("success") is True
    student_token = login.get("token") if ok else None
    student_refresh = login.get("refresh_token") if ok else None
    record("student.login.has_tokens", bool(student_token and student_refresh))

    s, bad = req(
        "POST",
        "/api/v1/student/login",
        {"email": "e2e.student@example.com", "password": "wrong"},
    )
    expect_status("student.login_bad_password", s, 401)

    s, me = req("GET", "/api/v1/student/me", auth=student_token)
    expect_status("student.me", s, 200)
    record("student.me.email", isinstance(me, dict) and me.get("email") == "e2e.student@example.com")

    s, _ = req("POST", "/api/v1/student/otp/send", {"phone": "9876543210"})
    expect_status("student.otp_send", s, 200)

    s, otp_login = req(
        "POST",
        "/api/v1/student/otp/verify",
        {"phone": "9876543210", "otp": OTP},
    )
    ok = expect_status("student.otp_verify", s, 200) and isinstance(otp_login, dict) and otp_login.get("success")
    otp_token = otp_login.get("token") if ok else student_token
    otp_refresh = otp_login.get("refresh_token") if ok else student_refresh

    # force password change path: set flag via DB is done in seed; login then force-change
    s, force_login = req(
        "POST",
        "/api/v1/student/login",
        {"email": "e2e.force@example.com", "password": "Password123!"},
    )
    expect_status("student.force_user_login", s, 200)
    force_token = force_login.get("token") if isinstance(force_login, dict) else None
    record(
        "student.force_claim",
        isinstance(force_login, dict)
        and force_login.get("user", {}).get("must_change_password") is True,
    )
    s, _ = req(
        "POST",
        "/api/v1/student/password/force-change",
        {"password": "NewForcePass1!", "password_confirmation": "NewForcePass1!"},
        auth=force_token,
    )
    expect_status("student.force_password_change", s, 200)

    # profile password change via OTP
    s, pw_send = req(
        "POST",
        "/api/v1/student/password/change/send",
        {
            "current_password": "Password123!",
            "password": "StudentNewPass1!",
            "password_confirmation": "StudentNewPass1!",
        },
        auth=otp_token,
    )
    ok = expect_status("student.pw_change_send", s, 200)
    challenge = pw_send.get("challenge_id") if isinstance(pw_send, dict) else None
    record("student.pw_change_challenge", bool(challenge), str(challenge))

    s, _ = req("POST", "/api/v1/student/password/change/resend", auth=otp_token)
    expect_status("student.pw_change_resend", s, 200)

    s, _ = req(
        "POST",
        "/api/v1/student/password/change/verify",
        {"challenge_id": challenge, "otp": OTP},
        auth=otp_token,
    )
    expect_status("student.pw_change_verify", s, 200)

    s, relogin = req(
        "POST",
        "/api/v1/student/login",
        {"email": "e2e.student@example.com", "password": "StudentNewPass1!"},
    )
    expect_status("student.login_new_password", s, 200)
    student_token = relogin.get("token") if isinstance(relogin, dict) else student_token
    student_refresh = relogin.get("refresh_token") if isinstance(relogin, dict) else student_refresh

    # ---------- TOKEN ----------
    print("\n=== TOKEN ===")
    s, intro = req("POST", "/api/v1/token/introspect", {"token": student_token})
    expect_status("token.introspect_active", s, 200)
    record("token.introspect.active_true", isinstance(intro, dict) and intro.get("active") is True)

    s, refreshed = req("POST", "/api/v1/token/refresh", {"refresh_token": student_refresh})
    ok = expect_status("token.refresh", s, 200)
    new_refresh = refreshed.get("refresh_token") if ok and isinstance(refreshed, dict) else None
    student_token = refreshed.get("token") if ok and isinstance(refreshed, dict) else student_token

    s, _ = req("POST", "/api/v1/token/refresh", {"refresh_token": student_refresh})
    expect_status("token.refresh_old_revoked", s, 401)

    s, _ = req(
        "POST",
        "/api/v1/student/logout",
        {"refresh_token": new_refresh},
        auth=student_token,
    )
    expect_status("student.logout", s, 204)

    s, intro2 = req("POST", "/api/v1/token/introspect", {"token": student_token})
    record("token.introspect_after_logout", isinstance(intro2, dict) and intro2.get("active") is False, str(intro2))

    # ---------- ADMIN ----------
    print("\n=== ADMIN ===")
    s, admin_login = req(
        "POST",
        "/api/v1/admin/login",
        {"email": "e2e.admin@example.com", "password": "Password123!"},
    )
    ok = expect_status("admin.login_challenge", s, 200)
    admin_challenge = admin_login.get("challenge_id") if isinstance(admin_login, dict) else None
    record("admin.login.challenge_id", bool(admin_challenge), str(admin_challenge))

    s, admin_tokens = req(
        "POST",
        "/api/v1/admin/otp/verify",
        {"challenge_id": admin_challenge, "otp": OTP},
    )
    ok = expect_status("admin.otp_verify", s, 200)
    admin_token = admin_tokens.get("token") if ok and isinstance(admin_tokens, dict) else None
    admin_refresh = admin_tokens.get("refresh_token") if ok and isinstance(admin_tokens, dict) else None

    s, _ = req("POST", "/api/v1/admin/otp/send", {"email": "e2e.admin@example.com"})
    expect_status("admin.otp_send", s, 200)

    s, _ = req("POST", "/api/v1/admin/otp/send", {"email": "missing@example.com"})
    expect_status("admin.otp_send_anti_enum", s, 200)

    s, _ = req("POST", "/api/v1/admin/otp/mobile/send", {"mobile": "9123456780"})
    expect_status("admin.mobile_otp_send", s, 200)

    s, admin_mobile = req(
        "POST",
        "/api/v1/admin/otp/mobile/verify",
        {"mobile": "9123456780", "otp": OTP},
    )
    ok = expect_status("admin.mobile_otp_verify", s, 200)
    if ok and isinstance(admin_mobile, dict) and admin_mobile.get("token"):
        admin_token = admin_mobile["token"]
        admin_refresh = admin_mobile.get("refresh_token")

    s, ame = req("GET", "/api/v1/admin/me", auth=admin_token)
    expect_status("admin.me", s, 200)
    record("admin.me.role", isinstance(ame, dict) and ame.get("role") == "school_admin")

    # reset student password (student id from seed)
    student_id = None
    # re-login student with new password to get id via me — already known from seed script output file
    try:
        with open("/tmp/identity_e2e_ids.json") as f:
            ids = json.load(f)
            student_id = ids.get("student_id")
    except OSError:
        student_id = None

    if student_id:
        s, _ = req(
            "POST",
            f"/api/v1/admin/students/{student_id}/password/reset",
            {"password": "ResetByAdmin1!", "must_change_password": True},
            auth=admin_token,
        )
        expect_status("admin.reset_student_password", s, 200)
        clear_rate_and_otp_locks()
        s, _ = req(
            "POST",
            "/api/v1/student/login",
            {"email": "e2e.student@example.com", "password": "ResetByAdmin1!"},
        )
        expect_status("student.login_after_admin_reset", s, 200)
    else:
        record("admin.reset_student_password", False, "missing student_id")

    s, apw = req(
        "POST",
        "/api/v1/admin/password/change/send",
        {
            "current_password": "Password123!",
            "password": "AdminNewPass1!",
            "password_confirmation": "AdminNewPass1!",
        },
        auth=admin_token,
    )
    expect_status("admin.pw_change_send", s, 200)
    ach = apw.get("challenge_id") if isinstance(apw, dict) else None
    s, _ = req(
        "POST",
        "/api/v1/admin/password/change/verify",
        {"challenge_id": ach, "otp": OTP},
        auth=admin_token,
    )
    expect_status("admin.pw_change_verify", s, 200)

    s, _ = req("POST", "/api/v1/admin/logout", {"refresh_token": admin_refresh}, auth=admin_token)
    expect_status("admin.logout", s, 204)

    # ---------- SUPERADMIN ----------
    print("\n=== SUPERADMIN ===")
    s, reg = req(
        "POST",
        "/api/v1/superadmin/register",
        {
            "name": "E2E Super",
            "email": "e2e.super2@example.com",
            "password": "Password123!",
            "mobile": "9000000002",
            "role": "superadmin",
        },
    )
    expect_status("superadmin.register", s, {201, 422})  # 422 if already exists from prior run

    s, sa_login = req(
        "POST",
        "/api/v1/superadmin/login",
        {"email": "e2e.super@example.com", "password": "Password123!"},
    )
    ok = expect_status("superadmin.login_challenge", s, 200)
    sa_challenge = sa_login.get("challenge_id") if isinstance(sa_login, dict) else None

    s, sa_tokens = req(
        "POST",
        "/api/v1/superadmin/otp/verify",
        {"challenge_id": sa_challenge, "otp": OTP},
    )
    ok = expect_status("superadmin.otp_verify", s, 200)
    sa_token = sa_tokens.get("token") if ok and isinstance(sa_tokens, dict) else None
    sa_refresh = sa_tokens.get("refresh_token") if ok and isinstance(sa_tokens, dict) else None

    s, _ = req("POST", "/api/v1/superadmin/otp/send", {"email": "e2e.super@example.com"})
    expect_status("superadmin.otp_send", s, 200)

    s, anti = req("POST", "/api/v1/superadmin/otp/mobile/send", {"mobile": "9999999999"})
    expect_status("superadmin.mobile_anti_enum", s, 200)
    record(
        "superadmin.mobile_anti_enum_no_is_active",
        isinstance(anti, dict) and "is_active" not in anti,
        str(anti),
    )

    s, _ = req("POST", "/api/v1/superadmin/otp/mobile/send", {"mobile": "9000000001"})
    expect_status("superadmin.mobile_otp_send", s, 200)
    s, sa_mob = req(
        "POST",
        "/api/v1/superadmin/otp/mobile/verify",
        {"mobile": "9000000001", "otp": OTP},
    )
    ok = expect_status("superadmin.mobile_otp_verify", s, 200)
    if ok and isinstance(sa_mob, dict) and sa_mob.get("token"):
        sa_token = sa_mob["token"]
        sa_refresh = sa_mob.get("refresh_token")

    s, sme = req("GET", "/api/v1/superadmin/me", auth=sa_token)
    expect_status("superadmin.me", s, 200)

    admin_id = None
    try:
        with open("/tmp/identity_e2e_ids.json") as f:
            admin_id = json.load(f).get("admin_id")
    except OSError:
        pass

    if admin_id:
        s, _ = req(
            "POST",
            f"/api/v1/superadmin/admins/{admin_id}/password/reset",
            {"password": "AdminResetBySA1!"},
            auth=sa_token,
        )
        expect_status("superadmin.reset_admin_password", s, 200)
        clear_rate_and_otp_locks()
        # login admin with new password → challenge
        s, al2 = req(
            "POST",
            "/api/v1/admin/login",
            {"email": "e2e.admin@example.com", "password": "AdminResetBySA1!"},
        )
        expect_status("admin.login_after_sa_reset", s, 200)
        ch2 = al2.get("challenge_id") if isinstance(al2, dict) else None
        if not ch2:
            clear_rate_and_otp_locks()
            s, al2 = req(
                "POST",
                "/api/v1/admin/login",
                {"email": "e2e.admin@example.com", "password": "AdminResetBySA1!"},
            )
            ch2 = al2.get("challenge_id") if isinstance(al2, dict) else None
        s, _ = req("POST", "/api/v1/admin/otp/verify", {"challenge_id": ch2, "otp": OTP})
        expect_status("admin.otp_after_sa_reset", s, 200)
    else:
        record("superadmin.reset_admin_password", False, "missing admin_id")

    s, spw = req(
        "POST",
        "/api/v1/superadmin/password/change/send",
        {
            "current_password": "Password123!",
            "password": "SuperNewPass1!",
            "password_confirmation": "SuperNewPass1!",
        },
        auth=sa_token,
    )
    expect_status("superadmin.pw_change_send", s, 200)
    sch = spw.get("challenge_id") if isinstance(spw, dict) else None
    s, _ = req(
        "POST",
        "/api/v1/superadmin/password/change/verify",
        {"challenge_id": sch, "otp": OTP},
        auth=sa_token,
    )
    expect_status("superadmin.pw_change_verify", s, 200)

    s, _ = req("POST", "/api/v1/superadmin/logout", {"refresh_token": sa_refresh}, auth=sa_token)
    expect_status("superadmin.logout", s, 204)

    print("\n=== SUMMARY ===")
    print(f"Passed: {PASS}  Failed: {FAIL}  Total: {PASS + FAIL}")
    if FAIL:
        print("\nFailed cases:")
        for name, ok, detail in RESULTS:
            if not ok:
                print(f"  - {name}: {detail}")
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
