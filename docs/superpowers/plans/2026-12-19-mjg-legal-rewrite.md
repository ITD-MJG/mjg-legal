# MJG Legal Rewrite Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rewrite MJG Legal in place on the same Laravel/Inertia/Vue/Basecoat stack with clean domain modules while preserving every existing feature, database table/column, URL behavior, and email/import/export behavior.

**Architecture:** New enums, models, policies, FormRequests, single-purpose Actions, domain services, and thin controllers are built alongside the legacy implementation and switched in module by module. Legacy helpers/services are deleted only after ported parity tests pass. RBAC moves to `spatie/laravel-permission`; record-level department/creator scoping stays in Policies/query scopes.

**Tech Stack:** PHP 8.3+, Laravel 13.17, Inertia Laravel 3, Vue 3.5, Inertia Vue 3, Basecoat CSS 1.4, Tailwind CSS 4, Vite 8, PHPUnit 12, Pint, MySQL/SQLite.

**Spec:** `docs/superpowers/specs/2026-12-19-mjg-legal-rewrite-design.md`

## Global Constraints

- Stack stays identical; only new package is `spatie/laravel-permission` `^8.6` (approved in design). No other new Composer/npm packages.
- Keep every table/column name from the spec; existing MySQL data must remain readable without data migration or column renames.
- Preserve all GET page URLs, legacy `?page=` redirects, cron endpoints, route names used by redirects, flash contract `session('medquest_flash') => {type, message}`, and exact user-facing strings/HTML asserted by existing tests.
- `users.role` stays synchronized for legacy compatibility but authorization reads Spatie roles/permissions, not the column. Privileged = `superadmin` or `admin` (`is_superadmin()` semantics); only Account Approvals is strict superadmin (`is_strict_superadmin()` semantics). Legacy `user` is non-privileged and scoped by allowed departments/creator.
- Dates: stored `Y-m-d`, displayed `DD MMM YYYY`, parsed `dd/mm/yyyy`; import accepts flexible formats and Excel serial dates.
- Uploads live in `public/assets/uploads/` with filename only in `file_attachment`; logos remain `public/assets/img/logo_medquest.png`.
- No runtime schema mutation/cache clearing on web requests. Old migrations and helpers are removed at the end; no big-bang switch before parity tests pass.
- Every task ends with its own focused tests green, Pint/format check where PHP changed, and a commit. Do not commit unrelated staged files.

## Review Focus

- Invalid/ambiguous dates and N/A: `31/02/2026`, ISO dates, multiline drafting dates with mixed `N/A`, reversed date ranges, and Excel serial dates must parse or reject exactly like current helpers/tests.
- Expiry boundaries: days `-1, 0, 1, 3, 4, 7, 8, 14, 15, 30, 31, 60, 61, 90, 91`, N/A, and filter bands (`EXPIRED`, `H90_60`, `H30_14`, `H7_3`, `DEADLINE_ALL`, `ACTIVE`) must match exact labels/classes/counts.
- Drafting natural order/doc numbers: blank pending numbers first, `051 < 051.1 < 051.2 < 052` even with leading zeros/suffixes, and child suggestion keeps prefixes/suffixes and skips gaps.
- Privilege boundaries: admin may fill doc number/add departments/SMTP/notifications/drafting but is denied Account Approvals; legacy `user` cannot see drafting and only own/allowed-department rows; Spatie roles stay synchronized with `users.role`.
- Notifications: recipient dedupe (creator + active ALL/department subscribers, `ALERT` code), already-delivered skip unless forced, milestone cache/throttle, outbox file, and channel fallback/status values must not double-send or lose logs.

---

## File Structure Map

- `app/Enums/` — `DocType`, `ProcessStatus`, `UserRole`, `AccountStatus`, `ExpiryBand`, `NotificationMilestone`, `HistoryAction`.
- `app/Models/` — existing 7 models hardened with casts/relations; `User` gains Spatie `HasRoles`.
- `app/Policies/` — `AgreementPolicy`, `UserPolicy`, `NotificationPolicy`.
- `app/Http/Requests/` — Auth, Agreement, Import, Notification, SmtpSetting, UserApproval requests.
- `app/Actions/Agreements/` — single-purpose writes; `app/Actions/Users/`; `app/Actions/Notifications/`.
- `app/Services/Agreements/` — `DateFormatter`, `ExpiryCalculator`, `AgreementQuery`, `AgreementPresenter`.
- `app/Services/DraftingReview/` — `DraftingSort`, `ChildDocNumberSuggester`, `DraftingPayload`, `DraftingCatalog`.
- `app/Services/Notifications/` — `RecipientResolver`, `MessageBuilder`, `MailSender`, `NotificationDispatcher`, `DeadlineScanner`, `Channels/*`.
- `app/Services/Import/` — `WorkbookReader`, `RowMapper`, `TemplateBuilder`, `ImportPreview`, `ImportExecutor`.
- `app/Services/Export/` — `XlsxWriter`, `AgreementReport`, `DeadlineReport`.
- `app/Services/Layout/LayoutDataBuilder.php`.
- `app/Http/Controllers/` — rewritten thin controllers; `app/Http/Middleware/HandleInertiaRequests.php` updated.
- `database/migrations/` — final baseline + published Spatie permission migration; old 2026 migrations removed near the end.
- `database/seeders/` — `RolesAndPermissionsSeeder`, `ReferenceDataSeeder`, `DemoSeeder`.
- `resources/js/Pages/` and `resources/js/Components/` — rewritten thin pages + extracted agreement UI/common components.
- `tests/Feature/` and `tests/Unit/` — ported parity tests + new unit/feature tests.

---

### Task 1: Spatie Permission package and RBAC seeder

**Files:**
- Modify: `composer.json`, `composer.lock`, `app/Models/User.php`
- Create: `config/permission.php`, `database/migrations/2026_12_19_000001_create_permission_tables.php`, `database/seeders/RolesAndPermissionsSeeder.php`, `tests/Feature/RolesAndPermissionsSeederTest.php`

**Interfaces:**
- `RolesAndPermissionsSeeder::run(): void` creates roles `superadmin`, `admin`, `user`; 12 permissions from the spec; grants superadmin all 12, admin 11 (all except `manage-user-approvals`), user 5 (`manage-agreements`, `import-agreements`, `export-agreements`, `view-notifications`, `manage-notification-recipients`); maps every existing `User` with legacy `role` into Spatie role, idempotently; clears permission cache.
- `User` uses `Spatie\Permission\Traits\HasRoles`.

**Steps:**
- [ ] Write failing `tests/Feature/RolesAndPermissionsSeederTest.php`: with `RefreshDatabase`, create users with legacy roles `superadmin`, `admin`, `user`; run seeder twice; assert role/permission counts unchanged on second run, grant sets above, `$user->hasRole($legacy)` for each mapped user, and `users.role` still holds the legacy value.
- [ ] Run `php artisan test --filter=RolesAndPermissionsSeederTest` → fail (table/seeder missing).
- [ ] Run `composer require spatie/laravel-permission:^8.6`; publish config/migration via `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"` (commit generated files); add `HasRoles` to `User`; implement seeder with `Role::findOrCreate`, `Permission::findOrCreate`, `syncPermissions`, `assignRole`, `app(PermissionRegistrar::class)->forgetCachedPermissions()`.
- [ ] Run test → pass; run `vendor/bin/pint` on changed PHP files.
- [ ] Commit: `git add ... && git commit -m "feat: add spatie permission rbac seeder"`.

### Task 2: Domain enums and presentation metadata

**Files:**
- Create: `app/Enums/DocType.php`, `ProcessStatus.php`, `UserRole.php`, `AccountStatus.php`, `ExpiryBand.php`, `NotificationMilestone.php`, `HistoryAction.php`, `tests/Unit/EnumsTest.php`

**Interfaces:**
- `DocType` string enum cases `COOPERATION`, `COMPANY`, `PRINCIPAL`, `DRAFTING_REVIEW`; methods `title(): string`, `shortTitle(): string`, `formNo(): string`, `badgeBg(): string`, `badgeColor(): string`, `badgeBorder(): string`, `meta(): array` (keys code,title,short_title,form_no,badge_bg,badge_color,badge_border).
- `ProcessStatus` cases `PENGAJUAN`, `BERJALAN`, `SELESAI`, `CANCELED`; `label(): string`, `badgeClass(): string`, `meta(): array` (keys code,label,badge_class,badge_bg,badge_color,badge_border,icon,icon_static,btn_class,btn_active_class) matching old helper values.
- `UserRole` cases `superadmin`, `admin`, `user`; `isPrivileged(): bool` true for superadmin/admin.
- `AccountStatus` cases `pending`, `approved`, `rejected`.
- `ExpiryBand` cases `ALL`, `EXPIRED`, `H90_60`, `H30_14`, `H7_3`, `DEADLINE_ALL`, `ACTIVE`; `matches(int $days, bool $isNa): bool` implementing exact old filter ranges.
- `NotificationMilestone` cases `H90='H-90'`, `H60='H-60'`, `H30='H-30'`, `H14='H-14'`, `H7='H-7'`, `H3='H-3'`, `H1='H-1'`, `H0='H-0'`; `resolveForDays(int $days): ?self` (0→H0; 1-3→H3; 4-7→H7; 8-14→H14; 15-30→H30; 31-60→H60; 61-90→H90; else null); `notifColumn(): string` mapping to `notif_h90_sent_at`…`notif_h0_sent_at`.
- `HistoryAction` string cases `CREATE`, `EDIT`, `ADD_NOTE`, `UPDATE_DATES`, `FILL_DOC_NO`, `STATUS_PENGAJUAN`, `STATUS_BERJALAN`, `STATUS_SELESAI`, `STATUS_CANCELED`.

**Steps:**
- [ ] Write failing `tests/Unit/EnumsTest.php` asserting titles/form numbers/colors for all doc types, process labels/badge classes/icons, expiry band boundaries including N/A ACTIVE, milestone boundaries 0/1/3/4/7/8/14/15/30/31/60/61/90/91, and `isPrivileged`.
- [ ] Run test → fail.
- [ ] Implement enums with exact strings/values from old `helpers.php` (`get_doc_type_meta`, `get_process_status_meta`).
- [ ] Run test → pass; Pint changed files; commit `feat: add domain enums`.

### Task 3: Date and expiry services

**Files:**
- Create: `app/Services/Agreements/DateFormatter.php`, `app/Services/Agreements/ExpiryCalculator.php`, `tests/Unit/DateFormatterTest.php`, `tests/Unit/ExpiryCalculatorTest.php`

**Interfaces:**
- `DateFormatter` methods: `parse(?string $value): ?string`; `formatInput(?string $value, string $fallback=''): string`; `format(?string $date, bool $isNa=false): string`; `isNa(?string $value): bool`; `formatOptionalInput(?string $value): string`; `formatOptional(?string $value, string $emptyText='-'): string`; `createdByStamp(string $code, ?string $date=null): string`.
- `ExpiryCalculator` methods: `daysUntilExpiry(?string $date): int`; `expiryInfo(?string $date, bool $isNa): array`; `deadlineSchedule(?string $expiry, array $row): array`; `bandFor(?string $date, bool $isNa): ExpiryBand`.

**Steps:**
- [ ] Write failing tests: `DateFormatterTest` asserts `15/01/2026 -> 2026-01-15`, `1/2/2026`, invalid `31/02/2026 -> null`, ISO date accepted, blank/`N/A`/`0000-00-00` -> null; display uppercase `DD MMM YYYY`; multiline optional input/display preserving `N/A`; stamp uppercase `CODE, 15 JAN 2026`. `ExpiryCalculatorTest` asserts day counts (+/−), `expiryInfo` label/short/next/status/day for N/A, -1, 0, 1, 3, 4, 7, 8, 14, 15, 30, 31, 60, 61, 90, >90; `deadlineSchedule` entries for 90..0 with today/passed/upcoming and sent flags from `notif_h*_sent_at`.
- [ ] Run tests → fail.
- [ ] Implement by porting exact old helper logic (`parse_date_medquest`, `format_*`, `is_optional_date_na`, `get_days_until_expiry`, `get_deadline_schedule`, `get_expiry_info`, `DEADLINE_MILESTONES = [90,60,30,14,7,3,0]`); use `CarbonImmutable::today()` consistently.
- [ ] Run tests → pass; Pint; commit `feat: add date formatter and expiry calculator`.

### Task 4: Drafting sort, child doc-number suggestion, and drafting payload

**Files:**
- Create: `app/Services/DraftingReview/DraftingSort.php`, `ChildDocNumberSuggester.php`, `DraftingPayload.php`, `tests/Unit/DraftingReviewTest.php`

**Interfaces:**
- `DraftingSort`: `parseDocNumberParts(?string $docNo): ?array` (regex `^\s*(\d+)(?:[.-](\d+))?(?:[.-](\d+))?` → integer parts, else null); `buildTuple(array $row, array $docMapById=[], bool $pendingAtTop=true): array`; `compareRows(array $a, array $b, array $docMapById=[], bool $pendingAtTop=true): int`; `sortRows(array $rows, array $docMapById=[], bool $pendingAtTop=true): array`.
- `ChildDocNumberSuggester::suggest(?string $parentDocNo, array $existingDocNos): ?string`.
- `DraftingPayload::__construct(DateFormatter $dates)`; `extract(array $input): array` returns `['data'=>[nine date fields normalized to Y-m-d lines or 'N/A' or null, form_of_agreement], 'invalid'=>bool]` handling `_na` keys, blank, multiline, `N/A`.

**Steps:**
- [ ] Write failing `DraftingReviewTest`: parse `051`, `051.1`, `051-2-A`; tuple ordering blank pending first, `051`, `051.1`, `051.2`, `052`, parent fallback; suggestions `051` with empty → `051.1`, existing `051.1`,`051.2` plus `052` → `051.3`, suffix preserved (`051/A` → `051.1/A`); payload parsing multiline dates and invalid date flag, `_na` → `N/A`.
- [ ] Run test → fail.
- [ ] Implement porting `parse_doc_number_sort_parts`, `build_drafting_sort_tuple`, `compare_drafting_review_rows`, `suggest_next_child_doc_number`, `DraftingReviewService::extractDraftingReviewPayload` semantics.
- [ ] Run test → pass; Pint; commit `feat: add drafting sort and payload services`.

### Task 5: Models, user helpers, and policies

**Files:**
- Modify: `app/Models/User.php`, `Agreement.php`, `AgreementHistory.php`, `Department.php`, `EmailNotification.php`, `NotificationRecipient.php`, `SmtpSetting.php`
- Create: `app/Policies/AgreementPolicy.php`, `UserPolicy.php`, `NotificationPolicy.php`, `tests/Feature/PoliciesTest.php`, `tests/Unit/UserModelTest.php`

**Interfaces:**
- `User`: casts (`password` hashed, dates), `isPrivileged(): bool` (`hasAnyRole(['superadmin','admin'])`), `isStrictSuperadmin(): bool` (`hasRole('superadmin')`), `allowedDepartments(): array`, `allowedDocTypes(): array`; existing relationship/helpers kept until legacy cleanup.
- Models: `Agreement` casts for dates/bools/int, `parent()`, `children()`, `histories()`, `emailNotifications()`, `creator()`; `User` `histories()`; `AgreementHistory` belongsTo agreement; etc. `$guarded = []` only where current models need mass assignment, or explicit fillable matching current writes.
- Policies methods: `AgreementPolicy` `viewAny`, `view`, `create`, `update`, `delete`, `fillDocumentNumber`, `manageDraftingDates`, `manageDepartments`; `UserPolicy` `manageAccounts`, `delete`, `setRole`, `updateDepartments`; `NotificationPolicy` `manageRecipients`, `toggleRecipient`, `deleteRecipient`, `viewLog`, `clearLogs`, `runScan`.

**Steps:**
- [ ] Write failing `PoliciesTest` with Spatie roles/permissions assigned: privileged sees/updates drafting/other dept docs; legacy `user` never sees drafting, sees own/code/dept rows, ALL-allowed dept sees all non-drafting; `fill-document-number` allowed for admin+superadmin, denied user; `manageAccounts`/delete user only strict superadmin and cannot delete self; notification recipient/log rules and clear logs; SMTP/department/run scan permissions. `UserModelTest` asserts `allowedDepartments` parsing (`NONE`, comma list, default ALL, default dept fallback) and `allowedDocTypes` for all roles.
- [ ] Run tests → fail.
- [ ] Implement model casts/relations and policies using Spatie permissions for RBAC plus `User::allowedDepartments()` comparison for record scope. Keep existing legacy methods used by old code until cleanup.
- [ ] Run tests → pass; Pint; commit `feat: add models, user helpers, and policies`.

### Task 6: Drafting catalog database service

**Files:**
- Create: `app/Services/DraftingReview/DraftingCatalog.php`, `tests/Feature/DraftingCatalogTest.php`

**Interfaces:**
- `DraftingCatalog` methods: `parentOptions(?int $excludeId=null): array` (drafting agreements with nonblank trimmed doc number, exclude self, sorted by drafting sort); `docMapAndSuggestions(array $rows=[]): array` returns `['doc_map'=>id=>row, 'all_doc_nos'=>[], 'suggestions'=>id=>suggested]`; `resolveParentId(mixed $rawParentId, ?int $selfId=null): ?int` (positive, not self, existing DRAFTING_REVIEW only); `nextNumbers(): array` per type using defaults COOP 730/COMPANY 184/PRINCIPAL 0/DRAFTING 0 max+1; `optionsForSelect()` maybe reuse parentOptions.

**Steps:**
- [ ] Write failing test creating drafting docs 051, 051.1, 052 etc; assert parent options ordering/exclusion, doc map/suggestions, invalid parent ignored, next number defaults with empty data and after inserts (COOP null doc_type included).
- [ ] Run test → fail.
- [ ] Implement using models/queries; port `getDraftingParentOptions`, `getDraftingDocMapAndSuggestions`, `resolveValidatedParentId`, next-number logic from `AgreementController@create` and `DraftingReviewService`.
- [ ] Run test → pass; Pint; commit `feat: add drafting catalog service`.

### Task 7: Agreement query, presenter, and layout data

**Files:**
- Create: `app/Services/Agreements/AgreementQuery.php`, `AgreementPresenter.php`, `app/Services/Layout/LayoutDataBuilder.php`, `tests/Feature/AgreementQueryTest.php`, `tests/Feature/LayoutDataBuilderTest.php`

**Interfaces:**
- `AgreementQuery::visibleTo(Builder $query, User $user, ?string $alias=null): Builder`.
- `AgreementQuery::dashboard(Request $request, User $user, int $perPage=15): array` returns exact current `Agreements/Index` controller props (`filters`, `counts`, `stats`, `agreements`, `draftingParentMap`, `suggestedChildDocNos`, `departments`, `pagination`), using presenter and drafting catalog; also `upcomingDeadlineItems(User $user, string $dept='ALL', ?string $fromYmd=null, ?string $toYmd=null, string $company='ALL'): array`; `filteredForExport(Request $request, User $user): array` returns same filter/props shape (`filters`, `allMatchingAgreements`, etc.) consumed by export later.
- `AgreementPresenter::presentRows(array $rows, array $docMap, array $suggestions, string $userCode): array` with exact row keys from old `presentRows`.
- `LayoutDataBuilder::forRequest(Request $request, User $user, string $currPage=''): array` returns existing layout prop keys/values (sidebar depts, counts, badges, pendingDraftingDocNoCount, pendingApprovalsCount).

**Steps:**
- [ ] Write failing tests covering all filters (`dept`, `company`, `doc_type` incl COOPERATION null, `status` bands, `proses`, `pending_docno=1`, `date_field/date_from/date_to` reversed swap, `q` fields, all sort values), drafting natural order when `doc_type=DRAFTING_REVIEW`, pagination 15/page, counts/stats labels/pcts, row presentation keys, upcoming deadlines H-90..H-0 sorted, and layout counts. Use SQLite in-memory with seeded fixtures.
- [ ] Run tests → fail.
- [ ] Implement by porting `AgreementQueryService`, `AgreementController@index` stats/pagination/presentRows, `LayoutDataService` onto new enums/presenters; avoid raw SQL where Eloquent query builder is clean but preserve results.
- [ ] Run tests → pass; Pint; commit `feat: add agreement query presenter and layout builder`.

### Task 8: Notification recipient resolution, milestone, and message builder

**Files:**
- Create: `app/Services/Notifications/RecipientResolver.php`, `NotificationMilestone.php`? (enum already Task 2), `MessageBuilder.php`, `tests/Unit/NotificationMessageTest.php`, `tests/Feature/RecipientResolverTest.php`

**Interfaces:**
- `RecipientResolver::resolve(array $agreement): array` returns deduped list of `['user_id','email','kode_singkatan','nama_lengkap']`: creator with valid email first; active `NotificationRecipient` where department ALL or agreement department (kode `ALERT`, label fallback email); lowercased/trimmed dedupe; invalid emails skipped.
- `MessageBuilder::expirySubject(array $agreement, string $milestone, int $days): string`; `expiryHtml(array $agreement, array $recipient, string $milestone, int $days): string` matching old subject/HTML urgency colors/copy; `approvedAccountSubject(User $user): string`; `approvedAccountHtml(User $user): string`.

**Steps:**
- [ ] Write failing tests asserting milestone resolver boundaries already in Enum test plus recipient dedupe/ORDER/ALL/dept/inactive/invalid email/creator missing; subject format `[MEDQUEST {stage}] Deadline Reminder ({DD MMM YYYY}) - Dept {DEPT} - {docLabel}` with `H-0` displayed `HARI H (H-0)`; HTML urgency badge colors/text per milestone and escaped values; approval notification subject/body.
- [ ] Run tests → fail.
- [ ] Implement porting `NotificationService::getRecipientsForAgreement`, `buildExpiryEmailHtml` and subjects, approval HTML from old code.
- [ ] Run tests → pass; Pint; commit `feat: add notification recipient and message services`.

### Task 9: Mail channels, dispatcher, and deadline scanner

**Files:**
- Create: `app/Services/Notifications/MailSender.php`, `Channels/{DynamicSmtpChannel,ConfiguredMailerChannel,BrevoChannel,ResendChannel,RelayChannel}.php`, `NotificationDispatcher.php`, `DeadlineScanner.php`, `tests/Feature/NotificationDispatcherTest.php`
- Modify: `routes/console.php` maybe later; leave old command until cron task.

**Interfaces:**
- `MailSender::send(string $to, string $subject, string $html, array $agreement=[], ?string &$channel=null, ?string &$error=null): bool`; port current channel selection/fallback order and output statuses from old `NotificationService` (dynamic DB SMTP, configured env mailer, Brevo, Resend, FormSubmit/zero-config relay; statuses `SENT_GMAIL_SMTP`, `SENT_ENV_SMTP`, `SENT_LARAVEL_MAIL`, `SENT TO GMAIL`, `SMTP_FAILED`, `AWAITING ACTIVATE CLICK IN GMAIL`, `NEEDS_RELAY` handling).
- `NotificationDispatcher`: `dispatchAgreementNotification(Agreement $agreement, string $milestone, bool $forceSend=false): array`; `runAutoExpiryNotifications(bool $force=false): array`; `sendAccountApprovedNotification(User $user): bool` (port approval email); `smtpStatus(): array`.
- `DeadlineScanner`: `run(bool $force=false): array` delegates throttled auto scan; milestone/status guards: expiry_date_na=0, expiry not null, status not SELESAI/CANCELED; cache key `medquest_last_auto_notify`, 300s throttle, 600s TTL; writes `storage/app/mail_outbox/email_{milestone}_agr{id}_{md5prefix}_{Ymd_His}.html`; logs `EmailNotification`; updates `agreement->notif_h*_sent_at` on any success; skips already delivered statuses per recipient unless forced; returns current result shapes.

**Steps:**
- [ ] Write failing `NotificationDispatcherTest`: fake Mail/HTTP/outbox as needed; one agreement expiry in milestone; validates recipient list from resolver; skips already delivered recipient/log, force resends; failed mail logs `SMTP_FAILED`/waiting status and does not update sent_at; success updates `notif_h30_sent_at`; throttled second scan returns [] until force; status guard ignores SELESAI/CANCELED/N/A; HTML outbox file created; result array keys (`tipe`, `recipient`, `kode`, `customer`, `status`, `results`, `message`) preserved.
- [ ] Run test → fail.
- [ ] Implement MailSender/channels/dispatcher/scanner by porting exact old `NotificationService` channel chain and messages; use `Mail`/HTTP fakes in tests.
- [ ] Run test → pass; Pint; commit `feat: add notification mail channels and deadline scanner`.

### Task 10: Create agreement action and request

**Files:**
- Create: `app/Http/Requests/Agreements/StoreAgreementRequest.php`, `app/Actions/Agreements/CreateAgreement.php`, `app/Services/Agreements/AgreementFileStore.php`, `tests/Feature/CreateAgreementTest.php`

**Interfaces:**
- `StoreAgreementRequest` validates allowed doc type, department/custom dept, fields, drafting dates (`_na`), date formats (`dd/mm/yyyy`), effective/expiry NA semantics, status choices, file extensions (`pdf,jpg,jpeg,png,doc,docx,xls,xlsx`), parent id; authorization via `AgreementPolicy::create`.
- `CreateAgreement::execute(array $input, User $user, ?UploadedFile $file=null): Agreement`; dependencies `DateFormatter`, `DraftingPayload`, `DraftingCatalog`, `AgreementFileStore`, `NotificationDispatcher`. Derives COMPANY/PRINCIPAL fields, default numbers, stamps/logs, note prefix/N/A, draft blank doc number/forward history, upload filename, CREATE history, immediate milestone dispatch (when expiry non-NA in H-0..H-90 and status not SELESAI/CANCELED), redirect data expected by controller. Transactional.
- `AgreementFileStore::store(Agreement $agreement, UploadedFile $file): string` validates extension and stores `public/assets/uploads/doc_{id}_{time}.{ext}`, updates `file_attachment`.

**Steps:**
- [ ] Write failing `CreateAgreementTest`: store COOP requires document_number/customer/product/expiry (unless NA) with exact error messages; COMPANY derives customer/product from issued_by/title; PRINCIPAL derives customer from principal_name/issued_by; drafting allows blank doc number and logs `[Submitted by CODE — Menunggu pengisian Document Number oleh Bu Fajar (Superadmin)]`, forces effective/expiry NA=1, parent validated; date invalid flash error dd/mm/yyyy; note prefix `DD MMM YYYY :\n`; `tanggal_input` stamp; status SELESAI sets tanggal_selesai today or parsed; no_urut defaults/override; upload stored; history CREATE; immediate due notification only for non-NA due milestone; policy denies legacy user drafting type.
- [ ] Run test → fail.
- [ ] Implement request + action porting old store logic and exact flash strings; use DB transaction.
- [ ] Run test → pass; Pint; commit `feat: add create agreement action`.

### Task 11: Update agreement action and request

**Files:**
- Create: `app/Http/Requests/Agreements/UpdateAgreementRequest.php`, `app/Actions/Agreements/UpdateAgreement.php`, `app/Actions/Agreements/DeleteAgreement.php`, `BulkDeleteAgreements.php`, `tests/Feature/UpdateAgreementTest.php`

**Interfaces:**
- `UpdateAgreement::execute(Agreement $agreement, array $input, User $user, ?UploadedFile $file=null): Agreement`: policy-scoped; updates same fields as create with old edit rules (doc_type not changed except allowed existing; drafting document_number only overwritten by privileged; status transition logs `STATUS_{code}` with old/new labels and completion date; resets relevant `notif_h*_sent_at` and deletes email notifications when status changes as old code; logs EDIT; file upload). Exact old behavior must be verified against `AgreementController@update` before coding.
- `DeleteAgreement::execute(Agreement $agreement): void`; `BulkDeleteAgreements::execute(array $ids, User $user): int` scope-limited.

**Steps:**
- [ ] Write failing `UpdateAgreementTest`: update fields/derived values, date validation, NA behavior, status transitions and history (`Status changed from Submission to Completed.` etc.), completion date, notification reset behavior, drafting doc number guarded for non-privileged and logged `FILL_DOC_NO` for privileged, EDIT history, upload replacement, denied out-of-scope id, delete/bulk delete scope-limited + cascade histories.
- [ ] Run test → fail.
- [ ] Implement request/actions porting old update/destroy/bulkDelete from `AgreementController`; keep exact history notes.
- [ ] Run test → pass; Pint; commit `feat: add update and delete agreement actions`.

### Task 12: Agreement mutation actions and requests

**Files:**
- Create: `app/Http/Requests/Agreements/{StoreNoteRequest,UpdateStatusRequest,UpdateDraftingDatesRequest,FillDocumentNumberRequest,StoreDepartmentRequest,UploadFileRequest}.php`, `app/Actions/Agreements/{RecordAgreementNote,UpdateProcessStatus,UpdateDraftingDates,FillDocumentNumber,AddDepartment}.php`, `tests/Feature/AgreementMutationActionsTest.php`

**Interfaces:**
- `RecordAgreementNote::execute(Agreement $agreement, array $input, User $user): void`: `ADD_NOTE` history; optional `new_expiry_date` parse dd/mm/yyyy and update expiry/NA; exact flash messages.
- `UpdateProcessStatus::execute(Agreement $agreement, array $input, User $user): void`: allowed statuses, `tanggal_selesai`, `STATUS_*` history, notification reset as old; validation messages.
- `UpdateDraftingDates::execute(Agreement $agreement, array $input, User $user): void`: nine fields with `_na`→`N/A`, multiline dates parsed/serialized, invalid date error; `UPDATE_DATES` history.
- `FillDocumentNumber::execute(Agreement $agreement, string $documentNumber, User $user): void`: privileged only; appends creator stamp once, updates number, `FILL_DOC_NO` history message `Document Number diisi oleh Bu Fajar (CODE): ...`.
- `AddDepartment::execute(string $kode, string $nama): Department`: sanitize uppercase `[^A-Za-z0-9_-]`, firstOrCreate.
- Upload uses `AgreementFileStore`.

**Steps:**
- [ ] Write failing tests for each action: history note + expiry update, status validation/anggota completion/reset, drafting dates N/A + invalid rejection, fill doc no privilege/both privileged roles/stamp dedupe/history, add department sanitized, upload extension rejection/scope check. Assert policy denials and exact messages.
- [ ] Run test → fail.
- [ ] Implement actions/requests porting old methods (`addNote`, `updateProcessStatus`, `updateDraftingDates`, `fillDocumentNumber`, `addDepartment`, `uploadFile`).
- [ ] Run test → pass; Pint; commit `feat: add agreement mutation actions`.

### Task 13: Agreement controllers, routes, and parity tests

**Files:**
- Modify: `app/Http/Controllers/AgreementController.php`, `routes/web.php`, `tests/Feature/MedquestSystemTest.php`, `tests/Feature/DraftingReviewAccessTest.php`
- Test: `tests/Feature/AgreementRoutesTest.php` (new)

**Interfaces:**
- Thin `AgreementController` methods: `index` uses `AgreementQuery::dashboard` + auto-scan; `create` props; `store` request+action redirect `/agreements?dept=...&doc_type=...` with exact success flash; `edit` form + agreement; `update`; `show` detail props (existing names incl `id`, `agr`, `docType`) using new query/presenter; mutations call actions; `destroy`, `bulkDelete`, `updateStatus`, `storeNote`, `updateDraftingDates`, `fillDocumentNumber`, `storeFile`, `storeDepartment`.
- Routes table from design: canonical agreement routes `POST /agreements`, `PATCH /agreements/{agreement}`, nested status/notes/drafting-dates/document-number/file, `DELETE /agreements/{agreement}`, bulk-delete, departments; remove `POST /agreements` action dispatch. Keep route names and old GET paths; optional legacy aliases only where parity tests reasonably require (document them).
- Port agreement-related tests from both existing files to canonical endpoints; keep old tests for not-yet-migrated modules untouched until their task.

**Steps:**
- [ ] Write failing `AgreementRoutesTest` asserting every route renders/redirects and works with policy/request/action, plus port old agreement tests (`POST /create`→`POST /agreements`, `/edit/{id}`, `/agreements/{id}/...`, detail props, drafting natural order/export unaffected endpoint still old). Run tests → fail initially as routes/controller switch.
- [ ] Implement new controller/routes; move old `legacyAction` and logic out; keep old helpers used by other controllers until cleanup.
- [ ] Run `php artisan test --filter='AgreementRoutesTest|MedquestSystemTest::test_superadmin_sees_all|DraftingReviewAccessTest'` (all feature tests touched) → pass.
- [ ] Pint; commit `refactor: move agreement endpoints to actions and queries`.

### Task 14: Auth controller, requests, and shared props permissions

**Files:**
- Create: `app/Http/Requests/Auth/{LoginRequest,ChangePasswordRequest}.php`, `app/Actions/Users/ChangePassword.php`, `tests/Feature/AuthTest.php`
- Modify: `app/Http/Controllers/AuthController.php`, `app/Http/Middleware/HandleInertiaRequests.php`

**Interfaces:**
- `ChangePassword::execute(User $user, string $current, string $new): void`; request matches min 6/confirm/current rules and exact flash messages.
- AuthController preserves login by email or uppercase kode_singkatan, pending/rejected HTML flash strings, session regenerate, welcome flash, dept redirect, logout GET/POST session invalidation, register denial, registerPending, redirect authenticated logins.
- HandleInertiaRequests shares existing `auth.user`, `flash`, `layout`; add server `permissions` object keys from spec (`isSuperadmin`, `isSuperadminStrict` maybe `isStrictSuperadmin`, `allowedDocTypes`, `allowedDepartments`, `canImport`, `canManageUsers`, `canManageSmtp`, `canRunScan`, `canClearAllLogs`, `canManageDepartments`, `canUseDraftingReview`, `canFillDocumentNumber`). Keep top-level `allowedDocTypes` prop on Create compatibility if page relies on it (already controller passes it).

**Steps:**
- [ ] Write failing `AuthTest` porting login/register/pending/logout/change-password rules and asserting shared `permissions` for superadmin vs admin vs user; assert admin denied account approvals in perms, legacy user no drafting.
- [ ] Run test → fail.
- [ ] Implement requests/action/controller/shared props; keep exact strings. (Frontend pages updated later.)
- [ ] Run tests → pass; Pint; commit `refactor: move auth to requests actions and permission props`.

### Task 15: User approvals actions, requests, controller

**Files:**
- Create: `app/Http/Requests/UserApproval/{CreateAccountRequest,SetRoleRequest,UpdateDepartmentsRequest}.php`, `app/Actions/Users/{CreateAccount,ApproveAccount,RejectAccount,DeleteAccount,SetRole,UpdateDepartments}.php`, `app/Http/Controllers/UserApprovalsController.php` (replace)
- Test: `tests/Feature/UserApprovalTest.php`

**Interfaces:**
- Actions preserve exact rules: create sanitization `kode` A-Z0-9 length 2-10, email optional valid/unique, password min 6 confirmed, role superadmin/admin, dept; created approved; **Spatie role assigned + legacy `users.role` synced**. Approve: strict superadmin only, status approved, create NotificationRecipient firstOrCreate email+dept when valid email (label `Nama (KODE)`), dispatch approval notification via NotificationDispatcher, clear auto-notify cache and force-run scan; reject rejected; delete self blocked + reassign agreements/histories/recipient added_by to current strict superadmin then delete; setRole strict superadmin, role superadmin/admin + dept ALL + sync role; updateDepartments sanitize list/NONE, first allowed dept as default.
- Controller `index`: strict superadmin only redirect with exact access-denied flash to `agreements.index`; props `usersList`, `allDepartments`, counts/tabs/search per old Vue contract.

**Steps:**
- [ ] Write failing `UserApprovalTest` porting `test_only_two_roles...` expectations (create/delete SCA, admin denied) + approve/reject/role/departments/delete reassignment/search/tab props; assert Spatie role and legacy column both updated; run auto scan behavior.
- [ ] Run test → fail.
- [ ] Implement requests/actions/controller porting `UserApprovalsController`; use strict superadmin policy for all actions.
- [ ] Run test → pass; Pint; commit `refactor: move user approvals to actions and requests`.

### Task 16: Notifications actions, controller, and routes

**Files:**
- Create: `app/Http/Requests/Notifications/{AddRecipientRequest}.php`, `app/Actions/Notifications/{AddRecipient,ToggleRecipient,DeleteRecipient,ClearLogs,RunNotificationScan}.php`, `app/Http/Controllers/NotificationsController.php` (replace)
- Test: `tests/Feature/NotificationsPageTest.php`

**Interfaces:**
- Controller index runs throttled scan, props exact old keys (`upcomingH`, `emailLogs`, `recipients`, `recipientDepts`, `smtpStatus`, etc.), scoping for non-privileged (added_by/email/dept ALL or allowed depts; logs own/accessible dept, limit 100), add recipient validation + forced allowed dept/error, after add clears cache + force scan + flash count, toggle/delete permission, run-now privileged force scan flash count, clear logs privileged all else own user_id/recipient_code.
- Actions return results/arrays consumed by controller.

**Steps:**
- [ ] Write failing `NotificationsPageTest` porting old notification page/recipient flow assertions: page props/scoping, add/toggle/delete recipient permissions + cache clear/run, clear logs scope, run-now privilege, preview HTML fields, exact flash texts.
- [ ] Run test → fail.
- [ ] Implement requests/actions/controller; use NotificationDispatcher/DeadlineScanner/RecipientResolver.
- [ ] Run test → pass; Pint; commit `refactor: move notifications page to actions and scanner`.

### Task 17: SMTP settings controller, requests, and action

**Files:**
- Create: `app/Http/Requests/SmtpSetting/{SaveSmtpSettingsRequest,TestSmtpEmailRequest}.php`, `app/Actions/Notifications/SaveSmtpSettings.php`, `app/Actions/Notifications/SendTestEmail.php`, `app/Http/Controllers/SmtpSettingsController.php` (replace)
- Test: `tests/Feature/SmtpSettingsTest.php`

**Interfaces:**
- `SaveSmtpSettings::execute(array $input): SmtpSetting`: validate/port≥1, encryption tls/ssl/'' fallback tls, blank password preserves existing, sender name fallback `Medquest Agreement Alert (LAC)`, sender email fallback username.
- `SendTestEmail::execute(string $to): array{ok:bool,channel:?string,error:?string}` using `MailSender::send` with subject `[MEDQUEST TEST] Email Gateway Verification` and test HTML; controller flash exact success/error strings.
- SMTP page/actions allowed privileged (superadmin/admin) via policy; denied flash `Access denied. System SMTP configuration is restricted to Superadmin.` redirect notifications.index.

**Steps:**
- [ ] Write failing `SmtpSettingsTest` covering defaults page props (`smtp`, `smtpStatus`), save normalization/password preservation/fallback fields, test email success/failure/channel, admin allowed, legacy user denied.
- [ ] Run test → fail.
- [ ] Implement request/actions/controller porting `SmtpSettingsController`.
- [ ] Run test → pass; Pint; commit `refactor: move smtp settings to actions and mail sender`.

### Task 18: Import workbook reader, row mapper, template builder

**Files:**
- Create: `app/Services/Import/{WorkbookReader,RowMapper,TemplateBuilder}.php`, `tests/Unit/ImportRowMapperTest.php`, `tests/Feature/ImportTemplateAndReaderTest.php`

**Interfaces:**
- `WorkbookReader` reads `.xlsx` (ZipArchive + SimpleXML) and `.csv` into rows with sheet/cell values, handles shared strings/inline strings/serial dates; method `read(string $path, string $originalName): array`.
- `RowMapper::map(array $rawRows, string $docTypeMode, string $defaultDept, string $statusMode, array $context): array` returns `['rows'=>..., 'skipped'=>..., 'summary'=>...]` porting legacy website formats, flexible dates/serial dates, expiry tier/status inference, empty/legend/footer skipping, doc type mapping, department normalization, company/status handling.
- `TemplateBuilder` generates template XLSX for type `ALL|COOPERATION|COMPANY|PRINCIPAL|DRAFTING_REVIEW` using `XlsxWriter`? Task 20 introduces XlsxWriter; create minimal shared `app/Services/Export/XlsxWriter.php` in this task or Task 20 earlier? To avoid forward dependency, move `XlsxWriter` creation into Task 18 and reuse in import/export: `XlsxWriter::write(array $sheets, string $path): void` (hand-rolled zip/xml; support strings, merges, widths, styles, optional logo drawing needed by export). TemplateBuilder uses XlsxWriter; tests unzip template and assert sheet/header strings/rows; `filename()` returns `Medquest_Import_Template_{TYPE}.xlsx`.

**Steps:**
- [ ] Write failing tests: template for ALL/each type exists, unzip XML contains expected headers/title/logo?; reader reads generated template + CSV + legacy xlsx fixtures (create fixtures programmatically via ZipArchive if none), mapper parses legacy website rows, dd/mm/yyyy + Excel serial dates, infers expiry/status/doc_type, skips legend/empty/footer rows; assert row shape compatible with old preview (`document_number`, customer, etc.).
- [ ] Run tests → fail.
- [ ] Implement XlsxWriter + WorkbookReader + RowMapper + TemplateBuilder porting `XlsxImportService` template/parsing logic; no new dependencies.
- [ ] Run tests → pass; Pint; commit `feat: add import workbook reader mapper and template builder`.

### Task 19: Import preview, executor, controller, and routes

**Files:**
- Create: `app/Services/Import/{ImportPreview,ImportExecutor}.php`, `app/Http/Controllers/ImportController.php` (replace), `app/Http/Requests/Import/{PreviewImportRequest,ConfirmImportRequest}.php`, `tests/Feature/ImportFlowTest.php`
- Modify: `routes/web.php` import routes if needed (keep existing paths/names)

**Interfaces:**
- `ImportPreview::create(...)` returns array session payload keys `filename, rows, skipped, summary, options` stored under `medquest_import_preview`; duplicate detection within user-visible scope by `(doc_type|department|upper(document_number))` (skip empty/N/A) and `(doc_type|department|upper(document_title ?: customer))` adds `duplicate_id`; forced allowed dept handling.
- `ImportExecutor::confirm(array $preview, array $selectedRows, array $overrides, string $duplicateMode, User $user): array` returns `['imported','updated','skipped']`; transaction; canonical doc_type/dept/company defaults, status/tanggal_selesai, next `no_urut_dokumen` per type, CREATE history, update mode updates existing duplicate, skip mode, insert mode; superadmin/admin firstOrCreate department `Division`; history creator log semantics inspect old `ImportController`.
- Controller actions: GET `download_template` response filename `Medquest_Import_Template_{TYPE}.xlsx` with content type xlsx + no-store cache headers; `preview` validates file xlsx/csv and modes; `confirm`; `clearPreview`; blocked for drafting-only user (as old `is_drafting_review` always false; keep hook via permissions if no drafting role). Props `importDepts`, `defaultImportDept`, `preview`.

**Steps:**
- [ ] Write failing `ImportFlowTest` porting existing `test_excel_import_parses_website_formats_dates_expiry_and_status` + template download/preview/confirm/duplicate modes/overrides/permissions/clear preview; assert session key/shape and resulting DB rows/histories/numbering/messages. Run → fail.
- [ ] Implement preview/executor/controller/requests porting `ImportController` and remaining `XlsxImportService` parsing details not yet covered; ensure CSV/xlsx.
- [ ] Run test → pass; Pint; commit `refactor: move excel import to services and actions`.

### Task 20: Export XlsxWriter extensions, agreement/deadline reports

**Files:**
- Create: `app/Services/Export/{AgreementReport,DeadlineReport}.php` (extend `XlsxWriter` from Task 18 as needed), `tests/Unit/AgreementReportTest.php`, `tests/Feature/DeadlineReportTest.php`

**Interfaces:**
- `AgreementReport::build(array $filtered, User $user): array` returns export metadata (`dataset` rows/columns/header groups/title/subtitle/form_meta/filename/row states) matching old `ExportDatasetService` per doc type columns and form metadata (`MJG-EXP-...`, drafting `MJG-FOR-LAC.12-001-02` rev 00/01, show_form_meta only company Medquest Jaya Global, filename pattern).
- `DeadlineReport::build(array $items): array` columns No., Dept, Company, Customer / Document Title, Document No., Expiry Date, Days Left, Status, Created By; title `DEADLINE MONITORING (H-90 TO H-0)`; filename pattern.
- `AgreementQuery::filteredForExport` used; dataset modes `agreements`/`deadlines`; row state resolution `canceled/approved/expired/warning/normal`; xlsx generated via XlsxWriter with styles/header groups/logo/form meta.

**Steps:**
- [ ] Write failing tests asserting exact columns/header groups/titles/form meta/filenames/states and XML assertions on generated xlsx (sheet names, cell strings, merges, logo media present) for each doc type + deadlines + Medquest Jaya Global form meta vs other company.
- [ ] Run tests → fail.
- [ ] Implement reports + writer extensions porting `ExportDatasetService` and `XlsxExportService`; keep output layout compatible.
- [ ] Run tests → pass; Pint; commit `feat: add agreement and deadline export reports`.

### Task 21: Export controller and parity tests

**Files:**
- Modify: `app/Http/Controllers/ExportController.php`, `routes/web.php`, `tests/Feature/MedquestSystemTest.php` (export test stay/port if props change)
- Test: `tests/Feature/ExportFlowTest.php`

**Interfaces:**
- `ExportController@index` uses `AgreementQuery::filteredForExport` + `AgreementReport`/`DeadlineReport`; GET/POST `/export`; props `datasetMode`, `dataset` (rows/cells), `filters`, `departments`, `companyOptions`, export metadata; `?download=xlsx` returns attachment with exact filename/content type; respects filters/scoping/drafting natural order; print page unchanged.

**Steps:**
- [ ] Write failing `ExportFlowTest` porting/additional assertions: page component `Export/Index` props/filters/dataset, xlsx download header/body and scope, deadline dataset, draft natural order export. Run → fail.
- [ ] Implement controller; remove raw old service calls.
- [ ] Run export tests → pass; Pint; commit `refactor: move export to reports and controller`.

### Task 22: Cron endpoints, artisan command, and legacy redirect

**Files:**
- Create/Modify: `app/Http/Controllers/CronController.php`, `LegacyRedirectController.php`, `routes/console.php`, `tests/Feature/CronAndLegacyRedirectTest.php`

**Interfaces:**
- Cron controller GET/POST `/cron_notify.php` and `/cron-notify` CSRF-exempt returns JSON `{timestamp, sent_count, details}` using `DeadlineScanner`; no auth.
- Artisan command `medquest:notify-deadlines` prints exact header/time/count/detail lines and scheduled hourly via `Schedule::command`.
- Legacy redirect maps every `?page=` value from spec preserving remaining query; `change_password` adds `change_password=1` then redirects `agreements.index`; unknown -> agreements.index if logged in else login; GET/POST root.

**Steps:**
- [ ] Write failing tests for cron JSON shape and no CSRF/auth, command output + scanner count, all legacy page mappings/query preservation/fallback authenticated vs guest. Run → fail.
- [ ] Implement controllers/command/schedule porting old logic.
- [ ] Run tests → pass; Pint; commit `refactor: move cron and legacy redirect to new modules`.

### Task 23: Inertia shared contract, app shell, and auth Vue pages

**Files:**
- Modify: `resources/js/app.js`, `app/Http/Middleware/HandleInertiaRequests.php` (server `permissions` final), `resources/js/Layouts/AppLayout.vue`, `GuestLayout.vue`, `resources/js/Components/{FlashMessage,Modal,ThemeSwitcher}.vue`, `resources/js/Pages/Auth/{Login,RegisterPending}.vue`
- Create: `resources/js/lib/permissions.js` or composable if needed
- Test: PHP `tests/Feature/SharedPropsTest.php`

**Interfaces:**
- Shared Inertia props final: `auth.user`, `permissions` keys from Task 14, `flash`, `layout` from `LayoutDataBuilder` for every authenticated page (layout uses current URI/query to set currDept/selectedProses exactly old behavior).
- Vue shell keeps visual appearance, theme switcher/tooltip fix, sidebar conditional links based on `permissions`/layout props (no client role logic), logout/password modal posts `/change-password`, flash rendering, responsive behavior unchanged.

**Steps:**
- [ ] Write failing `SharedPropsTest` asserting shared props exist on dashboard/detail/notifications pages and layout values (sidebar depts/counts/badges) match old for admin vs user; run fail.
- [ ] Implement HandleInertiaRequests using LayoutDataBuilder/User helpers; update app.js/layouts/auth/common Vue components; run `npm run build`.
- [ ] Run test + build → pass; Pint changed PHP; commit `refactor: rebuild inertia shell and auth pages`.

### Task 24: Agreements dashboard components and page

**Files:**
- Create: `resources/js/Components/agreements/{FilterBar,StatusTabs,AgreementTable,StatusModal,NoteModal,DraftingDatesModal,FillDocNoModal,AddDepartmentModal,DeleteConfirm}.vue`, `resources/js/composables/useAgreementFilters.js`
- Modify: `resources/js/Pages/Agreements/Index.vue`
- Test: `npm run build`; feature props unchanged (`AgreementRoutesTest` still green)

**Interfaces:**
- `Index.vue` consumes `AgreementQuery::dashboard` props; renders filters/status counts/stats/table/pagination/badges/actions exactly old UI; modals post canonical endpoints (`POST` with action paths `/agreements/{id}/notes`, `/status`, `/drafting-dates`, `/document-number`, `/agreements/bulk-delete`, `/agreements/{id}` delete, `/departments`); uses Inertia router/useForm with flash; server permissions decide visible actions.

**Steps:**
- [ ] Rewrite dashboard page/components; preserve classes/styles/markup structure for parity visual behavior; add `useAgreementFilters` query serialization (dept/doc_type/status/proses/company/date/search/sort/page) matching server keys.
- [ ] Build `npm run build`; run agreement route tests → pass.
- [ ] Commit `refactor: extract agreement dashboard components`.

### Task 25: Agreement form and detail pages

**Files:**
- Create: `resources/js/Components/agreements/{AgreementFormSections,FileField,DraftingFields,HistoryTimeline}.vue` (or split as needed)
- Modify: `resources/js/Components/AgreementForm.vue` (thin or remove), `resources/js/Pages/Agreements/{Create,Edit,Detail}.vue`
- Test: `npm run build`; `AgreementRoutesTest` detail/create props

**Interfaces:**
- Create/Edit form submits to `POST /agreements` / `PATCH /agreements/{id}` with all fields/validation error display; doc type selection/per-type sections; drafting dates/NA/textarea; department OTHER/custom; parent select; upload; note prefix; status/tanggal selesai; delete not on form.
- Detail renders agreement metadata/expiry/creator/parent/children/attachment/drafting log/Actions card modals/history timeline/Print/Back/Edit matching old page; modals reuse components; server data from controller.

**Steps:**
- [ ] Rewrite form/detail Vue using new components/props and canonical endpoints; ensure Basecoat classes and print CSS preserved.
- [ ] Run `npm run build` + PHP `AgreementRoutesTest` → pass.
- [ ] Commit `refactor: rebuild agreement form and detail pages`.

### Task 26: Import/Export Vue pages

**Files:**
- Modify: `resources/js/Pages/Import/Index.vue`, `resources/js/Pages/Export/Index.vue`
- Create: components under `resources/js/Components/import/` or `export/` as needed

**Interfaces:**
- Import page preserves template download links (`?download_template=TYPE`), upload form fields (excel_file, doc_type_mode, default_dept, status_mode), preview table with checkboxes/row overrides (row_doc_type/row_department/row_company/row_status), duplicate_mode controls, actions preview/confirm/clear posting existing routes; displays skipped rows/summary/flash.
- Export page preserves dataset switch (agreements/deadlines), filters/apply/reset/print, table preview/columns/cells from server `dataset`, xlsx download link `?download=xlsx` with query; no client-side export reshaping.

**Steps:**
- [ ] Rewrite pages/components against server props; build passes.
- [ ] Run import/export feature tests → pass (server contracts unchanged).
- [ ] Commit `refactor: rebuild import and export pages`.

### Task 27: Notifications, SMTP, and User Approvals Vue pages

**Files:**
- Modify: `resources/js/Pages/Notifications/Index.vue`, `Smtp/Settings.vue`, `UserApprovals/Index.vue`
- Create shared components under `resources/js/Components/notifications/`, `user-approvals/` as needed

**Interfaces:**
- Notifications page renders upcoming deadlines, recipients table with add/toggle/delete, logs table with HTML preview modal, clear logs/run scan, SMTP gateway notice, respecting `permissions` server values.
- SMTP page renders config form + test email section + status; save/test posting existing endpoints; displays channel/error flash.
- User approvals renders tabs/counts/search, create account form, approve/reject/delete/role/departments actions with server permissions; preserves exact modal behavior.

**Steps:**
- [ ] Rewrite pages/components; `npm run build` passes; run notifications/SMTP/user-approval tests → pass.
- [ ] Commit `refactor: rebuild notification smtp and approvals pages`.

### Task 28: Baseline migration, seeders split, and middleware removal

**Files:**
- Create: `database/migrations/2026_12_19_000002_create_medquest_tables.php` (idempotent baseline matching final schema incl departments/agreements/agreement_histories/email_notifications/notification_recipients/smtp_settings; aligns legacy users columns/role varchar/email nullable via guarded hasColumn/type checks), `database/seeders/ReferenceDataSeeder.php`, `database/seeders/DemoSeeder.php`
- Modify: `database/migrations/0001_01_01_000000_create_users_table.php` (final fresh users schema: email nullable unique, departemen_default, allowed_departments, role varchar(30) default user, status enum, columns), `database/seeders/DatabaseSeeder.php`, `bootstrap/app.php`, `app/Http/Middleware/EnsureMedquestDatabase.php` (remove), `app/Services/MedquestDatabaseService.php` (delete), `tests/Feature/MigrationAndSeederTest.php`
- Delete: old 2026_11/12 migration files (keep published Spatie permission migration), `storage/framework/medquest_rev.txt` references.

**Interfaces:**
- Fresh DB: framework base migrations + Spatie + baseline create final schema. Existing legacy DB: baseline `hasTable`/`hasColumn` guards only add missing tables/columns/indexes/FKs safely; no data deletion/rename.
- `ReferenceDataSeeder` idempotent: departments 10, default SMTP, calls RolesAndPermissionsSeeder; `DemoSeeder`: four users with roles synced/password medquest123/approved/ALL/null email and 4 sample agreements+histories; must not delete non-demo users. `DatabaseSeeder` calls ReferenceDataSeeder (and DemoSeeder only when explicitly in tests? Keep tests seeding DatabaseSeeder expecting demo users/samples: call DemoSeeder in DatabaseSeeder but document production never runs DatabaseSeeder; reference seeder safe. Ensure demo cleanup not destructive).
- Remove `EnsureMedquestDatabase` from bootstrap middleware and delete service/rev marker/opcache/view clear logic.

**Steps:**
- [ ] Write failing `MigrationAndSeederTest`: `migrate:fresh` schema has all final columns/spatie tables; running baseline twice no errors; seeding DatabaseSeeder gives 4 users roles synchronized + 10 depts + 4 samples; running ReferenceDataSeeder twice idempotent non-destructive; legacy-schema simulation (create old tables minimal then run baseline) adds missing columns without dropping data. Run fail.
- [ ] Implement baseline/seeders/middleware removal/delete old migrations.
- [ ] Run full test suite (old feature tests use RefreshDatabase; verify all pass); run `php artisan migrate:fresh --env=testing` sanity if needed; Pint; commit `refactor: baseline schema seeders and remove runtime migration middleware`.

### Task 29: Legacy cleanup and final verification

**Files:**
- Delete: `app/helpers.php`, legacy `app/Services/AgreementAccessService.php`, `AgreementQueryService.php`, `DraftingReviewService.php`, `ExportDatasetService.php`, `LayoutDataService.php`, `NotificationService.php`, `XlsxImportService.php`, `XlsxExportService.php`, legacy code/replaced page files not used; remove `app/helpers.php` from composer.json autoload `files` (and run `composer dump-autoload`)
- Modify: `app/Models/User.php` remove legacy role-column auth helpers that conflict (`isSuperadmin`/`isStrictSuperadmin` only if no longer required; keep `isSuperadmin()` returning Spatie privileged if tests/compat call it), `bootstrap/app.php`, route cleanup, tests cleanup.
- Verify: full `php artisan test`, `vendor/bin/pint --test`, `npm run build`, `git status` clean (only intentional).

**Interfaces:**
- No global helper calls remain (`rg "set_flash|get_flash|current_user|is_superadmin|format_date_medquest|get_expiry_info|get_doc_type_meta|get_process_status_meta|compare_drafting" app resources routes` returns none).
- All controllers thin: authorize/validate/call action or query/render; no raw schema checks; no `Auth::check()` manual routes except intentional legacy.
- Final parity tests from old `MedquestSystemTest` and `DraftingReviewAccessTest` all ported/green (no weakened assertions); all unit/feature tests pass; Vite production build succeeds; Pint clean.

**Steps:**
- [ ] Update HandleInertiaRequests/any remaining references; delete legacy files + helper autoload; clean old unused Vue files and old routes/methods.
- [ ] Run targeted search for leftover helper usage and fix.
- [ ] Run `php artisan test` (full), `vendor/bin/pint --test`, `npm run build` → all pass.
- [ ] Run git diff/status review; commit `refactor: remove legacy helpers and services` (exclude untracked session files/artifacts).
- [ ] Update spec/plan deployment note if needed (backup, `php artisan migrate --force`, `php artisan db:seed --class=RolesAndPermissionsSeeder --force`, build assets; never run demo seeders in prod).

---

## Self-Review Notes

- Spec coverage: all 11 parity areas map to Tasks 1–22 and 23–29; RBAC mapping/seeder tests in Tasks 1, 5, 15, 28; baseline/middleware removal in 28; cleanup/final gate in 29.
- Type consistency: enums/services signatures above are reused identically in later tasks (`DateFormatter`, `ExpiryCalculator`, `AgreementQuery`, `NotificationDispatcher`, `MailSender`, `XlsxWriter`, actions). If implementation adjusts a signature, update all consumers and this interface block.
- Review Focus tests were placed in Tasks 3 (dates/expiry), 4/6/7 (drafting), 5/15/23 (privileges/RBAC), 8/9/16 (notifications).
