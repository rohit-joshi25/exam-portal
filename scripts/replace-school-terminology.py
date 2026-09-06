#!/usr/bin/env python3
"""Replace user-facing 'school' copy with 'institution' in Blade views and flash messages."""

from __future__ import annotations

import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent

VIEW_DIRS = [
    ROOT / "resources" / "views",
]

CONTROLLER_FILES = list((ROOT / "app" / "Http" / "Controllers").rglob("*.php"))
SERVICE_FILES = [
    ROOT / "app" / "Services" / "AdminWelcomeNotificationService.php",
    ROOT / "app" / "Services" / "OlympiadNotificationService.php",
    ROOT / "app" / "Services" / "ExamNotificationService.php",
    ROOT / "app" / "Console" / "Commands" / "AlertIntegritySpikes.php",
]

# Longest phrases first to avoid partial double-replacement.
REPLACEMENTS: list[tuple[str, str]] = [
    ("Schools without a school admin", "Institutions without an institution admin"),
    ("Create School Admin &amp; Complete Setup", "Create Institution Admin &amp; Complete Setup"),
    ("Create School Admin & Complete Setup", "Create Institution Admin & Complete Setup"),
    ("School Exam Default Instructions", "Institution Exam Default Instructions"),
    ("school default instructions", "institution default instructions"),
    ("School payment gateway credentials", "Institution payment gateway credentials"),
    ("School Admin Created Successfully", "Institution Admin Created Successfully"),
    ("School Admin Updated Successfully", "Institution Admin Updated Successfully"),
    ("School profile updated successfully", "Institution profile updated successfully"),
    ("School saved as draft successfully", "Institution saved as draft successfully"),
    ("School updated successfully. Please update Admin details.", "Institution updated successfully. Please update Admin details."),
    ("No School Admin found. Please create one.", "No Institution Admin found. Please create one."),
    ("Create your first school", "Create your first institution"),
    ("Browse, filter, and manage schools on the platform.", "Browse, filter, and manage institutions on the platform."),
    ("Platform activity across schools, exams, olympiads, and support.", "Platform activity across institutions, exams, olympiads, and support."),
    ("Students, staff, exams, and olympiad registrations per school.", "Students, staff, exams, and olympiad registrations per institution."),
    ("Allowed (school admins can enable per exam)", "Allowed (institution admins can enable per exam)"),
    ("No exam-specific or school default instructions were found for this exam.", "No exam-specific or institution default instructions were found for this exam."),
    ("Mobile and tablet access is not allowed for your school or this exam.", "Mobile and tablet access is not allowed for your institution or this exam."),
    ("Only School Admin can manage monitoring blocks.", "Only Institution Admin can manage monitoring blocks."),
    ("Please select a school to transfer to.", "Please select an institution to transfer to."),
    ("Ask the school admin to submit a new staff request with a fresh email and mobile.", "Ask the institution admin to submit a new staff request with a fresh email and mobile."),
    ("School service is temporarily unavailable. Please try again later.", "Institution service is temporarily unavailable. Please try again later."),
    ("Unable to create school admin.", "Unable to create institution admin."),
    ("Unable to create school.", "Unable to create institution."),
    ("Unable to update school.", "Unable to update institution."),
    ("Unable to update school profile.", "Unable to update institution profile."),
    ("Unable to update school status.", "Unable to update school status."),  # keep generic message below
    ("School status updated.", "Institution status updated."),
    ("School not found.", "Institution not found."),
    ("School Management", "Institution Management"),
    ("School Analytics", "Institution Analytics"),
    ("School Admin Panel", "Admin Panel"),
    ("Edit School Admin", "Edit Institution Admin"),
    ("Create School Admin", "Create Institution Admin"),
    ("School Admin", "Institution Admin"),
    ("School Settings", "Institution Settings"),
    ("School Profile", "Institution Profile"),
    ("School details", "Institution details"),
    ("School admin", "Institution admin"),
    ("school admin", "institution admin"),
    ("School overview", "Institution overview"),
    ("School status", "Institution status"),
    ("School name", "Institution name"),
    ("School code", "Institution code"),
    ("School Logo", "Institution Logo"),
    ("School 360", "Institution 360"),
    ("All Schools", "All Institutions"),
    ("Add School", "Add Institution"),
    ("Add school", "Add institution"),
    ("No schools found", "No institutions found"),
    ("No schools yet.", "No institutions yet."),
    ("No school admin assigned yet.", "No institution admin assigned yet."),
    ("No school admin", "No institution admin"),
    ("Create school admin", "Create institution admin"),
    ("Total schools", "Total institutions"),
    ("Top schools by students", "Top institutions by students"),
    ("Top schools by exams", "Top institutions by exams"),
    ("School overview", "Institution overview"),
    ("School Reports", "Institution Reports"),
    ("School Report", "Institution Report"),
    ("School Suspension", "Institution Suspension"),
    ("Suspension Control", "Suspension Control"),  # no change
    ("Select School", "Select Institution"),
    ("Filter by school", "Filter by institution"),
    ("School filter", "Institution filter"),
    ("School-wise", "Institution-wise"),
    ("Per-school", "Per-institution"),
    ("per school", "per institution"),
    ("School type", "Institution type"),
    ("School Types", "Institution Types"),
    ("School Suspension Control", "Institution Suspension Control"),
    ("School Insights", "Institution Insights"),
    ("School Health", "Institution Health"),
    ("School Integrity", "Institution Integrity"),
    ("← School Analytics", "← Institution Analytics"),
    ('aria-label="School Management"', 'aria-label="Institution Management"'),
    ("School Management", "Institution Management"),
    ("Schools Report", "Institutions Report"),
    ("Schools without", "Institutions without"),
    ("schools without", "institutions without"),
    ("Schools", "Institutions"),
    ("schools", "institutions"),
    ("School", "Institution"),
    ("school", "institution"),
]

# Lines/patterns we must not modify (code identifiers).
SKIP_SUBSTRINGS = [
    "$school",
    "->school",
    "school_id",
    "schools.",
    "schools/",
    "schools*",
    "schools'",
    "'schools'",
    '"schools"',
    "school_admin",
    "schools-nav",
    "school-360",
    "superadmin-schools",
    "isSchoolActive",
    "canManageSchools",
    "SchoolController",
    "SchoolService",
    "SchoolInsights",
    "SchoolSettings",
    "SchoolPayment",
    "CheckSchoolActive",
    "schoolsByBoard",
    "schoolsByType",
    "topSchools",
    "schoolRows",
    "schoolInstructions",
    "instructionSource",
    "'school'",
    '"school"',
    "exam_type",
    ".school-name",
    "schoolLogo",
    "hasSchoolLogo",
    "schoolName",
    "storeSchoolAdmin",
    "updateSchoolAdmin",
    "createSchoolAdmin",
    "settings.school",
    "admin.settings.school",
    "superadmin.schools",
    "route('superadmin.schools",
    'route("superadmin.schools',
    "schools.partials",
    "schools/create",
    "schools/edit",
    "schools/show",
    "schools/index",
    "schools/analytics",
    "schools/suspension",
    "schools/insights",
    "schools/payment",
    "schools/create-admin",
    "schools/edit-admin",
    "emails/school_admin_created",
    "school_admin_created",
    "QbClass",
    "schools table",
    "schools table",
    "schools allow",
    "allow_mobile_exam",
    "schools?->",
    "user()->school",
    "auth()->user()->school",
    "auth('admin')->user()->school",
    "school?->",
    "school->",
    "foreach ($school",
    "forelse ($school",
    "@forelse($school",
    "function ($school",
    "statusMeta($school",
    "statusBadge($school",
    "analytics.show', $school",
    "payment-credentials', $school",
    "edit-admin', $school",
    "create-admin', $school",
    "edit', $school",
    "show', $school",
    "toggle-suspension', $school",
    "['school_id'",
    "school_id =>",
    "name=\"school_id\"",
    "value=\"school_admin\"",
    "=== 'school_admin'",
    "role') === 'school_admin'",
    "schools.export",
    "reports.schools",
    "superadmin.reports.schools",
    "exportSchools",
    "schoolsBy",
    "school_admin_count",
    "paid_no_slot",
    "SchoolInsightsService",
    "School::",
    "use App\\Models\\School",
    "use App\\Services\\School",
    "schools as $school",
    "schools->",
    "($schools",
    "$schools",
    "schools nav",
    "schools-nav",
    "include('superadmin.schools",
    "@include('superadmin.schools",
    "schools.partials.schools-nav",
    "schools.partials.insights-nav",
    "schools/insights",
    "schools/school-360",
    "settings/school",
    "admin/settings/school",
    "School details",  # will be replaced before this check... actually we replace in content
]

def should_skip_line(line: str) -> bool:
    stripped = line.strip()
    if stripped.startswith("//") and "School" not in line and "school" not in line:
        return False
    for token in SKIP_SUBSTRINGS:
        if token in line:
            return True
    return False


def apply_replacements(content: str) -> tuple[str, int]:
    changes = 0
    lines = content.splitlines(keepends=True)
    out: list[str] = []

    for line in lines:
        if should_skip_line(line):
            out.append(line)
            continue

        new_line = line
        for old, new in REPLACEMENTS:
            if old in new_line:
                count = new_line.count(old)
                new_line = new_line.replace(old, new)
                changes += count
        out.append(new_line)

    return "".join(out), changes


def collect_files() -> list[Path]:
    files: list[Path] = []
    for d in VIEW_DIRS:
        files.extend(d.rglob("*.blade.php"))
    files.extend(CONTROLLER_FILES)
    files.extend(SERVICE_FILES)
    return sorted(set(files))


def main() -> None:
    total_changes = 0
    touched: list[tuple[Path, int]] = []

    for path in collect_files():
        original = path.read_text(encoding="utf-8")
        updated, count = apply_replacements(original)
        if count and updated != original:
            path.write_text(updated, encoding="utf-8")
            touched.append((path, count))
            total_changes += count

    print(f"Updated {len(touched)} files ({total_changes} replacements)")
    for path, count in touched[:30]:
        print(f"  {path.relative_to(ROOT)}: {count}")
    if len(touched) > 30:
        print(f"  ... and {len(touched) - 30} more")


if __name__ == "__main__":
    main()
