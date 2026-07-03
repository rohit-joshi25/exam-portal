# Recent Implementations (Jul 2026)

This document summarizes feature work, bug fixes, and related file changes from the recent Olympiad registration and exam-management implementation cycle.

For broader architecture context, see [`01-project-overview.md`](01-project-overview.md). For scaling work planned but not yet implemented, see [`05-redis-and-system-scaling.md`](05-redis-and-system-scaling.md).

---

## Summary

- **Olympiad registration** — public 3-step flow, admin manual/bulk registration, export, slots, refunds, per-exam registration windows
- **Payments** — Razorpay, Cashfree, and PayPal with per-school credentials managed by superadmin
- **Question sets** — multiple paper sets (A–F) per exam with shuffle controls in Exam Setup
- **Notifications** — targeted exam publish alerts; SMS/email on registration and slot assignment; student OTP login
- **UI** — superadmin `sa-*` form utilities, welcome portal links redesign, admin registration management UI
- **Bug fixes** — student dashboard orphan attempts, olympiad eligibility mismatch, exam publish namespace error

---

## 1. Olympiad Registration System

### Public flow

Students register via a tokenized public URL (`/olympiad/{token}`):

1. **Details** — contact check, duplicate blocking, student/parent details
2. **Preview** — review and confirm
3. **Payment** — gateway order creation and verification

Additional public routes:

| Route name | Purpose |
|------------|---------|
| `olympiad.register` | Registration form |
| `olympiad.preview` / `olympiad.preview.confirm` | Preview step |
| `olympiad.payment` / `olympiad.payment.order` / `olympiad.payment.verify` | Payment |
| `olympiad.payment.cashfree.return` / `olympiad.payment.paypal.return` | Gateway return URLs |
| `olympiad.payment.failed` | Failed payment handling |
| `olympiad.success` / `olympiad.status` | Post-registration status |
| `olympiad.status.check` | Registration status lookup (reg no + phone) |

**Controller:** `app/Http/Controllers/OlympiadRegistrationController.php`

### Admin management

Admins manage registrations per exam from **Exams → Registrations**:

| Route name | Purpose |
|------------|---------|
| `admin.exams.registrations.index` | List with filters (payment, slot, search) |
| `admin.exams.registrations.create` | Manual register with class roster |
| `admin.exams.registrations.from-students` | Bulk register selected class students |
| `admin.exams.registrations.store` | Single manual entry (external student) |
| `admin.exams.registrations.bulk` / `bulk.store` | CSV paste bulk import |
| `admin.exams.registrations.export` | Excel export (filtered) |
| `admin.exams.registrations.assign-slot` / `bulk-slot` | Slot assignment |
| `admin.exams.registrations.settings` | Fee, open/close window, enabled toggle |
| `admin.exams.registrations.refund` | Mark paid registration as refunded |

**Controller:** `app/Http/Controllers/Admin/ExamRegistrationController.php`

### Class roster (manual register)

The manual register page shows all students in the exam's class with registration status:

- **Registered** — paid or admin-paid; checkbox disabled
- **Payment pending / failed** — existing entry; cannot re-register
- **Not registered** — selectable for bulk register
- **No phone on file** — cannot register until phone is added in Students

Search by name, phone, admission number, or email. Optional slot assignment applies to all selected students.

**Views:** `resources/views/admin/exams/registrations/create.blade.php`, `_form.blade.php`, `index.blade.php`, `bulk.blade.php`

### Business logic

`app/Services/ExamRegistrationService.php` handles:

- `saveDetails`, `confirmPreview`, `markPaid`, `markAdminPaid`, `markPaymentFailed`, `markRefunded`
- `createManualRegistration`, `createManualRegistrationFromUser`
- `assignSlot`, `findExisting`, `ensureUserAccount` (auto-provisions student login with optional `must_change_password`)
- `notifyPublishedExamIfNeeded` — in-app exam notification when registration completes after exam is already published

**Models:** `app/Models/ExamRegistration.php`, `app/Models/ExamSlot.php`

**Support:** `app/Support/OlympiadRegistrationNumber.php`

**Export:** `app/Exports/ExamRegistrationsExport.php`

**Migration:** `database/migrations/2026_06_28_000001_create_olympiad_registration_tables.php`

---

## 2. Payment Gateways

### Supported gateways

`app/Services/PaymentGatewayService.php` dispatches per school's active gateway:

| Gateway | Create order | Verify / capture |
|---------|--------------|------------------|
| Razorpay | `createRazorpayOrder` | `verifyRazorpayPayment` (HMAC signature) |
| Cashfree | `createCashfreeOrder` | `verifyCashfreePayment` (sandbox/production) |
| PayPal | `createPaypalOrder` | `capturePaypalOrder` (OAuth + approve flow) |

Free registrations (₹0 fee) are auto-marked paid without gateway interaction.

### Per-school credentials

Superadmin configures credentials per school:

- **Controller:** `app/Http/Controllers/SuperAdmin/SchoolPaymentCredentialController.php`
- **View:** `resources/views/superadmin/schools/payment-credentials.blade.php`
- **Model:** `app/Models/AdminPaymentGatewayCredential.php`
- **Migration:** `database/migrations/2026_06_28_000002_move_payment_credentials_to_schools.php`

Cashfree environment (sandbox/production) and PayPal currency are configurable. Existing secrets are preserved when fields are left blank on update.

**Payment UI:** `resources/views/olympiad/payment.blade.php`

---

## 3. Question Sets (A–F)

Exams can use multiple question sets instead of a single paper.

### Configuration (Admin → Exam Setup → Questions)

- Toggle **Multiple Question Sets**
- Set count (A–F)
- **Shuffle Set Assignment** — random set per student
- **Shuffle Within Set** — randomize question order inside assigned set
- Per-set question selection tabs

Shuffle options were **removed** from Exam Create/Edit and centralized in Exam Setup.

### Runtime behavior

- `app/Services/ExamQuestionSetService.php` — set codes, question resolution, attempt set assignment
- `app/Models/Exam.php` — `use_question_sets`, `question_sets`, `shuffle_set_assignment`, `shuffle_within_sets`
- `app/Models/ExamAttempt.php` — `assigned_set_code`
- `app/Http/Controllers/Student/ExamController.php` — resolves questions per attempt
- `app/Support/ExamPayloadCache.php` — cached payload respects question sets

**Migration:** `database/migrations/2026_06_25_100000_add_question_sets_to_exams_table.php`

**Views:** `resources/views/admin/exams/setup.blade.php`, `show.blade.php`, `create.blade.php`, `edit.blade.php`

---

## 4. Notifications

### Exam publish (in-app)

`app/Services/ExamNotificationService.php`:

- **Olympiad exams** — notify only students with `paid` or `admin_paid` registration (`user_id` set)
- **Regular exams** — notify all students in the exam's class (unchanged)
- **Post-publish registration** — student receives exam notification when they register after exam is already published (deduplicated)

Triggered from `app/Observers/ExamObserver.php` on status change to `published`.

### Olympiad SMS and email

`app/Services/OlympiadNotificationService.php`:

- Registration confirmed — SMS + email (student and parent); login credentials for new accounts
- Slot assigned — SMS + email when admin assigns exam slot

**Mailables:** `app/Mail/OlympiadRegistrationConfirmed.php`, `app/Mail/OlympiadSlotAssigned.php`

### Student OTP login

`app/Http/Controllers/Student/Auth/OtpLoginController.php`:

- `login.otp.send` — 6-digit OTP, cached 10 minutes (throttled)
- `login.otp.verify` — login; honors `must_change_password` redirect

**SMS:** `app/Services/SmsService.php` — uses `SMS_API_KEY` and `SMS_SENDER_ID` environment variables.

> Note: Admin and superadmin login OTP uses email (`AdminOtpMail`, `SuperAdminOtpMail`), not SMS.

---

## 5. Superadmin / Admin UI

### Superadmin `sa-*` form utilities

- **CSS:** `resources/css/superadmin-forms.css` (imported in `resources/css/app.css`)
- Classes: `sa-page`, `sa-card`, `sa-input`, `sa-btn-primary`, `sa-alert-success`, etc.

Used on:

- `resources/views/superadmin/schools/payment-credentials.blade.php`
- `resources/views/superadmin/settings/welcome-portal-links.blade.php`
- `resources/views/superadmin/settings/partials/welcome-portal-link-row.blade.php`

### Welcome portal links

Superadmin configures homepage portal links (status check, olympiad registration URLs):

- **Controller:** `app/Http/Controllers/SuperAdmin/WelcomePortalLinksController.php`
- **Consumption:** `resources/views/welcome.blade.php`
- Tips panel at top; scrollable preview; sort order support

### Admin registration UI

- Filter bar (search, payment status, slot)
- Export Excel button
- Payment status badges
- Refund and slot assignment actions
- **CSS helpers:** `resources/css/admin-dashboard-theme.css` (`admin-btn-secondary`, `admin-filter-bar`, `admin-list-table`, `admin-badge`, etc.)

---

## 6. Bug Fixes

| Issue | Cause | Fix |
|-------|-------|-----|
| Dashboard crash on recent results | `ExamAttempt` referenced deleted `Exam` | `whereHas('exam')` in `DashboardController`; `@continue` guard in `dashboard.blade.php` |
| Publish error: `ExamQuestionSetService` not found | Missing import in `ExamPayloadCache` | Added `use App\Services\ExamQuestionSetService` |
| Start Exam redirects to empty `/student/exams` | Dashboard showed olympiad exams to unregistered class students; `live()` blocked them | Dashboard query aligned with `ExamController@index` — olympiad only for paid registrants |
| Exam notification to whole class | `ExamObserver` notified all class students on publish | `ExamNotificationService` targets paid registrants for olympiad exams |

**Files:** `app/Http/Controllers/Student/DashboardController.php`, `resources/views/student/dashboard.blade.php`, `app/Support/ExamPayloadCache.php`, `app/Observers/ExamObserver.php`

---

## 7. Key Files Index

### Added

| File | Purpose |
|------|---------|
| `app/Services/ExamRegistrationService.php` | Registration business logic |
| `app/Services/ExamNotificationService.php` | Targeted exam publish notifications |
| `app/Services/ExamQuestionSetService.php` | Question set resolution |
| `app/Services/PaymentGatewayService.php` | Multi-gateway payments |
| `app/Services/OlympiadNotificationService.php` | Olympiad SMS/email |
| `app/Services/SmsService.php` | SMS API wrapper |
| `app/Exports/ExamRegistrationsExport.php` | Excel export |
| `app/Support/OlympiadRegistrationNumber.php` | Registration number generation |
| `resources/css/superadmin-forms.css` | Superadmin form utilities |
| `database/migrations/2026_06_25_100000_add_question_sets_to_exams_table.php` | Question sets schema |
| `database/migrations/2026_06_28_000001_create_olympiad_registration_tables.php` | Olympiad tables |
| `database/migrations/2026_06_28_000002_move_payment_credentials_to_schools.php` | School payment credentials |
| `database/migrations/2026_06_28_000003_add_must_change_password_to_users_table.php` | Force password change flag |
| `resources/views/olympiad/*` | Public registration views |
| `resources/views/admin/exams/registrations/*` | Admin registration views |

### Modified (high impact)

| File | Change |
|------|--------|
| `app/Http/Controllers/OlympiadRegistrationController.php` | Full public registration + payment flow |
| `app/Http/Controllers/Admin/ExamRegistrationController.php` | Admin registration management + class roster |
| `app/Http/Controllers/Admin/ExamController.php` | Question set setup integration |
| `app/Http/Controllers/Student/ExamController.php` | Per-attempt set resolution |
| `app/Http/Controllers/Student/DashboardController.php` | Olympiad eligibility alignment |
| `app/Models/Exam.php` | Question set + registration fields |
| `app/Models/ExamAttempt.php` | `assigned_set_code` |
| `app/Observers/ExamObserver.php` | Delegates student notifications to service |
| `app/Support/ExamPayloadCache.php` | Question set aware caching |
| `routes/web.php` | Olympiad, registration, OTP routes |
| `resources/views/admin/exams/setup.blade.php` | Question sets UI |
| `resources/views/welcome.blade.php` | Portal links from settings |

---

## 8. Architecture Flow

```mermaid
flowchart TD
    subgraph olympiad [OlympiadRegistration]
        PublicReg[PublicRegisterFlow]
        AdminReg[AdminManualBulkRegister]
        Payment[PaymentGatewayService]
    end
    subgraph notify [Notifications]
        ExamNotif[ExamNotificationService]
        OlympNotif[OlympiadNotificationService]
    end
    PublicReg --> Payment
    AdminReg --> ExamRegistrationService
    Payment --> ExamRegistrationService
    ExamRegistrationService --> OlympNotif
    ExamPublish[ExamPublished] --> ExamNotif
    ExamNotif -->|olympiad| PaidRegistrants[PaidRegistrantsOnly]
    ExamNotif -->|regular| ClassStudents[ClassStudents]
```

---

## 9. Environment Variables

| Variable | Used by | Purpose |
|----------|---------|---------|
| `SMS_API_KEY` | `SmsService` | SMS provider auth key |
| `SMS_SENDER_ID` | `SmsService` | SMS sender ID |

Payment gateway credentials are stored per school in the database (superadmin panel), not in `.env`.

---

## 10. Out of Scope / Planned

The following was discussed but is **not implemented** in this cycle:

- Production scaling for ~1 lakh concurrent students
- Redis for cache, sessions, and queues
- Replacing high-frequency live-exam polling
- Database index tuning and staged load tests

See [`05-redis-and-system-scaling.md`](05-redis-and-system-scaling.md) for the scaling plan and operational notes.
