# Livewire + Basecoat UI Migration Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Migrate mjg-legal from Inertia/Vue/shadcn-vue to Livewire 4 + Basecoat UI (`nova` style), keeping the current visual design, pruning the Agreements resource in favor of a dedicated Dashboard and canonical Documents resource, adding a DB-backed Document Types resource, and replacing SweetAlert with native Basecoat toasts.

**Architecture:** Full-page Livewire 4 components render Blade views inside Basecoat-styled layouts. Existing domain Actions, Services, Policies, models, and business rules stay in place; Livewire components and thin controllers call them. Documents becomes the only user-facing workflow resource (`/documents`), Dashboard gets its own page (`/dashboard`), and `DocumentType` replaces the hard-coded `DocType` enum. Notifications use a small `Toast` helper writing structured payloads to session flash, rendered by native Basecoat toast markup; Inertia/Vue packages remain only until each page is migrated, then are removed.

**Tech Stack:** Laravel 13.17, PHP 8.3+, Livewire 4, Basecoat CSS 1.4 (`nova` style), Tailwind CSS 4, Laravel Vite plugin, Geist font, PHPUnit, Spatie Laravel Permission.

**Spec:** `docs/superpowers/specs/2026-12-20-livewire-basecoat-migration-design.md`

## Global Constraints

- Keep the current UI design: brand blue `#101098`, Geist font, existing light/dark tokens and semantic classes, sidebar/nav structure, two-column brand login page, cards/tables/dialogs/buttons, and responsive behavior.
- Use `ideagrovestudio/basecoat-starter` (dev installer) with `--stack=livewire --style=nova`; keep `livewire/livewire ^4.0` and `basecoat-css ^1.4`.
- Remove `realrashid/sweet-alert` and `sweetalert2`; do not keep SweetAlert config, views, or published assets.
- Notifications use native Basecoat `.toaster`/`.toast` markup and are customized per category (`success`, `info`, `warning`, `error`); do not add another notification package.
- Keep internal domain names (`Agreement`, `agreements` table, existing Actions/Services) unchanged; only user-facing routes/names become `documents.*` / `dashboard.index`.
- Remove all `/agreements*` routes and legacy un-prefixed `/create`, `/edit/{id}`, `/detail/{id}` routes. Canonical document routes use `/documents`.
- `DocumentType` is the only runtime document-type source. Delete `App\Enums\DocType`. Keep only the four system-code constants; no metadata methods/attributes and no query helpers. Use native Basecoat badges (`<span class="badge" data-variant="secondary">`).
- Keep only CRUD fields on `document_types`: `id`, `uuid`, `code` (unique uppercase), `title`, `is_active`, timestamps; seed the four existing types in the migration.
- Add permission `manage-document-types` for superadmin and admin only (not user).
- Preserve existing permissions, document visibility, drafting-review restrictions, validation rules, and domain workflow behavior.
- Keep the earlier tunnel trust-proxies change in `bootstrap/app.php`, cron CSRF exceptions, and do not touch unrelated dirty/untracked files.
- Every task ends with focused tests passing and a commit. Final checks: `php artisan test`, `npm run build`, `php artisan route:list`, `php artisan view:cache`.

## Review Focus

- **Pagination/filter state across Dashboard and Documents** — changing filters, sorting, per-page, or page in one view must not leak into the other or reset unexpectedly. Pinned by tests in Task 7.
- **Toast lifecycle and no login success toast** — toast payloads render once with the right category/markup, survive a redirect, and disappear on the next visit; login must not emit a success toast. Pinned by tests in Tasks 1, 3, and 4.
- **DocumentType routing and delete guards** — `/documents/types` must win over `/documents/{document}` even when a document UUID could collide, and referenced types cannot be deleted. Pinned by tests in Task 6 and route tests in Task 7.
- **Drafting-review and custom-type access rules** — non-privileged users cannot see or act on `DRAFTING_REVIEW` documents/actions, while custom active types follow standard workflow and appear in filters/forms. Pinned by tests in Tasks 5, 6, and 8.
- **Special document workflow parity after DocType removal** — `COMPANY`, `PRINCIPAL`, and `DRAFTING_REVIEW` keep their required fields, status transitions, numbering, presenter labels, and export/email titles. Pinned by tests in Tasks 5 and 8.

---

## File Structure

- `app/Support/Toast.php` — session-flash toast payload writer.
- `app/Support/PermissionPayload.php` — shared permission flags extracted from `HandleInertiaRequests`.
- `app/Models/DocumentType.php` — DB-backed type model; replaces `app/Enums/DocType.php`.
- `app/Livewire/**` — full-page Livewire components grouped by resource: `Auth`, `Dashboard`, `Documents`, `Documents\Types`, `Companies`, `Departments`, `Import`, `Export`, `Notifications`, `SmtpSettings`, `UserApprovals`, `Settings\{Users,Roles,Permissions}`.
- `app/Livewire/Concerns/InteractsWithDocumentListing.php` — shared listing filters/query/sort/modal actions for Dashboard and Documents.
- `resources/views/components/layouts/{base,app,guest}.blade.php` — Basecoat layouts.
- `resources/views/components/{toaster,toast,document-type-badge,theme-switcher,...}.blade.php` — shared Blade UI pieces.
- `resources/views/livewire/**` — page and partial Blade views.
- `resources/views/{auth,import,export}/**` — thin Blade shells for auth pending and download-capable pages.
- `resources/css/app.css`, `resources/js/app.js`, `vite.config.js` — Basecoat CSS/JS and Vite entry cleanup.
- `database/migrations/*_create_document_types_table.php`, `database/seeders/RolesAndPermissionsSeeder.php`.
- `routes/web.php` — canonical routes and Livewire component routes.
- Tests under `tests/Feature/**` and `tests/Unit/**`, updating existing Inertia assertions to Livewire/view/DB/toast assertions.

---

### Task 1: Remove SweetAlert leftovers

**Files:**
- Modify: `composer.json`, `package.json`, `routes/` unaffected
- Modify: `app/Http/Controllers/{Auth,Agreement,Company,Department,UserApprovals}Controller.php`
- Delete: `config/sweetalert.php`, `resources/views/vendor/sweetalert/`, `public/vendor/sweetalert/`
- Test: `tests/Feature/AuthTest.php`

**Interfaces:**
- Consumes: existing `medquest_flash` session key temporarily restored for this task.
- Produces: no SweetAlert dependency; all 11 controllers have a working temporary `flash()` helper; login still has no success flash.

- [ ] **Step 1: Add/adjust the regression assertion**

In `tests/Feature/AuthTest.php`, ensure the successful login test asserts the login success flash was removed (`$response->assertSessionMissing('medquest_flash');`) and remove any assertion expecting `Welcome back`. Add a test name such as `test_successful_login_does_not_flash_success_notification`.

- [ ] **Step 2: Run the focused test**

Run: `php artisan test tests/Feature/AuthTest.php`
Expected: current broken helper or login assertion fails as expected; note the failure.

- [ ] **Step 3: Remove packages and published files**

Run:
```bash
composer remove realrashid/sweet-alert
npm uninstall sweetalert2
rm -rf config/sweetalert.php resources/views/vendor/sweetalert public/vendor/sweetalert
```
Restore the five controllers' broken helper body (`flash()->{\$type}(\$message);`) to the previous baseline implementation:
```php
session()->flash('medquest_flash', [
    'type' => $type,
    'message' => $message,
]);
```
Do not restore the removed `AuthController::login` success flash call.

- [ ] **Step 4: Verify and commit**

Run: `php artisan test tests/Feature/AuthTest.php` and `git diff --check`.
Expected: PASS; no SweetAlert references remain (`git grep -n sweet-alert` / `git grep -n sweetalert2` return nothing).
```bash
git add composer.json composer.lock package.json package-lock.json app/Http/Controllers/AuthController.php app/Http/Controllers/AgreementController.php app/Http/Controllers/CompanyController.php app/Http/Controllers/DepartmentController.php app/Http/Controllers/UserApprovalsController.php tests/Feature/AuthTest.php
git commit -m "remove SweetAlert leftovers and restore flash baseline"
```

---

### Task 2: Install Livewire 4 and Basecoat starter

**Files:**
- Modify: `composer.json`, `package.json`, `resources/css/app.css`, `resources/js/app.js`
- Create from installer: `resources/views/components/layouts/*`, `resources/views/components/theme-switcher.blade.php` (kept as starter reference; layouts finalized in Task 4)
- Delete/revert starter-generated files: starter auth/settings/showcase/dashboard components and views, `routes/auth.php`, and patches to `routes/web.php` and `app/Models/User.php`

**Interfaces:**
- Consumes: current Vite entry and Inertia pages still working.
- Produces: `livewire/livewire` and `basecoat-css` installed; `basecoat-css/all` imported in `app.js`; `@import 'basecoat-css/nova';` in `app.css`; existing app boots and builds.

- [ ] **Step 1: Install packages and run installer**

Run:
```bash
composer require --dev ideagrovestudio/basecoat-starter
php artisan basecoat:install --stack=livewire --style=nova --force
```
Inspect `git status` and `git diff`.

- [ ] **Step 2: Reconcile starter outputs**

Keep the installed `livewire/livewire` and `basecoat-css` dependencies and Basecoat entry imports. Revert starter changes to `routes/web.php`, `app/Models/User.php`, and remove `routes/auth.php` plus generated starter auth/settings/dashboard/showcase PHP/Blade files. Do not adopt starter auth routes or user-field assumptions.

Ensure:
- `resources/js/app.js` starts with `import 'basecoat-css/all';` while preserving existing Inertia/Vue setup for now.
- `resources/css/app.css` imports `@import 'basecoat-css/nova';` and `@import 'basecoat-css/typeset';` after `@import 'tailwindcss';`, with existing shadcn import, token blocks, Geist font, and custom classes preserved after them.
- `vite.config.js` still serves `resources/css/app.css` and `resources/js/app.js` with the Geist bunny font.

- [ ] **Step 3: Verify coexistence**

Run: `php artisan test` and `npm run build`.
Expected: existing test suite and build pass with both stacks installed.

- [ ] **Step 4: Commit**

```bash
git add composer.json composer.lock package.json package-lock.json resources/css/app.css resources/js/app.js resources/views/components/layouts resources/views/components/theme-switcher.blade.php
git commit -m "install Livewire 4 and Basecoat nova"
```
Ensure no starter auth/route/User files are staged.

---

### Task 3: Native Basecoat toast system

**Files:**
- Create: `app/Support/Toast.php`
- Create: `resources/views/components/toaster.blade.php`, `resources/views/components/toast.blade.php`
- Modify: `resources/css/app.css` (category overrides)
- Modify: `app/Http/Controllers/{SmtpSettings,Auth,Department,Import,Notifications,Role,Agreement,Company,User,Permission,UserApprovals}Controller.php`
- Modify: 11 FormRequests with `failedValidation` (`Import/PreviewImportRequest`, `SmtpSetting/TestSmtpEmailRequest`, `Auth/LoginRequest`, `Auth/ChangePasswordRequest`, `Agreements/StoreAgreementRequest`, `Agreements/UpdateAgreementRequest`, `Agreements/FillDocumentNumberRequest`, `Agreements/UploadFileRequest`, `Agreements/StoreNoteRequest`, `Agreements/UpdateDraftingDatesRequest`, `UserApproval/CreateAccountRequest`)
- Modify: `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/Components/FlashMessage.vue`
- Test: `tests/Feature/ToastTest.php`; update `AuthTest`, `CompanyResourceTest`, `DepartmentResourceTest`, `ImportFlowTest`, `NotificationsPageTest`, `ReviewRegressionTest`, `SmtpSettingsTest`, `UserApprovalTest`

**Interfaces:**
- Produces: `Toast::SESSION_KEY = 'toasts'`, `Toast::success(string $description, ?string $title = null): void`, `Toast::error(...)`, `Toast::warning(...)`, `Toast::info(...)`, `Toast::flash(string $category, string $description, ?string $title = null): void`. Each appends `['category' => $category, 'title' => $title, 'description' => $description]` to the flashed `toasts` session array; default title is `Success`, `Error`, `Warning`, or `Information`.
- Produces: `<x-toaster />` renders `<ol id="toaster" class="toaster" role="list" aria-label="Notifications">` and `<x-toast :toast="$toast" />` renders Basecoat `.toast` markup with `data-category`, decorative icon, `<section><h2>title</h2><p>description</p></section>`, and close button in `<footer>`; error toasts use `role="alert"`.
- Produces: transitional Inertia share key `toasts => fn () => session('toasts')`; `FlashMessage.vue` consumes `page.props.toasts` and renders the same Basecoat toast markup.

- [ ] **Step 1: Write failing tests**

Create `tests/Feature/ToastTest.php` covering:
```php
Toast::success('Saved.');
$this->assertSame([[
    'category' => 'success', 'title' => 'Success', 'description' => 'Saved.',
]], session('toasts'));

$this->blade('<x-toaster />')->assertSee('data-category="success"', false)
    ->assertSee('Saved.')->assertSee('role="alert"', false); // for error case
```
Add category coverage for all four types, multiple toasts in one request, HTML escaping, and no legacy `medquest_flash`. Update existing flash assertions from `medquest_flash`/`flash` to `toasts` structure; keep login test asserting no success toast.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/ToastTest.php tests/Feature/AuthTest.php`
Expected: FAIL because `Toast`/`toasts` do not exist yet.

- [ ] **Step 3: Implement helper, Blade components, and CSS**

Implement `Toast` and Blade components. Add category-specific CSS overrides after Basecoat imports for `.toast[data-category='success|info|warning|error']` (accent border/background and icon color using existing theme tokens). Replace every controller helper body with `Toast::flash($type, $message);`; replace each FormRequest `failedValidation` write with `Toast::error($message)` (or appropriate category if already specified). Convert all 28 HTML messages to plain strings without `e()` or embedded HTML; structured title+description where a title existed (e.g. `Toast::error('...', 'Account Under Review')`), plain description otherwise; strip legacy Bootstrap/FontAwesome markup. Update `HandleInertiaRequests` and `FlashMessage.vue` for transitional rendering.

- [ ] **Step 4: Verify and commit**

Run: `php artisan test` and `npm run build`.
Expected: all tests pass; no `medquest_flash` references remain except historical tests updated appropriately; `git grep -n 'fas fa-\|fw-bold' app` returns related UI leftovers only if intentionally kept outside flash messages.
```bash
git add app/Support/Toast.php resources/views/components/toaster.blade.php resources/views/components/toast.blade.php resources/css/app.css app/Http/Controllers app/Http/Requests app/Http/Middleware/HandleInertiaRequests.php resources/js/Components/FlashMessage.vue tests
git commit -m "replace custom alerts with native Basecoat toasts"
```

---

### Task 4: Core Blade/Basecoat shell, layout data, and auth pages

**Files:**
- Create: `app/Support/PermissionPayload.php`
- Create: `resources/views/components/layouts/{base,app,guest}.blade.php`
- Create: `resources/views/components/theme-switcher.blade.php` (finalize per design)
- Create: `app/Livewire/Auth/Login.php`
- Create: `resources/views/livewire/auth/login.blade.php`, `resources/views/auth/register-pending.blade.php`
- Modify: `app/Providers/AppServiceProvider.php` (layout view composer), `app/Http/Controllers/AuthController.php`
- Delete: `resources/js/Pages/Auth/Login.vue`, `resources/js/Pages/Auth/RegisterPending.vue`
- Test: `tests/Feature/AuthTest.php`, `tests/Feature/SharedPropsTest.php`

**Interfaces:**
- Produces: `PermissionPayload::for(User $user): array` returning all current permission flags plus `canManageDocumentTypes`.
- Produces: layout view variables from `LayoutDataBuilder::forRequest(request(), $user, $currPage)` plus `$permissions`; `$user`, `$currPage`, `$currDept`, `$allowedDocTypes`, `$pendingDraftingDocNoCount`, sidebar counts/departments, and permission flags are available in `components.layouts.app`.
- Produces: `App\Livewire\Auth\Login` at route `GET /login` route name `login`; `Login::login()` authenticates identitas/password, handles pending/rejected toasts, redirects to `dashboard.index` with `dept` query when applicable.
- Produces: `AuthController::registerPending` renders the Blade `auth.register-pending` view with session `registered_pending` at `register.pending`; `AuthController` keeps register, logout, and change-password endpoints and uses `Toast`.

- [ ] **Step 1: Write failing auth/layout tests**

Extend `AuthTest` to assert:
- POST/GET login flows still work through the Livewire login page (successful login redirects to `/dashboard`, no success toast; invalid credentials show error; pending/rejected users see the corresponding error toast).
- Logout redirects to `/login` with `toasts` containing "You have been signed out."
- Guest/login page contains brand panel `#101098`, logo `/assets/img/logo_medquest.png`, and the Basecoat toaster.
Add a layout test in `SharedPropsTest` that a Blade page using `components.layouts.app` sees user/sidebar data and permission flags, including `canManageDocumentTypes`.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/AuthTest.php tests/Feature/SharedPropsTest.php`
Expected: FAIL because layouts/Livewire auth/new flags are absent.

- [ ] **Step 3: Implement shell and auth**

Build `components/layouts/base.blade.php` (doctype, meta csrf, title, theme init script, `@vite`, `@livewireStyles`, `@livewireScripts`, body with Geist font) and app/guest layouts preserving current design: sticky sidebar `#101098` brand tile, nav links (`/dashboard`, Documents dropdown `/documents` + `/documents/types`, Companies dropdown `/companies` + `/departments`, Settings gated links), user footer menu, change-password dialog, header theme switcher, content max width `1440px` and muted background, `<x-toaster />`. Guest layout preserves the two-column login brand panel and the non-login guest header. Add layout view composer in `AppServiceProvider` using `LayoutDataBuilder` and `PermissionPayload`. Extract shared permission payload from `HandleInertiaRequests` while keeping Inertia shared props during transition. Update `AuthController` redirects to `dashboard.index`, render Blade for `registerPending`, and remove Inertia render calls for login/register-pending. Implement the Livewire Login component and form; keep register, register-pending, logout, and change-password controller endpoints with Toast usage.

- [ ] **Step 4: Verify and commit**

Run: `php artisan test tests/Feature/AuthTest.php tests/Feature/SharedPropsTest.php` and `npm run build`.
Expected: PASS.
```bash
git add app/Support/PermissionPayload.php app/Providers/AppServiceProvider.php app/Livewire/Auth resources/views/components/layouts resources/views/components/theme-switcher.blade.php resources/views/livewire/auth app/Http/Controllers/AuthController.php resources/js/Pages/Auth tests/Feature/AuthTest.php tests/Feature/SharedPropsTest.php
git commit -m "add Basecoat shell layouts and Livewire authentication pages"
```

---

### Task 5: DocumentType model, schema, migration, and DocType removal

**Files:**
- Create: `database/migrations/*_create_document_types_table.php`, `app/Models/DocumentType.php`
- Delete: `app/Enums/DocType.php`
- Modify: `app/{Models/User.php,Services/DraftingReview/*,Services/Agreements/AgreementPresenter.php,Services/Export/AgreementReport.php,Services/Notifications/MessageBuilder.php,Http/Controllers/AgreementController.php,Http/Requests/Agreements/*,Actions/Agreements/*}`
- Create: `resources/views/components/document-type-badge.blade.php`
- Test: `tests/Unit/EnumsTest.php` (convert/remove DocType assertions), `tests/Feature/CreateAgreementTest.php`, `tests/Feature/AgreementQueryTest.php`, `tests/Feature/DraftingReviewAccessTest.php`, `tests/Feature/AgreementRoutesTest.php` (labels/badges)

**Interfaces:**
- Produces: `App\Models\DocumentType` with `$fillable = ['code','title','is_active']`, boolean cast for `is_active`, `getRouteKeyName(): string { return 'uuid'; }`, `scopeActive()`, `agreements()`, and constants `COOPERATION`, `COMPANY`, `PRINCIPAL`, `DRAFTING_REVIEW` only. No `meta`, `title`, `shortTitle`, `formNo`, badge color methods, or code-lookup helpers.
- Migration inserts four rows: `COOPERATION` → `LOG OF COOPERATION AGREEMENT`; `COMPANY` → `ORIGINAL COMPANY DOCUMENT`; `PRINCIPAL` → `LOG OF PRINCIPAL DOCUMENT`; `DRAFTING_REVIEW` → `LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS`, all active with UUIDs.
- Produces: `<x-document-type-badge :label="$label" />` renders `<span class="badge" data-variant="secondary">{{ $label }}</span>`.
- Produces: presenter rows use `type_label` (plain title from DB) instead of `type_meta`; all queries/validation use `DocumentType` rows and active scope.

- [ ] **Step 1: Write failing tests**

Add migration/model tests asserting table columns, four seeded codes/titles/active flags/UUID route key, and absence of metadata methods. Update `CreateAgreementTest`, `AgreementQueryTest`, and `DraftingReviewAccessTest` to expect `type_label` and DB-backed types; add assertions that `DocType` class no longer exists and custom active type codes pass validation. Add a test that drafting-review visibility still blocks non-privileged users and allowed doc types come from active `document_types` rows.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Unit/EnumsTest.php tests/Feature/CreateAgreementTest.php tests/Feature/AgreementQueryTest.php tests/Feature/DraftingReviewAccessTest.php`
Expected: FAIL because `DocumentType`, migration, or `type_label` do not exist.

- [ ] **Step 3: Implement schema/model and migrate usages**

Add migration and model; update seed data; replace every `DocType` reference with `DocumentType` lookups/constants, keeping special workflow branches keyed by the four constants. Keep `allowedDocTypes()` derived from active rows minus `DRAFTING_REVIEW` for non-privileged users; keep drafting catalog/numbering baselines for the four system codes and support custom active types using the existing standard numbering path. Update FormRequest validation to `Rule::exists('document_types', 'code')->where('is_active', true)` plus existing code-specific rules. Remove `Murmur`/metadata use; update AgreementController, Create/Update actions, UpdateProcessStatus, presenter, MessageBuilder, AgreementReport, DraftingCatalog, AgreementQuery, LayoutDataBuilder, and User. Add Blade badge component.

- [ ] **Step 4: Verify and commit**

Run: `php artisan test` and `php artisan migrate:fresh --seed` (using configured test/dev DB safely as existing workflow requires).
Expected: PASS; `git grep -n 'DocType' app database tests` returns no remaining runtime enum references.
```bash
git add database/migrations database/seeders app/Models/DocumentType.php app/Models/User.php app/Services app/Actions app/Http app/Enums resources/views/components/document-type-badge.blade.php tests
git commit -m "replace DocType enum with DocumentType model"
```

---

### Task 6: Document Types Livewire CRUD resource

**Files:**
- Create: `app/Livewire/Documents/Types/{Index,Create,Edit}.php`
- Create: `resources/views/livewire/documents/types/{index,create,edit}.blade.php`
- Modify: `database/seeders/RolesAndPermissionsSeeder.php`, `app/Support/PermissionPayload.php`, `routes/web.php`, navbar layout
- Test: `tests/Feature/DocumentTypeResourceTest.php`, `tests/Feature/SharedPropsTest.php`

**Interfaces:**
- Consumes: `DocumentType`, `Toast`, `PermissionPayload`, layout variables.
- Produces: full-page routes registered before dynamic `/documents/{document}` routes: `GET /documents/types` (`documents.types.index`), `GET /documents/types/create` (`documents.types.create`), `GET /documents/types/{documentType}/edit` (`documents.types.edit`). Mutations happen inside Livewire actions, not page-route POST/PATCH/DELETE routes.
- Produces: Livewire methods `Index::delete(string $uuid): void`; `Create::save(): void`; `Edit::save(): void`. All actions require `manage-document-types`; code normalized uppercase and immutable after create; delete rejected with toast when `agreements()->exists()`.
- Produces: `canManageDocumentTypes` permission flag; sidebar Documents submenu links All Documents and Document Types.

- [ ] **Step 1: Write failing tests**

Create `DocumentTypeResourceTest` covering guest redirect, unauthorized 403, authorized index/create/edit, uppercase + uniqueness validation, create/update/deactivate, delete allowed when unused, delete blocked with error toast when referenced, permission present for superadmin/admin and absent for user, and static route precedence over `/documents/{document}`. Update `SharedPropsTest` for `canManageDocumentTypes`.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/DocumentTypeResourceTest.php tests/Feature/SharedPropsTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement resource and navigation**

Add seeder permission and payload flag; build Livewire components and Blade views using Basecoat tables/cards/forms/buttons matching Companies/Departments visual patterns; implement authorization, uppercase code normalization, immutable code, validation, toasts, and delete guard. Register routes before document dynamic routes; add sidebar Document Types child link.

- [ ] **Step 4: Verify and commit**

Run: `php artisan test tests/Feature/DocumentTypeResourceTest.php tests/Feature/SharedPropsTest.php`.
Expected: PASS.
```bash
git add app/Livewire/Documents/Types resources/views/livewire/documents/types database/seeders/RolesAndPermissionsSeeder.php app/Support/PermissionPayload.php routes/web.php resources/views/components/layouts tests/Feature/DocumentTypeResourceTest.php tests/Feature/SharedPropsTest.php
git commit -m "add Document Types Livewire resource"
```

---

### Task 7: Prune Agreements routes; add Dashboard and Documents index

**Files:**
- Create: `app/Livewire/Concerns/InteractsWithDocumentListing.php`
- Create: `app/Livewire/Dashboard/Index.php`, `app/Livewire/Documents/Index.php`
- Create: `resources/views/livewire/dashboard/index.blade.php`
- Create: `resources/views/livewire/documents/index.blade.php` and shared partials `resources/views/livewire/documents/partials/{overview,filters,table,pagination,modals}.blade.php`
- Modify: `routes/web.php`, `resources/views/components/layouts/app.blade.php`, `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/LegacyRedirectController.php`, `app/Services/Layout/LayoutDataBuilder.php`
- Delete: `resources/js/Pages/Agreements/Index.vue` and old Inertia filter/table/modal components no longer used after this task (keep shared components needed by unmigrated pages until Task 15)
- Test: `tests/Feature/AgreementRoutesTest.php`, `tests/Feature/SharedPropsTest.php`, `tests/Feature/MedquestSystemTest.php`, `tests/Feature/DraftingReviewAccessTest.php`

**Interfaces:**
- Produces: authenticated page routes grouped behind `auth` middleware; guest users redirect to `login`. `GET /dashboard` → `App\Livewire\Dashboard\Index`, name `dashboard.index`; `GET /documents` → `App\Livewire\Documents\Index`, name `documents.index`. Remove `/agreements*`, `/create`, `/edit/{id}`, `/detail/{id}` legacy routes and all `agreements.*` route names. `/` legacy root redirects to `dashboard.index` via updated `LegacyRedirectController`.
- Produces: `InteractsWithDocumentListing` with public filter properties `dept` (default `ALL`), `company` (`ALL`), `status` (`ALL`), `doc_type` (`ALL`), `proses` (`ALL`), `date_field` (`''`), `date_from` (`''`), `date_to` (`''`), `q` (`''`), `sort` (`'default'`), `dir` (`'asc'`), `pending_docno` (`''`), `perPage` (15), `page` (1); methods `updated(string $property): void` (resets `page` to 1), `setProses(string $proses): void`, `sortBy(string $column): void`, `resetFilters(): void`, `render()` calls `AgreementQuery::dashboard($request, auth()->user(), $perPage)` using a request built from these properties. Query params use the same names.
- Produces: Dashboard shows greeting `Selamat Datang, ...`, status tabs, table/filter/sort/bulk-delete/modals and hides stat cards/Add buttons; Documents shows `Documents`, gated Add New Document/Add Department buttons, five stat cards (Total, Safe, Deadline, Urgent, Expired), tabs, filters, table, pagination, modals.
- Produces: `LayoutDataBuilder` `currPage`/active sidebar handling and auth redirects use `dashboard.index`; sidebar Dashboard points to `/dashboard`.

- [ ] **Step 1: Write failing tests**

Update route tests to assert `dashboard.index`, `documents.index`, absence of `/agreements`/legacy routes, and correct page content. Add tests for Dashboard vs Documents modes (stat cards/Add buttons hidden/shown), filters/sorting/pagination query round-trip, and filter reset when toggling tabs. Add a route-order test that `/documents/types` still resolves to the types resource.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/AgreementRoutesTest.php tests/Feature/SharedPropsTest.php tests/Feature/MedquestSystemTest.php tests/Feature/DraftingReviewAccessTest.php`
Expected: FAIL because routes/components are missing.

- [ ] **Step 3: Implement listing components and shared partials**

Extract listing trait, implement Dashboard\Index and Documents\Index, shared Blade partials adapted from `Agreements/Index.vue`, `AgreementTable.vue`, `FilterBar`, `StatusTabs`, stat cards, and modals using Basecoat markup. Preserve existing document links pointing to `/documents/{document}` and all filters/status counts from `AgreementQuery`. Update routes, sidebar active states, redirects, and login redirect to `dashboard.index`; update references from `agreements.*` to `documents.*`.

- [ ] **Step 4: Verify and commit**

Run: `php artisan test tests/Feature/AgreementRoutesTest.php tests/Feature/SharedPropsTest.php tests/Feature/MedquestSystemTest.php tests/Feature/DraftingReviewAccessTest.php`.
Expected: PASS.
```bash
git add app/Livewire/Concerns app/Livewire/Dashboard app/Livewire/Documents/Index.php resources/views/livewire/dashboard resources/views/livewire/documents routes/web.php resources/views/components/layouts app/Http/Controllers/AuthController.php app/Http/Controllers/LegacyRedirectController.php app/Services/Layout/LayoutDataBuilder.php resources/js/Pages/Agreements resources/js/Components tests
git commit -m "prune Agreements routes and add Dashboard and Documents listing pages"
```
Adjust staged paths to include only migrated shared Vue components.

---

### Task 8: Documents create, edit, detail, and mutation actions

**Files:**
- Create: `app/Livewire/Documents/{Create,Edit,Detail}.php`
- Create: `resources/views/livewire/documents/{create,edit,detail}.blade.php` plus partials for agreement form, drafting fields, file upload, history timeline, detail actions
- Modify: `routes/web.php`, `app/Http/Controllers/AgreementController.php` (remove Inertia/legacy actions or reduce to non-Inertia needs), `app/Support/Toast.php` use in affected actions
- Delete: `resources/js/Pages/Agreements/{Create,Edit,Detail}.vue`, `resources/js/Components/AgreementForm.vue`, `AgreementDraftingFields.vue`, `AgreementFileField.vue`, `HistoryTimeline.vue`, agreement modals as migrated
- Test: `tests/Feature/AgreementRoutesTest.php`, `tests/Feature/AgreementMutationActionsTest.php`, `tests/Feature/DraftingReviewAccessTest.php`, `tests/Feature/ReviewRegressionTest.php`, `tests/Feature/UuidRouteKeyTest.php`, `tests/Feature/MedquestSystemTest.php`

**Interfaces:**
- Produces: routes `GET /documents/create` (`documents.create`), `GET /documents/{document}/edit` (`documents.edit`), `GET /documents/{document}` (`documents.show`), with route model binding/visibility using existing `AgreementController` lookup/policies and UUIDs.
- Produces: Livewire components with public form properties matching current `AgreementForm` fields; methods `save(): void`, `delete(): void`, `bulkDelete(): void`, `updateStatus(...)`, `storeNote(...)`, `updateDraftingDates(...)`, `fillDocumentNumber(...)`, `storeFile()`/upload handling, `addDepartment(...)`. All methods authorize visibility/actions, call existing Actions/Services (`CreateAgreement`, `UpdateAgreement`, `AgreementFileStore`, `DeleteAgreement`, `BulkDeleteAgreements`, `RecordAgreementNote`, `UpdateProcessStatus`, `UpdateDraftingDates`, `FillDocumentNumber`, `AddDepartment`), validate with existing FormRequest rule sets, flash `Toast`, and redirect/refresh appropriately. Preserve public document links and all file download behavior.
- Produces: Dashboard/Documents listing modal actions reuse the same trait/action behavior or redirect to detail as currently designed; no remaining `agreements.*` route names.

- [ ] **Step 1: Write failing tests**

Convert route/action tests to Livewire tests: document create/edit/update/delete/bulk delete/status/note/drafting dates/document number/file upload/add department; assert DB changes, redirects, and toast messages. Add parity tests for:
- custom DocumentType document creation uses standard workflow and shows its `type_label` badge;
- company/principal/drafting required fields and status transitions remain enforced;
- non-privileged user cannot view or mutate a `DRAFTING_REVIEW` document (403/redirect with no data leak);
- UUID routes still bind and invalid UUIDs redirect/404 as current behavior.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/AgreementRoutesTest.php tests/Feature/AgreementMutationActionsTest.php tests/Feature/DraftingReviewAccessTest.php tests/Feature/ReviewRegressionTest.php tests/Feature/UuidRouteKeyTest.php tests/Feature/MedquestSystemTest.php`
Expected: FAIL for missing components/routes.

- [ ] **Step 3: Implement pages and wire actions**

Port the Vue forms/table modals/detail layout into Blade/Livewire preserving visual structure and Basecoat components; reuse existing Actions/Services/Policies/validation. Handle Livewire file uploads and temporary storage; redirect to detail/index after mutations with toast. Remove obsolete Inertia controller branches and Vue files.

- [ ] **Step 4: Verify and commit**

Run the focused tests above plus `php artisan test tests/Feature/CreateAgreementTest.php tests/Feature/AgreementQueryTest.php`.
Expected: PASS.
```bash
git add app/Livewire/Documents resources/views/livewire/documents routes/web.php app/Http/Controllers/AgreementController.php app/Actions app/Services resources/js/Pages/Agreements resources/js/Components tests
git commit -m "migrate document workflow pages to Livewire"
```
Adjust staged paths to exclude shared components still used by unmigrated pages.

---

### Task 9: Companies and Departments Livewire CRUD

**Files:**
- Create: `app/Livewire/Companies/{Index,Create,Edit,Show}.php`, `app/Livewire/Departments/{Index,Create,Edit}.php`
- Create: `resources/views/livewire/companies/{index,create,edit,show}.blade.php`, `resources/views/livewire/departments/{index,create,edit}.blade.php`
- Modify: `routes/web.php`, controllers or extract domain logic as needed
- Delete: `resources/js/Pages/Companies/*`, `resources/js/Pages/Departments/*`
- Test: `tests/Feature/CompanyResourceTest.php`, `tests/Feature/DepartmentResourceTest.php`, `tests/Feature/MedquestSystemTest.php`

**Interfaces:**
- Produces: full-page Livewire routes `companies.index/create/show/edit` and `departments.index/create/edit`; create/edit `save` and delete actions live inside the components rather than page-route POST/PATCH/DELETE endpoints. Preserve existing one-to-many Company→Departments and all validation/guards; Livewire actions return redirects and toasts. Department create/edit shows company selector, code/title fields; list/detail preserves search/sort/counts and layout.
- Consumes: `Toast`, layouts, `DocumentType`/Agreement relations where counts are displayed.

- [ ] **Step 1: Write failing tests**

Update resource tests from `assertInertia` to Livewire/view assertions; cover CRUD, validation, unique code checks, company delete guard when departments exist, department delete guard when agreements exist, authorization, and toast payloads.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/CompanyResourceTest.php tests/Feature/DepartmentResourceTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement CRUD components and views**

Convert existing pages preserving tables/forms/cards; move controller validation/logic into Livewire actions or existing Actions, use existing FormRequests rules, add Toast success/error, remove Inertia render branches.

- [ ] **Step 4: Verify and commit**

Run focused tests and `npm run build`.
```bash
git add app/Livewire/Companies app/Livewire/Departments resources/views/livewire/companies resources/views/livewire/departments routes/web.php app/Http/Controllers resources/js/Pages/Companies resources/js/Pages/Departments tests
git commit -m "migrate Companies and Departments to Livewire"
```

---

### Task 10: Import and Export Livewire pages

**Files:**
- Create: `app/Livewire/Import/Index.php`, `app/Livewire/Export/Index.php`
- Create: `resources/views/livewire/import/index.blade.php`, `resources/views/livewire/export/index.blade.php`
- Create: `resources/views/import/index.blade.php`, `resources/views/export/index.blade.php` (thin download-controller shells embedding Livewire)
- Modify: `app/Http/Controllers/ImportController.php`, `ExportController.php`, `routes/web.php`
- Delete: `resources/js/Pages/Import/Index.vue`, `resources/js/Pages/Export/Index.vue`
- Test: `tests/Feature/ImportFlowTest.php`, `tests/Feature/ExportFlowTest.php`

**Interfaces:**
- Produces: ImportController `index($request)` keeps `?download_template=CODE` validation/permission and `TemplateBuilder` xlsx response, otherwise returns `view('import.index')`; `App\Livewire\Import\Index` handles file upload, preview, confirm, clear-preview via Livewire actions using `WorkbookReader`, `RowMapper`, `ImportPreview`, `ImportExecutor`, and session `medquest_import_preview`; toasts for success/error; preserves department selection/default and preview data.
- Produces: ExportController `index($request)` keeps `?download=xlsx` branch using `AgreementReport`/`DeadlineReport`/`XlsxWriter`, otherwise returns `view('export.index')`; `App\Livewire\Export\Index` manages `datasetMode`, `dataset`, filters, departments, company options and triggers download via route query.

- [ ] **Step 1: Write failing tests**

Update both flow tests to assert views/Livewire behavior and keep binary download assertions exact (content type/filename/bytes). Add tests for template download permission and invalid type, preview/confirm/clear preview flow, dataset filtering and xlsx download query.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/ImportFlowTest.php tests/Feature/ExportFlowTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement components, views, and thin controllers**

Build Livewire UIs preserving tables/cards/upload styling, wire actions to existing services, return views from download-capable controllers, preserve query URLs and permissions, remove Inertia renders and Vue pages.

- [ ] **Step 4: Verify and commit**

Run focused tests plus `npm run build`.
```bash
git add app/Livewire/Import app/Livewire/Export resources/views/livewire/import resources/views/livewire/export resources/views/import resources/views/export app/Http/Controllers/ImportController.php app/Http/Controllers/ExportController.php routes/web.php resources/js/Pages/Import resources/js/Pages/Export tests
git commit -m "migrate import and export pages to Livewire"
```

---

### Task 11: Notifications and SMTP Livewire pages

**Files:**
- Create: `app/Livewire/Notifications/Index.php`, `app/Livewire/SmtpSettings/Index.php`
- Create: `resources/views/livewire/notifications/index.blade.php`, `resources/views/livewire/smtp-settings/index.blade.php`
- Modify: `routes/web.php`, `NotificationsController.php`, `SmtpSettingsController.php`, layout nav links
- Delete: `resources/js/Pages/Notifications/*`, `resources/js/Pages/Smtp/*`
- Test: `tests/Feature/NotificationsPageTest.php`, `tests/Feature/SmtpSettingsTest.php`, `tests/Feature/MedquestSystemTest.php`

**Interfaces:**
- Produces: full-page Livewire `Notifications\Index` (`notifications.index`) with recipients add/toggle/delete, run scan, clear logs calling existing notification Actions/Services; preserves permission gates (`view-notifications`, `manage-notification-recipients`, `run-notification-scan`, `clear-all-notification-logs`) and cron controller untouched.
- Produces: full-page Livewire `SmtpSettings\Index` (`smtp.settings`) with save/test actions using existing SMTP settings service/model and `TestSmtpEmailRequest` rules; permission `manage-smtp-settings`; toast success/error including test email destination/channel.

- [ ] **Step 1: Write failing tests**

Convert Inertia assertions to Livewire/view assertions. Cover recipients add/toggle/delete, scan run, clear logs, permission denials, SMTP save/test validation and success/error toasts.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/NotificationsPageTest.php tests/Feature/SmtpSettingsTest.php tests/Feature/MedquestSystemTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement components and views**

Port current pages to Basecoat/Livewire, preserve layout/sections/forms/tables, use existing services and permissions, verify toast messages and hidden HTML are plain/structured.

- [ ] **Step 4: Verify and commit**

Run focused tests.
```bash
git add app/Livewire/Notifications app/Livewire/SmtpSettings resources/views/livewire/notifications resources/views/livewire/smtp-settings routes/web.php app/Http/Controllers/NotificationsController.php app/Http/Controllers/SmtpSettingsController.php resources/js/Pages/Notifications resources/js/Pages/Smtp tests
git commit -m "migrate notifications and SMTP settings to Livewire"
```

---

### Task 12: User Approvals Livewire page

**Files:**
- Create: `app/Livewire/UserApprovals/Index.php`, `resources/views/livewire/user-approvals/index.blade.php`
- Modify: `routes/web.php`, `UserApprovalsController.php` (thin or remove Inertia methods), layout nav
- Delete: `resources/js/Pages/UserApprovals/*`
- Test: `tests/Feature/UserApprovalTest.php`, `tests/Feature/MedquestSystemTest.php`, `tests/Feature/SharedPropsTest.php`

**Interfaces:**
- Produces: full-page `UserApprovals\Index` route `user.approvals`; actions createAccount, approve, reject, delete, setRole, updateDepartments calling existing Actions/validation and preserving strict superadmin authorization and pending/rejected lists, department checkboxes, role updates; toasts for outcomes. Preserve register pending flow and approval email dispatch.

- [ ] **Step 1: Write failing tests**

Convert Inertia assertions, verify strict superadmin access, account create/approve/reject/delete/role/departments mutations, validation errors, and toasts. Keep test that login success notification absent if touched.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/UserApprovalTest.php tests/Feature/MedquestSystemTest.php tests/Feature/SharedPropsTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement component and view**

Port current screen to Basecoat/Livewire preserving layout, forms and permission behavior; reuse existing actions and validation rules; update redirects to `dashboard.index` where applicable.

- [ ] **Step 4: Verify and commit**

Run focused tests.
```bash
git add app/Livewire/UserApprovals resources/views/livewire/user-approvals routes/web.php app/Http/Controllers/UserApprovalsController.php resources/js/Pages/UserApprovals tests
git commit -m "migrate user approvals to Livewire"
```

---

### Task 13: Settings Users Livewire CRUD

**Files:**
- Create: `app/Livewire/Settings/Users/{Index,Create,Show,Edit}.php`
- Create: `resources/views/livewire/settings/users/{index,create,show,edit}.blade.php`
- Modify: `routes/web.php`, `UserController.php` (remove Inertia renders)
- Delete: `resources/js/Pages/Settings/Users/*`
- Test: `tests/Feature/UserResourceTest.php`, `tests/Feature/SettingsResourcesTest.php`, `tests/Feature/MedquestSystemTest.php`

**Interfaces:**
- Produces: full-page Livewire routes `settings.users.index/create/show/edit` with `save`/`delete` actions inside the components preserving `manage-users` authorization, user CRUD, roles/departments, status, password rules, UUID binding, guards, toasts; reuses existing Actions/validation rules.

- [ ] **Step 1: Write failing tests**

Convert Inertia assertions and cover CRUD, validation, permission denials, and guard rules.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/UserResourceTest.php tests/Feature/SettingsResourcesTest.php tests/Feature/MedquestSystemTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement components and views**

Port screens to Basecoat/Livewire preserving tables/forms/dialogs and layouts; keep authorization and domain rules; add toast feedback.

- [ ] **Step 4: Verify and commit**

Run focused tests.
```bash
git add app/Livewire/Settings/Users resources/views/livewire/settings/users routes/web.php app/Http/Controllers/UserController.php resources/js/Pages/Settings/Users tests
git commit -m "migrate settings users to Livewire"
```

---

### Task 14: Settings Roles and Permissions Livewire CRUD

**Files:**
- Create: `app/Livewire/Settings/Roles/{Index,Create,Show,Edit}.php`, `app/Livewire/Settings/Permissions/{Index,Create,Show,Edit}.php`
- Create: `resources/views/livewire/settings/roles/*.blade.php`, `resources/views/livewire/settings/permissions/*.blade.php`
- Modify: `routes/web.php`, `RoleController.php`, `PermissionController.php`
- Delete: `resources/js/Pages/Settings/Roles/*`, `resources/js/Pages/Settings/Permissions/*`
- Test: `tests/Feature/SettingsResourcesTest.php`, `tests/Feature/MedquestSystemTest.php`

**Interfaces:**
- Produces: full-page Livewire routes `settings.roles.index/create/show/edit` and `settings.permissions.index/create/show/edit` with `save`/`delete` actions inside the components, preserving authorization, role permission syncing, validation, deletion guards (system roles/permissions behavior), permission list badges/tables, and toasts.

- [ ] **Step 1: Write failing tests**

Convert Inertia assertions and cover CRUD, role permission sync, validation, permission denials, guard conditions, and toasts.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/SettingsResourcesTest.php tests/Feature/MedquestSystemTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement components and views**

Port current settings screens to Basecoat/Livewire preserving visual layout and behavior; reuse existing domain logic and add Toast usage.

- [ ] **Step 4: Verify and commit**

Run focused tests.
```bash
git add app/Livewire/Settings/Roles app/Livewire/Settings/Permissions resources/views/livewire/settings/roles resources/views/livewire/settings/permissions routes/web.php app/Http/Controllers/RoleController.php app/Http/Controllers/PermissionController.php resources/js/Pages/Settings/Roles resources/js/Pages/Settings/Permissions tests
git commit -m "migrate settings roles and permissions to Livewire"
```

---

### Task 15: Remove Inertia/Vue stack and finish visual cleanup

**Files:**
- Modify: `composer.json`, `package.json`, `vite.config.js`, `resources/css/app.css`, `resources/js/app.js`, `bootstrap/app.php`, `routes/web.php`
- Delete: `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/**` remaining Vue/Inertia files, `resources/views/app.blade.php`, `components.json`, `resources/js/Components/FlashMessage.vue`, starter leftovers
- Test: full suite + final smoke

**Interfaces:**
- Consumes: all pages migrated in Tasks 4–14.
- Produces: Vite entry contains only Basecoat JS/CSS and needed app JS; Laravel composer removes `inertiajs/inertia-laravel`; npm removes Vue/Inertia/shadcn/reka packages and keeps only required Basecoat/Tailwind/Vite deps; `bootstrap/app.php` no longer appends Inertia middleware (retain trustProxies and CSRF exceptions); final Basecoat CSS keeps `nova` and `typeset` imports, Geist, brand tokens, legacy semantic badge/row classes still used, and toast category styling.

- [ ] **Step 1: Write final verification checks**

Add/confirm route tests that no Inertia/Vue files or `inertiajs` middleware remain; ensure `php artisan route:list` has only expected routes and `php artisan view:cache` succeeds.

- [ ] **Step 2: Remove old stack**

Remove composer/npm packages (`inertiajs/inertia-laravel`, `@inertiajs/vue3`, `@inertiajs/vite`, `@vitejs/plugin-vue`, `vue`, `reka-ui`, `shadcn-vue`, `@lucide/vue`, `@vueuse/core`, `class-variance-authority`, `cn`, `tw-animate-css`), delete Vue/Inertia files and obsolete starter files, simplify `vite.config.js` (keep Laravel + Tailwind + bunny Geist; remove @ alias if unused), simplify `resources/js/app.js` to Basecoat entry, finalize `resources/css/app.css` (Tailwind, Basecoat nova, tokens, badge/row classes, toast overrides), remove Inertia middleware and root Blade view.

- [ ] **Step 3: Run full verification**

Run:
```bash
php artisan test
npm run build
php artisan route:list
php artisan view:cache
git grep -n "Inertia\|inertia\|@inertia\|sweetalert\|medquest_flash\|DocType" app resources routes tests || true
```
Expected: full test suite passes, build succeeds, route list shows Dashboard, Documents, Document Types, auth, companies/departments, import/export, notifications, SMTP, approvals, settings users/roles/permissions, cron, and no Agreements/Inertia/SweetAlert references.

Manual smoke checks at desktop and mobile widths in light/dark mode: login layout, theme toggle, sidebar dropdowns, Dashboard vs Documents modes, document CRUD modals/toasts/downloads, Document Types CRUD and delete guard, each toast category, and all settings pages.

- [ ] **Step 4: Commit**

Check `git status` and stage only migration files; do not use `git add -A` because unrelated untracked PDFs/session files may exist in the working tree.
```bash
git add composer.json composer.lock package.json package-lock.json vite.config.js resources/css/app.css resources/js resources/views app bootstrap/app.php routes/web.php tests
git commit -m "remove Inertia and Vue stack; finalize Basecoat migration"
```
Confirm unrelated pre-existing dirty/untracked files remain unstaged.

---

## Execution Handoff

Run `git diff --check` after every task and keep commits focused. The migration is intentionally task-ordered: Tasks 1–3 establish clean dependencies and notifications; Tasks 4–8 establish the shell, DocumentType, Dashboard/Documents workflow; Tasks 9–14 migrate remaining resources; Task 15 removes the temporary stack. Do not proceed to Task 15 until every page and test has stopped depending on Inertia/Vue.
