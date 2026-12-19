# MJG Legal Rewrite Design

Date: 2026-12-19
Status: proposed for approval

## Context and intent

MJG Legal is a Laravel + Inertia + Vue application for tracking cooperation agreements, company documents, principal documents, and drafting/review requests at Medquest. The current codebase works but is difficult to reason about:

- `app/helpers.php` declares ~28 global functions used at ~200 call sites.
- One `AgreementController` (936 lines) dispatches 15 unrelated mutations through `POST /agreements` with an `action` field.
- Domain rules (expiry bands, drafting sort order, doc-number suggestions, import parsing, export layout, notification channels) are interleaved across large static services and raw query builders.
- `EnsureMedquestDatabase` mutates the production schema and clears caches on ordinary web requests.
- Authorization and input handling are repeated inline; there are no FormRequests or Policies.

The user's goal is a cleaner system with the same behavior and same stack, not a redesign and not a feature change.

## Goals

- Rewrite the application from scratch **in place** on the same repository and same tech stack.
- Preserve every existing feature, route/redirect surface, table/column contract, and observable behavior listed in the parity checklist below.
- Make module boundaries explicit: enums, models, policies, FormRequests, thin controllers, single-purpose write actions, domain services, and thin Vue pages.
- Introduce `spatie/laravel-permission` as the role/permission layer (approved during design review), replacing ad-hoc role checks while keeping record-level scoping in Policies.
- Keep existing production MySQL data usable without data migration or column renames.
- Make the existing feature test suite (ported as a parity acceptance gate) pass before removing legacy code.
- Remove global helpers, runtime schema mutation middleware, raw action-dispatch endpoints, and duplicated frontend permission logic.

## Non-goals

- No visual redesign; keep Basecoat CSS + Tailwind v4 styling and existing page layouts.
- No new product features or workflow changes.
- No changes to existing Medquest table/column names or data model semantics; the only schema addition is the five standard Spatie Permission tables.
- No new Composer or npm packages beyond the current lockfiles and `spatie/laravel-permission`.
- No queue workers or async mail infrastructure; notification sending stays synchronous as today.
- No REST/JSON API for third-party clients.
- No multi-tenancy, localization framework, or pagination redesign.

## Anti-goals (failure conditions even if code "cleans up")

- A feature, edge case, URL bookmark, or email behavior from the inventory silently disappears.
- Existing MySQL rows become unreadable or need manual SQL after deployment.
- A production request can still alter schema or clear compiled views/opcache.
- Vue components decide role/permission rules that should be server-enforced.
- Tests are weakened or deleted merely to make the rewrite pass.

## Constraints and fixed decisions

- Stack stays: PHP 8.3+, Laravel 13, Inertia Laravel 3, Vue 3.5, Inertia Vue 3, Basecoat CSS 1.4, Tailwind CSS 4, Vite 8, PHPUnit 12, Pint. Existing composer/npm dependencies unchanged except adding `spatie/laravel-permission` (^8.6; v8.6.5 supports Laravel 13 / PHP 8.3).
- Table and column names stay exactly as today (see Data model). Existing production database is the deployment target.
- Existing GET page URLs and legacy redirect behavior stay (`/`, `/agreements`, `/create`, `/edit/{id}`, `/detail/{id}`, `/import`, `/export`, `/notifications`, `/smtp-settings`, `/user-approvals`, `/login`, `/register`, `/register-pending`, `/logout`, `/dashboard`, cron endpoints).
- Existing route names used by tests/redirects are kept where possible: `home`, `login`, `login.submit`, `register`, `register.pending`, `logout`, `password.change`, `dashboard`, `agreements.index`, `agreements.create`, `agreements.store`, `agreements.edit`, `agreements.update`, `agreements.detail`, `agreements.upload`, `import.*`, `export.index`, `notifications.*`, `smtp.*`, `user.approvals.*`, `cron.*`.
- Auth behavior, flash message contract (`session('medquest_flash') => {type, message}`), and English UI status/expiry labels are preserved.
- Uploads continue to live under `public/assets/uploads/` with `file_attachment` storing only the filename. Logos remain at `public/assets/img/logo_medquest.png`.
- Dates are stored as `Y-m-d`, displayed via `DD MMM YYYY`, and accepted in `dd/mm/yyyy` (plus flexible separators in parsing and Excel serial dates in import).

## Approaches considered and choice

1. **Clean rewrite in place (chosen).** Build the new modules alongside legacy code, port the existing tests as a parity gate, switch routes/controllers module by module, then delete helpers and legacy services. Same repo/stack/schema. Higher up-front effort, but the result is actually clean and behavior is verifiable.
2. **Incremental refactor module by module.** Lower risk of regressions, but keeps helpers/controllers alive and tends to preserve accidental coupling; does not deliver the requested clean structure.
3. **Backend API + fresh SPA.** Cleanest separation but requires redesigning pages, auth/session semantics, and duplicate Inertia behavior; violates the "same stack, no redesign" constraint.

The user picked option 1.

## Target architecture

### Directory / module map

```
app/
  Enums/                       DocType, ProcessStatus, UserRole, AccountStatus, ExpiryBand, NotificationMilestone, HistoryAction
  Models/                      User, Department, Agreement, AgreementHistory, EmailNotification,
                               NotificationRecipient, SmtpSetting
  Policies/                    AgreementPolicy, UserPolicy, NotificationPolicy
  Http/
    Controllers/               Auth, Agreement, AgreementMutation (or resource actions), Import, Export,
                               Notification, SmtpSetting, UserApproval, Cron, LegacyRedirect
    Middleware/                HandleInertiaRequests (only app middleware)
    Requests/                  one per write action (grouped by domain)
  Actions/Agreements/          CreateAgreement, UpdateAgreement, DeleteAgreement, BulkDeleteAgreements,
                               RecordAgreementNote, UpdateProcessStatus, FillDocumentNumber,
                               UpdateDraftingDates, UploadAgreementFile, AddDepartment
  Actions/Users/               CreateAccount, ApproveAccount, RejectAccount, DeleteAccount, SetRole,
                               UpdateDepartments, ChangePassword
  Actions/Notifications/       AddRecipient, ToggleRecipient, DeleteRecipient, ClearLogs, RunNotificationScan
  Services/
    Agreements/                AgreementQuery, AgreementPresenter, ExpiryCalculator, DateFormatter
    DraftingReview/            ParentLinkResolver, ChildDocNumberSuggester, DraftingSort, DraftingPayload
    Import/                    WorkbookReader, RowMapper, TemplateBuilder, ImportPreview, ImportExecutor
    Export/                    AgreementReport, DeadlineReport, XlsxWriter
    Notifications/             DeadlineScanner, RecipientResolver, MailSender, MessageBuilder,
                               Channels/{DynamicSmtpChannel, ConfiguredMailerChannel, BrevoChannel,
                                         ResendChannel, RelayChannel}
    Layout/                    LayoutDataBuilder
    Support/                   Flash (set/get session medquest_flash), Xlsx helpers
```

No global helper functions, no static-method god services, no schema checks in request middleware.

### Enums

Backed string enums matching stored values, with label/meta helpers:

- `DocType`: `COOPERATION`, `COMPANY`, `PRINCIPAL`, `DRAFTING_REVIEW` with existing titles (`LOG OF COOPERATION AGREEMENT`, `ORIGINAL COMPANY DOCUMENT`, `LOG OF PRINCIPAL DOCUMENT`, `LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS`).
- `ProcessStatus`: `PENGAJUAN`, `BERJALAN`, `SELESAI`, `CANCELED` with labels `Submission`, `In Progress`, `Completed`, `Canceled`. `CANCELED` only valid for `DRAFTING_REVIEW`.
- `UserRole`: `superadmin`, `admin`, `user` (legacy value; non-privileged doc access scoped by creator/departments, see authorization).
- `AccountStatus`: `pending`, `approved`, `rejected`.
- `ExpiryBand`: ALL, EXPIRED, H90_60, H30_14, H7_3, DEADLINE_ALL, ACTIVE and query/display helpers.
- `NotificationMilestone`: H-90, H-60, H-30, H-14, H-7, H-3, H-1, H-0 with day ranges and `notif_h*_sent_at` column mapping. Note: `H-1` exists in column mapping/stage list but the current scan resolver sends `1-3 -> H-3`, so H-1 is never auto-selected; preserve current behavior.
- `HistoryAction`: `CREATE`, `EDIT`, `ADD_NOTE`, `UPDATE_DATES`, `FILL_DOC_NO`, `STATUS_PENGAJUAN`, `STATUS_BERJALAN`, `STATUS_SELESAI`, `STATUS_CANCELED`.

### Models and policies

Models keep table names, casts, fillable/guarded rules, and relationships (agreements parent/children, histories, emailNotifications; user histories; etc.). Numeric/bool/date casts declared (`effective_date_na`, `expiry_date_na`, `is_active`, `is_read`, dates/datetimes).

Authorization uses `spatie/laravel-permission` for role/permission gates plus Laravel Policies for record-level scope. The package provides RBAC roles/permissions, but does not model department/creator ownership; that stays in policies and query scopes.

- `User` uses `Spatie\Permission\Traits\HasRoles`. Roles: `superadmin`, `admin`, and legacy `user` (existing rows; account-creation UI still only allows `superadmin`/`admin` as today). Seed roles/permissions idempotently and map every existing `users.role` value into Spatie's `model_has_roles`; `users.role` remains as a synchronized legacy column written by the same user actions/seeder, but authorization never reads it.
- `User::allowedDepartments()`: users with `superadmin`/`admin` role always `['ALL']`; otherwise parse `allowed_departments` (`NONE` => `[]`, comma list), falling back to `departemen_default` (`ALL` => `['ALL']`, empty/NONE => `[]`, else split list).
- `User::allowedDocTypes()`: roles holding `use-drafting-review-doc-type` (superadmin/admin) get all four; others get COOPERATION/COMPANY/PRINCIPAL.
- Permissions (names fixed for consistency; `superadmin` gets all):
  | Permission | superadmin | admin | user |
  |---|---|---|---|
  | `manage-agreements` (create/edit/delete/notes/status/drafting dates/upload) | yes | yes | yes (policy-scoped) |
  | `import-agreements` | yes | yes | yes |
  | `export-agreements` | yes | yes | yes |
  | `view-notifications` | yes | yes | yes |
  | `manage-notification-recipients` | yes | yes | yes (policy-scoped) |
  | `use-drafting-review-doc-type` | yes | yes | no |
  | `fill-document-number` | yes | yes | no |
  | `manage-departments` | yes | yes | no |
  | `manage-user-approvals` | yes | no | no |
  | `manage-smtp-settings` | yes | yes | no |
  | `run-notification-scan` | yes | yes | no |
  | `clear-all-notification-logs` | yes | yes | no |

  Permission checks gate privileged actions; policies still enforce record scope and ownership. "Privileged" means superadmin or admin (current `is_superadmin()` behavior). Only Account Approvals (`manage-user-approvals`) is strict superadmin. Current flash wording "Only Superadmin or Admin can fill the Document Number" is accurate.
- `AgreementPolicy::viewAny/view` and an `AgreementQuery::visibleTo(User)` scope implement access scoping:
  - superadmin/admin (privileged): all rows.
  - non-privileged: never `DRAFTING_REVIEW` or null doc_type; if allowedDepartments contains `ALL`, all remaining rows; else rows where `created_by_user_id = user.id` OR `created_by_code = upper(kode_singkatan)` OR `department IN allowedDepartments`.
  - `manage(User, Agreement)` for edit/update/note/status/dates/upload/delete requires `manage-agreements` and the same visibility scope (no extra role restriction today).
  - `destroy/bulkDelete` only affect rows within visibility scope.
- `UserPolicy`: `manageAccounts` (`manage-user-approvals`) superadmin only; cannot delete self; role changes/department updates superadmin only.
- Notification recipient/log policies mirror current rules: privileged full; otherwise add only to allowed departments; toggle/delete allowed when privileged, department ALL, matching allowed department, added_by_user_id = self, or email = own email. Logs visible when privileged, own user_id, own recipient_code, or agreement within visible scope. Clear logs: permission `clear-all-notification-logs` clears all, others clear own `user_id`/recipient_code rows.
- SMTP settings: `manage-smtp-settings` (superadmin/admin). Run scan: `run-notification-scan` (superadmin/admin). Add department: `manage-departments` (superadmin/admin).

All controllers use `auth` middleware except public routes (login, register denial, register-pending, legacy root, cron endpoints). Controllers call `$this->authorize()`/policy checks and FormRequests, then one Action/service, then redirect/Inertia response.

### Routes

Preserve page routes and backend action routes for non-agreement modules as-is. For agreements, keep GET page URLs and replace the `POST /agreements` action dispatcher with explicit endpoints:

| Method | Path | Name | Purpose |
|---|---|---|---|
| GET | `/` | home | legacy `?page=` redirect shim |
| GET/POST | `/login` | login / login.submit | login form/submit |
| GET/POST | `/register` | register | denied, flash restricted-to-superadmin |
| GET | `/register-pending` | register.pending | static pending page |
| GET/POST | `/logout` | logout | logout |
| POST | `/change-password` | password.change | change own password |
| GET | `/dashboard` | dashboard | redirect `/agreements` |
| GET | `/agreements` | agreements.index | dashboard |
| POST | `/agreements` | agreements.store | create agreement |
| GET | `/create` | agreements.create | create form |
| GET | `/edit/{agreement?}` | agreements.edit | edit form (optional id preserved) |
| PATCH | `/agreements/{agreement}` | agreements.update | update agreement |
| GET | `/detail/{agreement?}` | agreements.detail | detail page |
| DELETE | `/agreements/{agreement}` | agreements.destroy | delete within scope |
| POST | `/agreements/bulk-delete` | agreements.bulk-delete | checkbox bulk delete |
| POST | `/agreements/{agreement}/status` | agreements.status.update | process status change + history |
| POST | `/agreements/{agreement}/notes` | agreements.notes.store | add note (+ optional expiry) |
| POST | `/agreements/{agreement}/drafting-dates` | agreements.drafting-dates.update | update 9 drafting date fields |
| POST | `/agreements/{agreement}/document-number` | agreements.document-number.update | superadmin/admin fill doc number |
| POST | `/agreements/{agreement}/file` | agreements.file.store | upload attachment |
| POST | `/departments` | departments.store | superadmin/admin add department |
| GET/POST | `/import` | import.index | import page |
| POST | `/import/preview`, `/import/confirm`, `/import/clear-preview` | import.preview / import.confirm / import.clear | import flow (existing names/paths) |
| GET/POST | `/export` | export.index | export preview; `?download=xlsx` |
| GET/POST | `/notifications` | notifications.index | notifications page (auto-scan on GET, existing behavior) |
| POST | `/notifications/recipients` | notifications.recipients | add recipient |
| POST | `/notifications/recipients/{recipient}/toggle` | notifications.recipients.toggle | toggle active |
| POST | `/notifications/recipients/{recipient}/delete` | notifications.recipients.delete | delete |
| POST | `/notifications/run-now` | notifications.run-now | superadmin/admin force scan |
| POST | `/notifications/clear-logs` | notifications.clear-logs | clear scoped logs |
| GET/POST | `/smtp-settings` | smtp.settings | SMTP page |
| POST | `/smtp-settings/save` | smtp.save | save SMTP |
| POST | `/smtp-settings/test` | smtp.test | test email |
| GET/POST | `/user-approvals` | user.approvals | approvals page |
| POST | `/user-approvals/create-account` | user.approvals.create | create account |
| POST | `/user-approvals/{user}/approve` | user.approvals.approve | approve |
| POST | `/user-approvals/{user}/reject` | user.approvals.reject | reject |
| POST | `/user-approvals/{user}/delete` | user.approvals.delete | delete/reassign |
| POST | `/user-approvals/{user}/role` | user.approvals.role | set superadmin/admin |
| POST | `/user-approvals/{user}/departments` | user.approvals.departments | set allowed departments |
| GET/POST | `/cron_notify.php`, `/cron-notify` | cron.legacy / cron.notify | CSRF-exempt JSON scan shim |

Add legacy compatibility route aliases only if needed for redirects/tests: old `POST /create`, `POST /edit/{id}`, `POST /detail/{id}/upload` may redirect or point to the same action if cheap; the canonical frontend uses the route table above. Existing route names are kept or old route names updated in ported tests as needed. `bootstrap/app.php` keeps CSRF exceptions for cron paths, `/up` health, and JSON rendering expectations; `EnsureMedquestDatabase` is removed.

### Requests, actions, services

FormRequests enforce required fields/messages/validation per doc type, date formats, sanitized department/code, status values, file extensions (pdf/jpg/jpeg/png/doc/docx/xls/xlsx), recipient email, SMTP fields, account fields. On failure, redirect back with input, field errors, and a flash error whose text matches current user-facing validation messages where tests assert them. Successful writes redirect back or to the existing redirect target with flash matching current messages.

Actions are single-purpose, wrap DB writes in transactions, log history atomically where applicable:

- `CreateAgreement`: doc-type-specific derivation (COMPANY/PRINCIPAL customer/product from title etc.; drafting payload dates / `N/A`; effective/expiry NA rules; note prefix/date; created_by_log stamp; draft blank doc-no handling and "forwarded to Bu Fajar" history line; optional upload; initial CREATE history; immediate due notification dispatch if non-NA expiry inside milestone and status not SELESAI/CANCELED). Preserve next `no_urut_dokumen` defaults per type (COOP default max or 730 +1, COMPANY 184+1, PRINCIPAL 0+1, DRAFTING 0+1).
- `UpdateAgreement`: same derivation/validation, history EDIT/STATUS_*, drafting fields, upload, preserve created fields.
- `RecordAgreementNote`: `ADD_NOTE` history, optional new expiry date (with NA semantics preserved).
- `UpdateProcessStatus`: status transition, `tanggal_selesai` default today when SELESAI else null, `STATUS_*` history.
- `FillDocumentNumber`: superadmin only, trim non-empty, update doc number, append creator stamp once to `created_by_log`, `FILL_DOC_NO` history.
- `UpdateDraftingDates`: nine date fields with `_na` => `N/A`, multiline date parsing to Y-m-d lines or `N/A`, invalid date rejection dd/mm/yyyy, `UPDATE_DATES` history.
- `DeleteAgreement`, `BulkDeleteAgreements`: scope-limited deletes (FK cascade histories/email notifications).
- `UploadAgreementFile`: scope-checked, allowed extension, store `doc_{id}_{time}.{ext}` under `public/assets/uploads`, update `file_attachment`.
- `AddDepartment`: superadmin, sanitize code, firstOrCreate.
- User actions preserve approve/reject/role/department rules, recipient creation + approval email + cache clear + auto-scan, and delete reassignment of agreements/histories/recipient `added_by_user_id` to current superadmin. Account creation and role changes update both Spatie roles (`syncRoles`) and the synchronized legacy `users.role` column.

`Services/Agreements/AgreementQuery` builds dashboard/export filters: dept, doc_type (drafting access constraints), expiry band, proses, company, date_field/date_from/date_to with reversed-date swap, `q` across listed fields, `pending_docno=1`, sort options (`default`, newest, oldest, deadline_asc/desc, effective_asc/desc, completed_desc). Default sort uses `COALESCE(no_urut_dokumen,id) ASC, id ASC`; DRAFTING_REVIEW default uses natural drafting comparator (pending blank doc numbers first, `051` < `051.1` < `051.2` < `052`). Rows/presentation expose the same meta/status/expiry labels and counts to the dashboard and export.

`Services/Agreements/ExpiryCalculator` ports `get_days_until_expiry`, `get_expiry_info` (English labels), `get_deadline_schedule`, `get_expiry_band` semantics exactly. `Services/Agreements/DateFormatter` ports dd/mm/yyyy flexible parsing, display `DD MMM YYYY`, optional-date formatting, created-by stamp.

Drafting services port natural doc-number parsing, parent options (drafting docs with non-blank number excluding self, sorted drafting order), validated parent ID (must be DRAFTING_REVIEW and not self), child suggestion (`051` + existing `051.x` => `051.(max+1)` preserving suffix), doc map/suggestions.

### Frontend

Keep the same pages and Basecoat/Tailwind appearance. Thin pages:

- `Auth/Login`, `Auth/RegisterPending`, `Layouts/GuestLayout`, `Layouts/AppLayout`, `Components/FlashMessage`, `Modal`, `ThemeSwitcher` (preserved behavior, including tooltip alignment fix).
- Extract agreement UI into `components/agreements/`: filter bar, status count tabs, table, row actions, note modal, status modal, drafting-dates modal, fill-doc-number modal, add-department modal, delete/bulk-delete controls, form sections (header/location, parties, dates, drafting review fields, note/attachment/log).
- Keep existing page files under `Pages/Agreements|Import|Export|Notifications|Smtp|UserApprovals|Auth` as thin composition shells.
- One props contract per page, server-computed:
  - Shared Inertia props: `auth.user`, `permissions` (`isSuperadmin`, `allowedDocTypes`, `allowedDepartments`, `canManageUsers`, `canManageSmtp`, `canImport`, `canViewDraftingReview`), `flash`, `layout` (current page/dept, sidebar departments, document/process/alert/total/pending-drafting/pending-approval counts, `selectedProses`).
  - Index page: rows, filter values/options, companies, departments, doc type/status/expiry meta, pagination absent as today.
  - Create/Edit: departments, nextNums, allowedDocTypes, selectedDocType, preselectedDept, companyOptions, draftingParents (edit excludes self), agreement payload for edit.
  - Detail: agreement, parent/children info, histories, permissions, companies, departments, draft suggestions/doc map.
  - Import: preview state, upload options, allowed doc types/departments, download-template options.
  - Export: rows/columns/dataset/filters/form metadata/download URL state.
  - Notifications: deadline items, recipients, logs (last 100 scoped), SMTP gateway status, permissions.
  - SMTP settings and User Approvals: current data + permissions.
- Shared composable `useAgreementFilters` for dashboard/export query serialization; components render server permissions and never encode role/doc-type rules themselves. Modals use Inertia form helpers with route endpoints above. Preserve print styles (`window.print`, `print:hidden`) on detail/export pages.

### Scheduler, cron, legacy shims

- Keep `medquest:notify-deadlines` Artisan command and hourly schedule; it calls `DeadlineScanner` and prints the same header/time/count/line format.
- Keep both cron routes returning the same JSON shape (`timestamp`, `sent_count`, `details`), GET/POST, CSRF-exempt, with no auth.
- Keep `LegacyRedirectController` `?page=` mapping for all existing page names (`login`, `register`, `register_pending`, `logout`, `agreements`, `create`, `import`, `edit`, `detail`, `export`, `notifications`, `smtp_settings`, `user_approvals`, `change_password`, etc.) preserving other query params; `change_password` adds `change_password=1` and redirects to agreements.index; unknown goes to agreements.index if authenticated else login.

## Data model and compatibility

Preserve table names/columns exactly as current final schema:

- `users`: id, nama_lengkap(120), kode_singkatan(20 unique), email(150 nullable unique), password, departemen_default(30 default ALL), allowed_departments(text nullable), role(30 default user, varchar), status(30 default pending; enum pending/approved/rejected behavior), remember_token, timestamps; plus standard password_reset_tokens/sessions/cache/jobs tables.
- `departments`: id, kode_dept(30 unique), nama_dept(120), deskripsi(255 nullable), created_at (useCurrent).
- `agreements`: final columns as currently migrated — doc_type, parent_agreement_id nullable index, status_proses, tanggal_selesai, no_urut_dokumen, department, company_name, document_title, document_number text, issued_by, principal_name, customer, product_description, form_of_agreement, nine drafting date columns as TEXT nullable, serial_number default `N/A`, effective_date + effective_date_na, expiry_date + expiry_date_na, note, file_attachment, created_by_user_id index, created_by_code, created_by_log, `notif_h90_sent_at` through `notif_h0_sent_at`, timestamps.
- `agreement_histories`: id, agreement_id FK cascade, user_id, kode_singkatan, tanggal_input date, catatan text nullable, aksi varchar(50) default CREATE, created_at useCurrent.
- `email_notifications`: id, agreement_id FK cascade, user_id, recipient_email(150), recipient_code(20), tipe_notif(20), days_remaining int, subject(255), body_html longText, status_kirim(50 default SENT), keterangan_status text nullable, is_read bool default false, sent_at datetime useCurrent.
- `notification_recipients`: id, email(150), label(120 nullable), department(30 default ALL), is_active bool default true, added_by_user_id nullable, timestamps, unique(email, department).
- `smtp_settings`: id unsigned integer primary, smtp_enabled bool default false, smtp_host(150 default smtp.gmail.com), smtp_port int default 587, smtp_encryption(20 default tls), smtp_username(150 nullable default ''), smtp_password text nullable, sender_name(150 default 'Medquest Agreement Reminder'), sender_email(150 default noreply@medquest.co.id), updated_at timestamp nullable.
- Spatie Permission tables (standard published migration, `config/permission.php` committed, teams disabled, default web guard): `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`. The package requires its migration/config to be published (`php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`); no package tables are duplicated in the baseline migration.

Migration plan:

- Publish and commit the Spatie Permission config and migration. On an existing database, `php artisan migrate` creates the five permission tables; on fresh installs they run after Laravel's base `users` tables.
- Replace the app's 2026 migrations with one clean baseline migration dated 2026-12-19 that creates the final schema on fresh databases and idempotently adds/aligns missing tables/columns on legacy databases (guard with `Schema::hasTable`/`hasColumn`; no data loss, no column renames). Keep Laravel's base users/cache/jobs migrations aligned to the final `users` schema for fresh installs.
- Existing production rows: deleting old migration files is safe because existing `migrations` rows are ignored; the new baseline runs once and becomes a no-op when tables/columns already exist. No data migration is required for existing agreement data. Do not touch production `.env`.
- After migrate, run the idempotent `RolesAndPermissionsSeeder`: creates the 12 permissions above, creates `superadmin`/`admin`/`user` roles with grants, resets the permission cache, and maps each existing `users.role` value into `model_has_roles` while keeping `users.role` synchronized. This is a required deployment step.
- Remove `EnsureMedquestDatabase` middleware and `MedquestDatabaseService`, `storage/framework/medquest_rev.txt` logic, runtime `migrate --seed`, `ALTER TABLE`, `view:clear`, and opcache calls.
- Seeders: split into idempotent reference seeds (10 departments MHO/MBB/MPC/RA/GA/LAC/ITD/MMG/HC/MOS, default SMTP row, roles/permissions/legacy-role mapping) and demo/test seeds (FJR/DIAZ/LINTG admin, ITD superadmin, password `medquest123`, approved/ALL/null email, 4 sample agreements + histories, with Spatie roles assigned). Keep `DatabaseSeeder` running both for tests/dev parity; production deployment runs only the reference role/permission seeder and never demo seeders. Dev/test seed must not delete arbitrary existing users outside the demo seeder context; existing tests relying on seed users/samples must pass.

## Feature parity checklist

Acceptance requires all of these preserved and covered by ported or new tests:

1. **Auth/account**: login by email or uppercase kode_singkatan; pending/rejected messages and blocks; session regenerate + welcome flash + dept query redirect for non-ALL default dept; logout GET/POST invalidates session; register denied with superadmin-only flash; register-pending page; change password rules/messages (current check, min 6, confirm, hash); seeded users.
2. **User approvals**: superadmin-only page/actions; tabs pending/approved/rejected/all with counts; search; create account sanitization/uniqueness/approved status; approve creates recipient if valid email + sends approval notification + clears cache + runs auto notifications; reject; delete reassignment + self-delete guard; role validation setting dept ALL; department checkboxes -> comma list or NONE + default first.
3. **Authorization/scoping**: superadmin/admin (privileged) all docs; non-privileged no drafting docs; allowedDepartments ALL means all non-drafting; otherwise own user/code or dept rows; doc type permissions; drafting import blocked; recipient/toggle/delete/logs/clear/run-now/SMTP restrictions (privileged except account approvals, which are strict superadmin); Vue receives permissions from server. Spatie roles/permissions seeded correctly, existing `users.role` values migrate into `model_has_roles`, and the legacy `role` column stays synchronized.
4. **Dashboard**: sidebar/counts/badges; all filters (dept/doc_type/expiry band/proses/company/date field+range reversed/full-text `q`/pending_docno/sort); doc-type forcing for drafting users; hidden import for drafting-only; status counts; modals add note, update status, edit drafting dates, fill doc number, add department; delete/bulk delete; row links/actions and labels; drafting natural order.
5. **Create/Edit/Detail**: per-type required validation and English error messages; next nomor defaults and override; all derived fields; dates + N/A behavior; drafting blank doc number + update-only superadmin; multiline drafting dates parsing and serialization; note prefix/N/A; created_by_log append stamp; statuses including drafting CANCELED; file upload extension/name/path; history entries and notes; immediate milestone email dispatch on create; detail metadata/history/attachment/parent-child/drafting log/print; edit logs.
6. **Drafting review**: parent validation/options exclusion, child suggestion logic, natural doc map/suggestions, doc-number fill history/stamp, drafting sorting and cancellation.
7. **Excel import**: template download for ALL/doc types; upload xlsx/csv; AUTO/fixed doc type + default dept + status mode; legacy website formats, flexible and serial dates, expiry/status inference, skipped rows; session preview; duplicate detection + modes skip/update/insert; per-row overrides; transactional confirm with numbering/history; clear preview; drafting-only blocked.
8. **Export**: agreements + deadlines datasets using dashboard filters; columns/header groups/title/form metadata/filenames/logo; form meta only for Medquest Jaya Global company; row states and styling; xlsx download; print view.
9. **Notifications**: auto-scan throttle/cache; statuses English; recipient resolution (creator + subscribers ALL/dept, ALERT label, dedupe); milestone mapping H-90..H-0; already-delivered skip; outbox HTML file; HTML urgency content; channel fallback order/statuses/keterangan; sent_at notif column update; email log rows; upcoming deadlines list; add/toggle/delete recipients permission + cache clear + immediate scan; logs preview/clear/run-now; cron JSON endpoints; hourly command output; approval notification.
10. **SMTP settings**: superadmin/admin (privileged) only; defaults/auto row; save validation/password preservation/port+encryption normalization/sender fallback; test email channel/error result; gateway status on notifications page.
11. **Legacy redirect**: every `?page=` mapping and query preservation; unknown fallback.

Exact string/HTML details that tests assert (flash messages, email subjects/bodies, export titles/filenames/form meta, error messages) must be copied from the old implementation or ported tests must fail until matching.

## Notifications, import, and export porting specifics

- Preserve current notification milestone mapping: 0 => H-0; 1–3 => H-3; 4–7 => H-7; 8–14 => H-14; 15–30 => H-30; 31–60 => H-60; 61–90 => H-90; else none. H-1 has no scan range but exists in enum/column map.
- Channel chain preserves current fallback order and returned statuses (`SENT_GMAIL_SMTP`, `SENT_ENV_SMTP`, `SENT_LARAVEL_MAIL`, `SENT TO GMAIL`, `SMTP_FAILED`, `AWAITING ACTIVATE CLICK IN GMAIL`, `NEEDS_RELAY` relay handling, Brevo/Resend/FormSubmit/configured mailer). Use the old `NotificationService` only as the behavioral reference until ported tests pass; do not keep it in the final tree.
- Import template generation and export writer are hand-rolled XLSX (ZipArchive/SimpleXML; no new package); keep observable sheet names, headers, merged/header-group layout, titles, form metadata, colors/borders, and logo embedding asserted by tests. CSV parsing supports existing formats.
- Keep session key `medquest_import_preview` for preview state and cache key `medquest_last_auto_notify` behavior (300s throttle, 600s TTL) unless tests require no dependence; preserving them is simplest.

## Testing and acceptance gate

- Port `tests/Feature/MedquestSystemTest.php` and `tests/Feature/DraftingReviewAccessTest.php` to the new routes as the parity suite first; do not weaken assertions. Adjust only URLs/route names/implementation details that intentionally change (e.g. explicit agreement mutation endpoints).
- Add unit tests for enums/meta, date parser/formatter, expiry days/info/deadline schedule, expiry bands, natural drafting sorting/doc-number suggestion, milestone resolution, query filter compilation, form-request rules, import row mapping, export form metadata/state, notification recipient resolution/message selection/channel selection.
- Add feature tests per action/controller for authorization matrix, validation failures, transactions/history logging, file upload, cron endpoints, SMTP settings, account approvals, and notification gateway paths using `Mail`/HTTP fakes or local outbox. Add tests for `RolesAndPermissionsSeeder`: idempotency, permission grants per role, mapping of legacy `role` values, and legacy-column synchronization on user role changes.
- Old and new implementations coexist only while porting; each module switch must keep parity tests green. Final cleanup deletes old helpers/services/controllers/pages replaced by new ones, removes dead routes/tests, runs `php artisan test` and Pint, and verifies Vite build.

## Rollout sequence

1. Write new enums/models/date+expiry/query/drafting services and their unit tests.
2. Port parity tests to target endpoints/contracts; add new unit/feature tests.
3. Publish Spatie Permission config/migration, add `HasRoles` and `RolesAndPermissionsSeeder`; build actions + FormRequests + policies + new controllers; wire routes module by module (auth/users, agreements, drafting, notifications, SMTP, import, export, cron/legacy).
4. Rewrite Vue pages/components against server props; keep appearance.
5. Replace migrations with guarded baseline; remove `EnsureMedquestDatabase`/`MedquestDatabaseService`; split seeders.
6. Run full parity suite + Pint + build; delete all legacy helpers/services/controllers/pages/dead code.
7. Final verification on a fresh DB and a copy/representative legacy schema; document deployment steps (backup DB, deploy code, `php artisan migrate --force`, `php artisan db:seed --class=RolesAndPermissionsSeeder --force`, build assets; never run demo seeders in production; cron schedule unchanged).

## Calls made by the assistant (check these while reviewing)

- Keep non-agreement mutation URL paths and legacy page URLs unchanged; only agreement mutations move to explicit REST-style endpoints, because `POST /agreements` action dispatch is the main source of mess. Canonical agreement routes are in the route table; old route names are kept where feasible.
- Base authorization on existing **actual** rules: privileged = superadmin or admin (current `is_superadmin()`); filling document number, adding departments, SMTP settings, run scan, clear-all logs, notifications, and drafting doc types are available to both superadmin and admin; only Account Approvals is strict superadmin; `superadmin`/`admin` always get allowedDepartments `ALL`; legacy `user` is non-privileged with allowed-department/creator scope; `is_drafting_review` helper stays false/removed (no drafting-review-only role behavior beyond doc-type access).
- Seed demo users/samples only for fresh dev/test; reference data seeding is idempotent and non-destructive. Existing production DB is never seeded during deploy.
- Use a single guarded baseline migration dated 2026-12-19 rather than preserving 2026 migration files; existing `migrations` rows for deleted files are harmless.
- Keep flash-based `medquest_flash` contract and existing message strings (including current English/Indonesian mixed copy) for parity; add field error bags for form UX.
- Only one new package: `spatie/laravel-permission` (approved by user during design review). Hand-rolled XLSX writer/reader stays, but cleanly split into writer/reader/mappers/builders.
- Spatie permissions/roles are canonical for RBAC; `users.role` is kept as a synchronized legacy column (never read for authorization), with existing values migrated to `model_has_roles`. Record-level scope (departments, creator/code visibility, recipient/log ownership) stays in Policies and query scopes, not Spatie.

## Left to the builder

- Exact file/class splits within the listed modules, internal method names, and TypeScript/JS helper organization.
- Whether to add optional route aliases for old agreement POST endpoints (only if needed by ported tests/redirects; not required for the new UI).
- Minor presentation helper placement and query optimization (e.g. avoiding loading every accessible agreement for layout counts) as long as shared prop values stay identical.
- Test fixture arrangement and fake/mocking strategy for mail/HTTP channels and XLSX decoding.
- Detailed deployment runbook after implementation.
