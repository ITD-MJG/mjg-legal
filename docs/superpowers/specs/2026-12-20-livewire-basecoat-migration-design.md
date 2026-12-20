# Livewire + Basecoat Migration and Document Resource Refactor — Design

**Date:** 2026-12-20
**Status:** Approved for planning

## Intent

Move mjg-legal from Inertia + Vue + shadcn-vue to Livewire 4 + Basecoat UI using the `ideagrovestudio/basecoat-starter` installer, while keeping the current visual design and user-facing workflows. Replace `realrashid/sweet-alert` with native Basecoat toasts. During the migration, prune the legacy Agreements resource in favour of a dedicated Dashboard and the Documents resource, and make Document Types a database-backed resource managed under Documents.

## Goals

- All application pages are Livewire full-page components (or Blade shells embedding a Livewire component where a query download branch must stay in a controller) rendered with Blade and Basecoat UI.
- Existing design language is retained: current OKLCH theme tokens, brand blue `#101098`, Geist font, collapsible sidebar shell, two-column login page, table/modal/form layouts.
- One native Basecoat toast system, visually customized per category, replaces SweetAlert and the old `medquest_flash` alert.
- `/dashboard` is a real Livewire Dashboard page. `/documents` is the single Documents resource. All `/agreements*`, legacy `/create`, `/edit/{id?}` and `/detail/{id?}` routes are removed. The internal `Agreement` model/table/services keep their names.
- `DocumentType` becomes the only runtime source of document types. The `DocType` enum and all metadata/badge styling methods are deleted.
- Document Types are managed under Documents at `/documents/types` with a `manage-document-types` permission.
- Inertia, Vue, shadcn-vue and their dependencies are removed in the final task.

## Non-goals

- Renaming the `Agreement` model, `agreements` table or agreement domain services.
- Redesigning the application visually.
- Changing agreement business rules, approval rules, email flows or notification schedules beyond moving UI entry points to Livewire and replacing the DocType enum with `DocumentType`.
- Adding new features beyond the Document Types resource and Dashboard entry.
- Fixing pre-existing npm/composer audit advisories.

## Anti-goals

- Keeping Vue/Inertia pages alongside the new Livewire implementation after migration.
- Keeping a parallel `DocType` enum or hard-coded badge colour metadata.
- Introducing another toast/alert package.
- Copying the starter kit's auth, email verification, settings, dashboard or routes into the application.
- Committing unrelated working-tree files (trusted proxy edit, generated session files, uploaded PDFs).

## Constraints

- PHP `^8.3`, Laravel `13.17`, Livewire `^4.0`, `basecoat-css ^1.4`, Tailwind CSS `4.x` (installed `4.3.5`), Vite 8, Geist loaded through the existing `laravel-vite-plugin` bunny fonts config.
- `bootstrap/app.php` keeps the existing trusted proxy configuration and cron CSRF exceptions; remove only the Inertia middleware at final cleanup.
- Existing permissions remain; add `manage-document-types` to the seeder for superadmin and admin, not user. Expose `canManageDocumentTypes` in the shared permissions payload.
- `DocumentType` fields are only `id`, `uuid`, `code` (unique, uppercase, immutable after creation), `title`, `is_active`, timestamps. No `short_title`, `form_no`, badge colours or model metadata/query helper methods.
- Document type badges use the native Basecoat badge component/variants, not stored colours.
- No success notification on login.
- Toast categories: `success`, `info`, `warning`, `error`. Messages are plain text; Blade/Basecoat escapes values. Existing HTML messages are converted to plain description or title + description.
- System document type codes (`COOPERATION`, `COMPANY`, `PRINCIPAL`, `DRAFTING_REVIEW`) retain their special workflows. They cannot be deleted or deactivated; their title may be edited. Custom types use the standard non-drafting workflow and can be edited/deactivated/deleted when unused.
- If a document type is referenced by any agreement, it cannot be deleted or deactivated.

## Approaches Considered

1. **Hybrid Blade + controllers everywhere, Livewire only for forms.** Lower conversion effort but leaves two paradigms and controller duplication.
2. **Full Livewire page conversion with existing domain layers.** Chosen. Each existing page maps to a Livewire component (or a Blade shell for download query endpoints), while Actions, Services, Policies and business rules remain the source of truth. Predictable and aligns with the starter kit.
3. **Keep Inertia server-side and only swap Vue components for Basecoat Blade/JS.** Rejected: does not remove Vue or adopt Livewire.

For toast delivery: a third-party package was rejected; native Basecoat toast markup/API is the target.

For Document Types: a DB-backed resource with a minimal `DocumentType` model was chosen over keeping the enum plus overlay edits. System-code constants remain only where workflow code must branch on the four special types; generic list/title/badge lookups query the database.

## Architecture

### UI shell and assets

- `resources/views/components/layouts/base.blade.php` is the HTML skeleton: CSRF meta, title, existing `themeMode` localStorage init script, `@vite(['resources/css/app.css', 'resources/js/app.js'])`, `$slot`.
- `components/layouts/app.blade.php` ports the current sidebar/header shell, with Basecoat sidebar, dropdowns, native `<dialog>` modals, theme switcher, user menu, change-password modal and `<x-toaster />`.
- `components/layouts/auth.blade.php` ports the two-column login page (brand panel + form). `components/layouts/guest.blade.php` ports the non-login guest header/centered layout for Register Pending.
- `AppServiceProvider` composes layout data for authenticated layouts using `LayoutDataBuilder::forRequest(request(), $user, '')`, `PermissionPayload::for($user)` and the shared user payload. `PermissionPayload` is extracted from `HandleInertiaRequests` during migration and keeps existing keys plus `canManageDocumentTypes`.
- `app.css` imports Tailwind, `basecoat-css/nova`, `basecoat-css/typeset`, and (during migration only) shadcn/tw-animate imports; existing `@theme inline`, `:root`/`.dark` brand tokens, custom status classes and font settings stay after Basecoat so the current palette wins. Final task removes the temporary shadcn imports.
- `app.js` imports `basecoat-css/all`; during migration it keeps the Inertia bootstrap. Final task reduces it to the Basecoat import/entry needed.
- `routes/web.php` groups authenticated pages behind `auth` middleware. Livewire full-page components are routed directly by class for index/create/show/edit pages. Mutation actions happen inside Livewire components, not via legacy POST/PATCH/DELETE page routes. Controllers remain only for: auth register/register-pending/logout/change-password, cron, legacy root redirect, Import `download_template` query branch and Export `download=xlsx` query branch (each returns a Blade shell embedding the Livewire component otherwise).

### Toast system

- `App\Support\Toast` with `SESSION_KEY = 'toasts'` and static methods: `success(string $description, ?string $title = null): void`, `error(...)`, `warning(...)`, `info(...)`, plus `flash(string $category, string $description, ?string $title = null): void`. It appends `['category' => ..., 'title' => ..., 'description' => ...]` to the flashed `toasts` session array.
- `<x-toaster>` renders `<ol id="toaster" class="toaster" role="list" aria-label="Notifications">` and one `<x-toast>` per entry from `session('toasts', [])`. `<x-toast>` renders Basecoat native markup (`li.toast[data-category] > div.toast-content` with `role="alert"` for error, `role="status"` otherwise, inline SVG icon, `section > h2 + p`, `footer` close button).
- `app.css` adds per-category customisation via CSS custom properties and `.toast[data-category="..."]` rules for accent border and icon/text colour; Basecoat's default error icon styling is overridden by the app rules.
- All 11 controllers' private `flash()` helpers and all 11 FormRequest `failedValidation()` hooks call `Toast`. Controllers pass plain strings (no embedded HTML, no `e()`); messages with previously rich HTML become a title + plain description where a title existed (pending/rejected login states have titles) and plain description otherwise.
- During the transitional Inertia tasks, `HandleInertiaRequests` shares `toasts` from session and `FlashMessage.vue` renders Basecoat toast markup from those props; that component and prop are removed at final cleanup.
- Successful Livewire mutations flash `Toast` then redirect (full page or Livewire redirect) so the layout's `<x-toaster>` renders on the next page request. Login success flashes nothing.

### Document types and Agreement compatibility

- New migration creates `document_types` (`id`, `uuid` unique, `code` unique uppercase, `title`, `is_active` boolean default true, timestamps) and seeds the four rows with current titles:
  - `COOPERATION` — `LOG OF COOPERATION AGREEMENT`
  - `COMPANY` — `ORIGINAL COMPANY DOCUMENT`
  - `PRINCIPAL` — `LOG OF PRINCIPAL DOCUMENT`
  - `DRAFTING_REVIEW` — `LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS`
- `App\Models\DocumentType` uses `HasUuid` and `getRouteKeyName(): string => 'uuid'`; fillable `code`, `title`, `is_active`; boolean cast; uppercase mutator; `scopeActive()`; `agreements()` has-many with `doc_type` → `code`.
- Constants on `DocumentType` are limited to `COOPERATION`, `COMPANY`, `PRINCIPAL`, `DRAFTING_REVIEW`. No `meta()`, `title()`, `shortTitle()`, `formNo()`, colour methods or `activeCodes()`/`findByCode()`/`titleFor()` helpers.
- `app/Enums/DocType.php` is deleted. All workflow branches use the four constants. Validation uses `Rule::exists('document_types', 'code')->where('is_active', true)` combined with `User::allowedDocTypes()`. `User::allowedDocTypes()` returns active codes ordered by id, excluding `DRAFTING_REVIEW` for non-privileged users (preserving current access rule). `AgreementPresenter` exposes `type_title` from a DB lookup; views render `<x-document-type-badge :label="..." />` using `<span class="badge" data-variant="secondary">`.
- `DraftingCatalog` numbering baselines stay unchanged (`COOPERATION` 730, `COMPANY` 184, `PRINCIPAL` 0, `DRAFTING_REVIEW` 0). `LayoutDataBuilder` pending-drafting count queries `doc_type = DocumentType::DRAFTING_REVIEW`. `AgreementReport` and `MessageBuilder` read titles from `document_types`.

### Routes and pages

- Public: `/` legacy redirect, `/login` (Livewire `Auth\Login`, name `login`), `/register` (GET/POST AuthController), `/register-pending`, `/logout`, `/change-password`, cron routes.
- Authenticated: `/dashboard` → `Dashboard\Index` (`dashboard.index`, greeting + status tabs + table, no stat cards/Add buttons); `/documents` → `Documents\Index` (`documents.index`, Documents heading + Add buttons + 5 stat cards); `/documents/create`; `/documents/{document}/edit`; `/documents/{document}` (UUID key); `/documents/types*` (`documents.types.index/create/edit`) registered before dynamic document routes.
- Companies (`companies.index/create/show/edit`), Departments (`departments.index/create/edit`), User Approvals (`user.approvals`), Settings Users/Roles/Permissions (`settings.{users,roles,permissions}.index/create/show/edit`), Notifications (`notifications.index`), SMTP Settings (`smtp.settings`).
- Import: `GET/POST /import` controller keeps `download_template` xlsx response branch and returns Blade shell embedding `Import\Index`. Export: `GET/POST /export` controller keeps `?download=xlsx` response branch and returns Blade shell embedding `Export\Index`; filters sync to query string and download redirects to the controller download URL.
- Shared document index pieces (overview/status tabs, table, filter toolbar, pagination, modals) live in Blade partials/traits used by both Dashboard and Documents; modal actions (status, note, drafting dates, document number, add department, upload, bulk delete) reuse existing Actions and validation rules.

### Authorization

- Guest requests to authenticated routes redirect to `login`.
- Permission checks previously done in controllers stay in the owning Livewire component/action: `manage-user-approvals` (strict superadmin approvals + settings users access), `manage-document-types`, `manage-departments`, `manage-smtp-settings`, `import-agreements`, `view-notifications`, `manage-notification-recipients`, `run-notification-scan`, `clear-all-notification-logs`, `fill-document-number`, `use-drafting-review-doc-type`, `manage-agreements`, `export-agreements`. Unauthorized actions return/flash error and redirect to the existing fallback; direct Livewire calls must be denied, not only hidden in Blade.
- Preserve agreement visibility rules (`AgreementQuery::visibleTo`, `AgreementPolicy`, drafting review restrictions) when components resolve documents.

## Verification

- Each task runs its focused PHPUnit tests plus the full `php artisan test` suite where practical, and `npm run build` after asset changes.
- Final task: full suite, production build, `php artisan route:list`, `php artisan view:cache`, and manual smoke at desktop/mobile in light/dark: login, no login success toast, dashboard vs documents, document CRUD/actions, document types CRUD/guards, companies/departments, import/export downloads, notifications/SMTP, approvals, settings, toasts for all categories, sidebar dropdowns and native dialogs.
