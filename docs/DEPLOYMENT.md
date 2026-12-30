# Deployment Guide

## Before deploying

1. Back up the production database and `.env`.
2. Pull the new release/build assets with `npm ci && npm run build`.
3. Clear stale caches if needed: `php artisan optimize:clear`.

## Database migration and required RBAC seeding

Run the idempotent migrations and the required roles/permissions seeder:

```bash
php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force
```

`ReferenceDataSeeder` is safe and idempotent for production companies and departments. Mail is configured only through the `MAIL_*` values in `.env`. Set `MAIL_VERIFY_PEER=false` only when the SMTP server uses a self-signed certificate (this disables TLS peer verification and allows network impersonation):

```bash
php artisan db:seed --class=ReferenceDataSeeder --force
```

**Never run `DemoSeeder` or `DatabaseSeeder` in production.** They create demo users (`FJR`, `DIAZ`, `LINTG`, `ITD`) with the known password `medquest123`, including a superadmin account, and sample documents. `DemoSeeder` is for local/test fixtures only.

## Verification

- Confirm Spatie roles exist and existing users were mapped: `php artisan tinker --execute="echo \Spatie\Permission\Models\Role::count();"`
- Verify the scheduler/cron endpoints (`/cron-notify`, `/cron_notify.php`) and mail settings.
