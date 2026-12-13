# Rently — Implementation Notes

This document records the architecture, security decisions and progress of the
property/rental management system. It is intended to be the reference for future
milestones, so it explains **why** things are built the way they are, not just what
exists today.

Last updated: 2026-12-13

---

## 1. What exists now (Milestone 1)

- Self-service signup as an **individual** or an **organisation**.
- Login with **email address or phone number**.
- Password reset by email (Breeze default).
- One account per user for now; the owner is the single user role.
- Full CRUD for **properties** (soft deletes).
- Full CRUD for **units** inside a property (soft deletes).
- Dashboard with property/unit/vacancy counts.
- Profile editing including phone number.
- Pest test coverage for auth, tenancy isolation, property/unit CRUD, validation,
  soft deletes and phone normalization.
- Poppins is the default sans font across guest and app layouts.
- Default currency is **KES**, stored on the account.

Deferred on purpose (see section 9): account approval workflow, staff/memberships,
renters/tenants, leases, invoices and payments.

---

## 2. Domain terminology

| Term      | Meaning |
|-----------|---------|
| **Account** | The billing/ownership boundary. A person or an organisation. Every property and unit belongs to exactly one account. |
| **User**  | A login. Belongs to one account. Currently always an owner. |
| **Property** | A building or location owned by an account. |
| **Unit**  | A leasable room/space inside a property. |

> **Naming warning:** avoid calling the owner-side entity "tenant". In this domain a
> tenant is a renter, which is a future concept. The isolation boundary is the
> **Account**, and the database column is `account_id`.

---

## 3. Multitenancy and security model

### Shared database, row-level isolation

All accounts share one database. Tenant-owned rows carry `account_id`.

Isolation is enforced at three layers:

1. **Global scope** — `App\Models\Concerns\BelongsToAccount` adds
   `App\Models\Scopes\AccountScope` to every query. The scope calls
   `Tenancy::requireId()` and filters `where account_id = ?`.
2. **Fail closed** — if no account context exists, `AccountScope` throws
   `TenantNotResolvedException` instead of returning every row. This turns a
   missing context into a loud error, never a data leak.
3. **Policies** — `PropertyPolicy` and `UnitPolicy` additionally compare the
   authenticated user's `account_id` with the model's `account_id`.

### Cross-account access returns 404

Route model bindings run after authentication in the middleware stack, so the
`Tenancy` context is already resolved when bindings execute. Because the global
scope is applied to binding queries, a record from another account simply does not
exist for that request and Laravel returns **404**, not 403. This avoids leaking
whether a record exists.

Nested bindings are scoped (`->scoped()`), so a unit must belong to the property in
the URL. Mismatches also return 404.

### `Tenancy` resolution rules

`App\Support\Tenancy` is a **scoped** singleton registered in `AppServiceProvider`.

- During an authenticated web request it resolves the account from the logged-in
  user (`$user->account`).
- Outside a request (console commands, seeders, queued jobs, tests), the account
  must be established explicitly with `Tenancy::runFor($account, fn () => ...)`.
  The previous context is restored even if the callback throws.
- `Tenancy::requireAccount()` / `requireId()` throw when there is no context.

Never use `withoutGlobalScopes()` in application code to work around a missing
context. It is acceptable only in factories/seeders/tests that intentionally work
across accounts.

### What user input can never control

`account_id` is never accepted from a request payload. The `BelongsToAccount`
`creating` hook fills it from `Tenancy`, and controllers create records through
account/property relationships. Requests validate only user-facing fields.

---

## 4. Database schema

### `accounts`

| Column | Notes |
|--------|-------|
| `id` | |
| `type` | `individual` / `organisation` (`App\Enums\AccountType`) |
| `name` | Individual full name or organisation name |
| `currency` | `char(3)`, default `KES` |
| `status` | `active` / `pending` / `suspended`, default `active` |
| `approved_at` | Nullable; reserved for the deferred approval workflow |
| timestamps | |

### `users`

| Column | Notes |
|--------|-------|
| `id` | |
| `account_id` | FK → `accounts.id`, cascade delete |
| `name` | |
| `email` | Lowercased, globally unique |
| `phone` | Normalized, globally unique, 7–15 digits, optional leading `+` |
| `role` | `owner` (`App\Enums\UserRole`); memberships deferred |
| `email_verified_at` | Breeze |
| `password` | Hashed cast |
| `remember_token` | |
| timestamps | |

`password_reset_tokens` and `sessions` remain Breeze defaults.

### `properties`

`id`, `account_id` (FK, cascade), `name`, `address_line_1`, optional
`address_line_2`, `city`, `region`, `postal_code`, `country`, `description`,
timestamps, `deleted_at`.

Index: `(account_id, created_at)`.

### `units`

`id`, `account_id` (FK, cascade), `property_id` (FK, cascade), `name`, `floor`,
`bedrooms` (unsigned tinyint), `bathrooms` (decimal 3,1), `size_sqm`
(decimal 8,2), `monthly_rent` (decimal 12,2), `status`
(`vacant`/`occupied`/`reserved`/`maintenance`), `description`, timestamps,
`deleted_at`.

Indexes: `(property_id, status)`, `(account_id, status)`.

### Why `account_id` is duplicated on units

It makes the isolation scope a single indexed predicate and avoids a join for every
tenant query. Controllers always set it from the parent property, and the
`creating` hook fills it from `Tenancy` if omitted.

### Why unit names are not database-unique

Units are soft-deleted. A DB unique index on `(property_id, name)` would prevent
reusing a name after deletion. Instead validation enforces uniqueness among
**non-deleted** units of the same property. Revisit if unit names must be
permanently unique.

---

## 5. Authentication and registration

- Registration requires `account_type`, `name`, `email`, `phone`, `password`.
- The form uses a single name field; its label switches between "Full name" and
  "Organisation name" with Alpine.
- Registration runs in a DB transaction: create the account, then its owner user.
- Email is trimmed and lowercased. Phone formatting is stripped by
  `App\Support\PhoneNumber`; 7–15 digits with an optional leading `+` are accepted.
- Email **and** phone are both required and globally unique.
- Password policy: minimum 10 characters, at least one letter and one number
  (`Password::defaults()` in `AppServiceProvider`). Existing Breeze tests were
  updated to use policy-compliant passwords.
- Login uses a single `login` field. If it contains `@` it is treated as an email;
  otherwise it is normalized as a phone number.
- Login, registration, forgot-password and reset-password have throttling.
- Phone numbers are stored exactly as normalized. Users must sign in with the same
  form they registered with (e.g. `+254712345678` and `0712345678` are different).
  Country-aware parsing was intentionally not added to avoid assuming a country.

### Approval is deferred

`accounts.status` defaults to `active` and `approved_at` is populated at signup so
the current flow works immediately. When approval is implemented, new accounts can
start as `pending`, with a policy/middleware gate on app access. The schema already
supports this; no data migration will be needed.

---

## 6. Properties and units

- Both are soft-deleted.
- Deleting a property soft-deletes its units in the same transaction.
- Property fields are free text; only `name` is required. The property modal
  captures name, address line 2, city, region and description.
  `address_line_1`, `postal_code` and `country` remain nullable in the database
  and in the form requests for existing rows, but are no longer editable.
- Unit fields: `name`, `monthly_rent`, `status` required; floor, bedrooms,
  bathrooms, size and description optional.
- Unit names are validated unique per property among non-deleted rows.
- Currency lives on the account (`KES` default) and is rendered with
  `Number::currency(..., 'en_KE')` via the `<x-money>` component.

Routes:

```
/dashboard
/properties                        properties.index/create/store
/properties/{property}             properties.show/update/destroy
/properties/{property}/edit
/units                             units.index
/properties/{property}/units/create
/properties/{property}/units/{unit}/edit
```

`properties.units` is a scoped nested resource with only `create`, `store`,
`edit`, `update`, `destroy`; units are listed on both the property page and the
account-wide `/units` page.

Create/edit `GET` routes remain as deep-link/no-JS fallbacks, but the primary UI
never navigates to them: forms open in modals on the dashboard, property index,
property detail and units index.

---

## 7. UI conventions

- Breeze Blade + Alpine + Tailwind **3.4** (installed version). Do not use Tailwind
  v4-only syntax such as `@theme` or `@import "tailwindcss"`.
- Poppins is configured as the default `font-sans` in `tailwind.config.js`, loaded
  from Google Fonts in both layouts, and set on `body` in `resources/css/app.css`.
- The authenticated shell is a fixed dark sidebar plus a white top bar:
  - Sidebar: `layouts/navigation.blade.php` with `x-sidebar-link`; brand, Dashboard,
    Properties, Units, Change password, and the current account at the bottom.
  - Top bar: theme toggle and a compact account menu (avatar + name + chevron).
    Email, role badge, "Profile & password" and logout live inside the dropdown
    so the bar stays uncluttered on narrow screens.
  - Mobile: the sidebar is off-canvas with an Alpine-controlled backdrop and a
    hamburger in the top bar. The sidebar uses `x-cloak` to avoid a first-paint
    flash before Alpine initialises.
- Dashboard cards use `x-stat-card` with optional `icon` slot, `tone`, `hint` and
  `progress`. The dashboard shows placeholders (`Ksh 0`) for collected rent,
  expenses and net income until the payments/expenses modules exist.
- Theme: Tailwind uses `darkMode: 'class'`. `x-theme-script` runs in the head of
  every layout, reads `localStorage.theme` (falling back to the OS preference) and
  toggles `.dark` on `<html>` before first paint. The app top bar has a
  sun/moon toggle that updates the class and stores `light`/`dark`.
- Create/edit forms and delete confirmations are modals, not page navigations:
  - `x-form-modal` wraps `x-modal` with a title/subtitle header and close button.
  - Modal transitions run for 200 ms in and 200 ms out (400 ms round trip).
  - `x-confirm-dialog` wraps a small destructive form (CSRF + `@method`).
  - Opening buttons call `x-on:click="$dispatch('open-modal', 'name')"`.
  - Each form is included with a unique `prefix` so input IDs stay unique when a
    page contains several modals.
- Validation failures reopen the submitted modal without touching the others:
  - The form partial writes a hidden `_modal` input with the modal name.
  - The modal initialises with `:show="old('_modal') === 'name'"`.
  - The partial only reads `old()` and `$errors` when `_modal` matches its own
    key, so stale input/errors never leak into another card's modal.
- Account-wide lists use a shared table style (`properties.index` and
  `units.index`): rounded container, `divide-y` rows, caption-less uppercase
  headers, and a right-aligned action cell. Row actions are compact 36 px icon
  buttons with `sr-only` labels and `title` tooltips instead of text links, so
  the table fits without horizontal scrolling on typical laptop widths.
- The properties table merges unit counts into one cell (`2 units` plus a green
  `1 vacant`), hides the location column below `md`, and truncates long names,
  street addresses and locations with `truncate`.
- Other reusable components: `x-page-header`, `x-empty-state` (optional `icon`
  slot), `x-status-badge`, `x-money`, `x-flash-message`, `x-select-input`,
  `x-textarea-input`.
- Required fields mark their label with `<x-input-label ... required />`, which
  appends a rose (`text-rose-500 dark:text-rose-400`) asterisk. Never bake `*`
  into the label text, so the marker always renders red.
- Flash messages use the `success` and `error` session keys.
- Pages use `x-app-layout` and provide their own page headers; the old Breeze
  `header` slot is no longer rendered by the layout.
- Native `confirm()` dialogs are not used; destructive actions go through
  `x-confirm-dialog`.

---

## 8. Testing

```bash
php artisan test --compact
vendor/bin/pint --format agent
npm run build
```

Coverage highlights:

- Registration (individual/organisation, normalization, uniqueness, validation).
- Login by email and phone, invalid credentials, logout.
- Property index isolation, create/update/delete, cross-account 404, soft deletes.
- Unit index isolation, create/update/delete, per-property name uniqueness, nested
  binding 404s.
- Dashboard stats (properties, units, occupancy rate, expected rent) and
  cross-account exclusion.
- Phone normalization unit tests.

Feature tests use `RefreshDatabase`. Because the global scope fails closed, tests
that need cross-account access must use `withoutGlobalScopes()` or create records
through explicit account relationships.

### Local demo data

`php artisan migrate:fresh --seed` creates:

- Account: **Rently Demo** (organisation)
- Login: `owner@rently.test`
- Password: `password123`
- Two properties and three units.

The demo seeder is for development only; do not run it in production.

---

## 9. Deliberately deferred

1. **Account approval** — schema is ready (`status`, `approved_at`); add middleware
   and admin UI later.
2. **Staff/memberships** — users currently belong to one account with a single
   `owner` role. Introduce an `account_user` membership table (and roles) when
   multiple users per account are needed.
3. **Renters, leases, invoices, payments** — next domain layer; do not call them
   accounts.
4. **Per-property/per-unit currency** — currency is account-level for now.
5. **Phone country parsing** — no assumption about country codes yet.
6. **Audit logs and activity history** — future.

---

## 10. How to add a new tenant-owned model

1. Migration: `foreignId('account_id')->constrained()->cascadeOnDelete()` plus an
   index that starts with `account_id`.
2. Model: `use BelongsToAccount` (`App\Models\Concerns\BelongsToAccount`), add
   `account_id` to `#[Fillable]`, and use `SoftDeletes` if records are removable.
3. Do **not** add a manual `account_id` filter in queries; the global scope handles
   it.
4. Add a policy comparing `$user->account_id` to `$model->account_id`.
5. Create through the account relationship (`$account->things()->create(...)`) so
   the account is always set.
6. For nested resources, use `->scoped()` so bindings verify the parent.
7. Add feature tests for: own access, cross-account 404, validation, soft delete.
8. Factories should set `account_id` explicitly; use
   `Tenancy::runFor()` in seeders/jobs.

---

## 11. Key files

| Concern | File |
|---------|------|
| Tenant resolution | `app/Support/Tenancy.php` |
| Global scope | `app/Models/Scopes/AccountScope.php`, `app/Models/Concerns/BelongsToAccount.php` |
| Phone rules | `app/Support/PhoneNumber.php` |
| Enums | `app/Enums/{AccountType,AccountStatus,UserRole,UnitStatus}.php` |
| Auth | `app/Http/Requests/Auth/{RegisterRequest,LoginRequest}.php`, `app/Http/Controllers/Auth/*` |
| Properties/units | `app/Http/Controllers/{PropertyController,UnitController}.php`, `app/Policies/*` |
| Routes | `routes/web.php`, `routes/auth.php` |
| UI | `resources/views/{dashboard,properties,units,auth}/*`, `resources/views/components/*` |
| Tests | `tests/Feature/*`, `tests/Unit/Support/PhoneNumberTest.php` |
