# Rently — Implementation Notes

This document records the architecture, security decisions and progress of the
property/rental management system. It is intended to be the reference for future
milestones, so it explains **why** things are built the way they are, not just what
exists today.

For a beginner-friendly walkthrough of how each feature works and how to add a new
one, see [`FEATURE_GUIDE.md`](FEATURE_GUIDE.md).

Last updated: 2026-12-18

---

## 1. What exists now (Milestones 1–3)

- Self-service signup as an **individual** or an **organisation**; the signing-up
  person becomes the account **owner**. The account starts `pending` with
  `approved_at = null`, and the owner is redirected to login without a session
  until a super admin approves it.
- One login page for every role, accepting an **email address or phone number**.
- Three identities (`App\Enums\UserRole`):
  - **Owner** — manages an account's portfolio.
  - **Tenant** — a renter; the identity is recorded but has no portal yet.
  - **Super admin** — platform staff with no account of their own.
- Owners: full CRUD for **properties**, **unit types** (reusable layouts that
  carry a rent and an optional deposit) and **units** (soft deletes), plus
  **tenant records** and unit assignment.
- Tenant lifecycle: add a renter, move them between units, end a tenancy and
  delete their record. A unit has at most one active tenancy, and active
  tenancies drive the unit's occupied/vacant status.
- **Leases and billing:** assigning a tenant to a vacant unit starts a lease and
  issues a security-deposit invoice (when a deposit is set) plus a full first-month
  rent invoice. Owners record full or partial payments, void payments, void unpaid
  invoices, issue the next month's rent manually, and settle the deposit at
  move-out (damages deducted, refund recorded once). Invoice, receipt and
  per-resource list PDF reports are generated on demand.
- **Payment ledger:** every receipt is tracked with a method and a collection
  channel (`manual`, `mpesa`, `bank`) plus a status (`pending`, `settled`,
  `failed`). Manual payments are recorded settled; the ledger already supports
  pending provider collections that settle or fail, ready for live bank/M-Pesa
  integration.
- **Deposits follow the tenancy:** moving a tenant to another unit keeps the same
  lease, its deposit and its invoices; the deposit is only locked once a payment is
  recorded.
- Super-admin area at `/admin`: platform totals, a pending-approvals queue,
  account list/detail, approve/suspend/reactivate actions, a searchable users
  list and audited **impersonation**.
- Account status is enforced at login and on every request; owners of
  pending/suspended accounts are signed out and see a status-specific sign-in
  message.
- **Owner audit log:** `/audit-logs` (`audit-logs.index`) shows the signed-in
  account's meaningful changes newest first, paginated 20 per page and read-only.
  It uses `spatie/laravel-activitylog` v5 through an explicit `AuditLogger`
  wrapper; tenants, other accounts and noisy read/search/PDF/login/validation/
  internal-recalculation events stay out.
- Role-aware sidebar: owners see Dashboard, Properties, Units, Unit types,
  Tenants, Leases & invoices and an Account **Audit log** link; super admins see
  Overview, Approvals, Accounts and Users.
- Dashboard with property/unit/vacancy/tenant counts, rent collected this month,
  outstanding invoice balance and deposits held. Onboarding is a compact
  **View setup guide** trigger; the detailed progress checklist and examples are
  in an on-demand modal so they do not dominate the dashboard.
- Profile editing including phone number.
- Pest coverage for auth, roles, tenancy isolation, property/unit/tenant CRUD,
  leases, invoices, payments, account status, admin actions and impersonation.
- Poppins is the default sans font across guest and app layouts.
- Default currency is **KES**, stored on the account.

Deferred on purpose (see section 9): tenant portal/invites, staff/memberships,
proration, taxes and recurring invoicing.


---

## 2. Domain terminology

| Term      | Meaning |
|-----------|---------|
| **Account** | The billing/ownership boundary. A person or an organisation. Every property, unit and tenant record belongs to exactly one account. |
| **User**  | A login. Belongs to one account, except super admins who belong to none. |
| **Owner** | A user who manages an account and its portfolio. |
| **Tenant** | A renter recorded by an owner, with or without a current unit. Has no login in this milestone. |
| **Super admin** | Platform staff. Sees every account and can impersonate owners. Has no account of its own. |
| **Property** | A building or location owned by an account. |
| **Unit**  | A leasable room/space inside a property. |
| **Lease** | The agreement that puts a tenant in a unit. One active lease per unit and per tenant; it stores the rent, the deposit terms, and the move-out settlement. |
| **Invoice** | A deposit or rent charge raised against a lease. Numbered `INV-0001/26` per account and year. |
| **Payment** | Money received against an invoice. Numbered `RCT-0001/26` per account and year; never deleted, only voided. |
| **Security deposit** | A refundable amount collected up front. Refund = deposit actually paid − damages, never below zero. |
| **Impersonation** | An audited, read-only session in which a super admin browses the app as another user. |

> **Naming warning:** avoid calling the owner-side entity "tenant". In this domain a
> tenant is a renter. The isolation boundary is the **Account**, and the database
> column is `account_id`. The `tenants` table stores renters, never accounts.

## 2a. Identity and home areas

| Role | `users.account_id` | Home | Sees |
|------|-------------------|------|------|
| `owner` | required | `/dashboard` | Properties, Units, Tenants, Leases & invoices |
| `tenant` | required (future logins) | `/profile` | Profile until the portal ships |
| `super_admin` | `null` | `/admin` | Every account, user and impersonation |

One login page serves all three; `User::homeRouteName()` decides where the user
lands. There is one user per account for now (memberships deferred).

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
3. **Policies** — `PropertyPolicy`, `UnitPolicy` and `TenantPolicy` additionally
   compare the authenticated user's `account_id` with the model's `account_id`,
   and require the owner role for management.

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
  must be established explicitly with `app(Tenancy::class)->runFor($account, fn () => ...)`.
  The previous context is restored even if the callback throws.
- `Tenancy::requireAccount()` / `requireId()` throw when there is no context.

Never use `withoutGlobalScopes()` in application code to work around a missing
context. It is acceptable only in factories/seeders/tests that intentionally work
across accounts, or in the super-admin controllers that must aggregate every
account. Today the only production exception is `Admin\DashboardController`, which
calls `withoutGlobalScope(AccountScope::class)` explicitly per query. Keep any new
admin-wide query there or in another `App\Http\Controllers\Admin` controller, and
never inside owner-facing code or model scopes.

### Role and account-status gates

- `role:owner` / `role:super_admin` (`App\Http\Middleware\EnsureUserHasRole`)
  sends a signed-in user from another area to their own home route instead of
  showing a 403. JSON requests abort 403.
- `account.active` (`App\Http\Middleware\EnsureAccountIsActive`) signs out users
  whose account is pending or suspended, invalidates the session and redirects to
  login with an explanatory message. Super admins have no account and are exempt.
- `not-impersonating` (`App\Http\Middleware\PreventImpersonation`) keeps
  impersonated sessions out of `/admin`.
- `PreventImpersonationWrites` (appended to the `web` middleware group) makes
  impersonation read-only: non-safe requests are rejected with an error flash
  (or 403 for JSON), except `DELETE /impersonation` and `POST /logout`; safe
  `*.create`/`*.edit` GET routes redirect to the target user's home. The same
  guard skips `admin.*` so `PreventImpersonation` keeps owning admin redirects.
- `homeRouteName()` on `App\Models\User` is the single source of truth for where
  each role lands after login: owners → `dashboard`, super admins →
  `admin.dashboard`, tenants → `profile.edit` until a tenant portal exists.

### Impersonation

- Only super admins can impersonate, and only users of **active** accounts.
- Super admins and users without an account cannot be impersonated.
- Each session writes an `impersonations` row (admin, target, start/end time, IP,
  user agent). Returning to admin closes `ended_at`.
- The top bar shows a persistent amber banner and a "Return to admin" button while
  impersonating; the banner states that impersonation is read-only and changes are
  disabled. Nested impersonation is rejected.
- Impersonation is read-only by default: `PreventImpersonationWrites` rejects every
  POST/PUT/PATCH/DELETE except Return to admin and logout, and owner pages hide
  all create/edit/delete/pay/void/refund/end actions while showing the same data.
  `/profile` shows read-only details instead of profile, password and delete forms.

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
| `status` | `active` / `pending` / `suspended`, default `active` (signup explicitly creates `pending`) |
| `approved_at` | Nullable; set when a super admin approves the account, `null` while pending |
| timestamps | |

### `users`

| Column | Notes |
|--------|-------|
| `id` | |
| `account_id` | Nullable FK → `accounts.id`, cascade delete; `null` for super admins |
| `name` | |
| `email` | Lowercased, globally unique |
| `phone` | Normalized, globally unique, 7–15 digits, optional leading `+` |
| `role` | `owner` / `tenant` / `super_admin` (`App\Enums\UserRole`); memberships deferred |
| `email_verified_at` | Breeze |
| `password` | Hashed cast |
| `remember_token` | |
| timestamps | |

`password_reset_tokens` and `sessions` remain Breeze defaults.

### `properties`

`id`, `account_id` (FK, cascade), `name`, `address_line`, `city`, `region`,
`description`, timestamps, `deleted_at`.

Index: `(account_id, created_at)`.

Only `name` is required. `address_line_1`, `postal_code` and `country` were removed
in the Phase 0 cleanup; existing data used a single address line.

### `unit_types`

`id`, `account_id` (FK, cascade), `name`, `monthly_rent` (decimal 12,2),
`deposit_amount` (decimal 12,2, default 0), `description`, timestamps.

Unique: `(account_id, name)`. This is the pricing template a unit inherits.
`deposit_amount` is a suggestion pre-filled on the tenant form, not a hard rule.

### `units`

`id`, `account_id` (FK, cascade), `property_id` (FK, cascade), `unit_type_id`
(nullable FK → `unit_types.id`, restrict on delete), `name`, `monthly_rent`
(decimal 12,2), `status` (`vacant`/`occupied`/`reserved`/`maintenance`),
`description`, timestamps, `deleted_at`.

Indexes: `(property_id, status)`, `(account_id, status)`.

`monthly_rent` is copied from the selected unit type when the type changes.
Changing a type's rent reprices only its vacant units; occupied units keep the
rent their lease was signed at. The old fixed `App\Enums\UnitType` enum column is
gone — unit types are data now.

### `tenants`

| Column | Notes |
|--------|-------|
| `id` | |
| `account_id` | FK → `accounts.id`, cascade delete |
| `unit_id` | Nullable FK → `units.id`; `nullOnDelete` keeps history when a vacant unit is removed |
| `user_id` | Nullable FK → `users.id`; reserved for a future tenant login |
| `name` | Required |
| `email` | Optional, lowercased |
| `phone` | Required, normalized, 7–15 digits |
| `id_number` | Optional national ID or passport, max 50 |
| `next_of_kin_name` | Optional |
| `next_of_kin_phone` | Optional, normalized like a phone number |
| `status` | `active` / `ended` (`App\Enums\TenantStatus`) |
| `move_in_date` | Required |
| `move_out_date` | Nullable; set when the tenancy ends |
| `notes` | Nullable text |
| timestamps, `deleted_at` | Records are soft-deleted |

Indexes: `(account_id, status)`, `(unit_id, status)`.

Invariant: **a unit has at most one active tenant.** `App\Support\TenantLifecycle`
enforces it inside a transaction with `lockForUpdate()`: creating/moving a tenant
requires a vacant unit, ending or deleting an active tenant releases the unit, and
active tenancies block deleting their unit or property.

`unit_id` and `status` on `tenants` remain current-state projections for the
existing owner screens. Rent is stored on the lease, not the tenant. Tenant lists
show the latest lease rent. The tenant form displays the selected unit's rent as
read-only: unit type price when present, or the stored unit price for an untyped
legacy unit.

### `leases`

| Column | Notes |
|--------|-------|
| `id` | |
| `account_id` | FK → `accounts.id`, cascade delete |
| `tenant_id` | FK → `tenants.id`, cascade delete |
| `unit_id` | FK → `units.id`, `restrictOnDelete` (history must survive) |
| `status` | `active` / `ended` (`App\Enums\LeaseStatus`) |
| `starts_on` | Move-in date |
| `ends_on` | Optional planned end date |
| `ended_on` | Nullable actual end date |
| `monthly_rent` | Decimal 12,2 |
| `deposit_amount` | Decimal 12,2; 0 means no deposit |
| `damage_amount` / `damage_notes` | Deducted from the deposit at settlement |
| `deposit_refund_amount` | Nullable; the refund that was actually paid |
| `deposit_refunded_on` | Nullable; non-null means the refund is recorded |
| `refund_method` | Nullable `PaymentMethod` |
| `refund_reference` | Nullable |
| `settled_at` | Nullable; settlement complete |
| `notes` | Nullable text |
| timestamps | |

Indexes: `(account_id, status)`, `(tenant_id, status)`, `(unit_id, status)`.

### `invoices`

| Column | Notes |
|--------|-------|
| `id` | |
| `account_id` | FK → `accounts.id`, cascade delete |
| `lease_id` | FK → `leases.id`, cascade delete |
| `tenant_id` | FK → `tenants.id`, cascade delete |
| `serial` / `number` | Per-account, per-year sequence; for example `serial = 1`, `number = INV-0001/26`. `number` is unique with `account_id`; serials restart each year. |
| `type` | `deposit` / `rent` (`App\Enums\InvoiceType`) |
| `status` | `issued` / `partial` / `paid` / `void` (`App\Enums\InvoiceStatus`); overdue is derived |
| `issued_on` / `due_on` | Required dates |
| `period_start` / `period_end` | Rent only; the month the invoice covers |
| `total_amount` / `amount_paid` | Decimal 12,2; cached totals recalculated on every payment change |
| `voided_at` / `void_reason` | Nullable |
| `notes` | Nullable text |
| timestamps | |

Indexes: unique `(account_id, number)`, `(account_id, status, due_on)`,
`(lease_id, type)`, `tenant_id`.

### `invoice_lines`

`id`, `account_id` (FK, cascade), `invoice_id` (FK, cascade), `type`
(`deposit`/`rent`), `description`, `amount` (decimal 12,2), timestamps.
Index: `invoice_id`. A line keeps the human description (e.g.
`Rent — February 2026 — A2, Kileleshwa Heights`).

### `payments`

| Column | Notes |
|--------|-------|
| `id` | |
| `account_id` | FK → `accounts.id`, cascade delete |
| `invoice_id` | FK → `invoices.id`, cascade delete |
| `serial` / `number` | Per-account, per-year sequence; for example `serial = 1`, `number = RCT-0001/26`. `number` is unique with `account_id`; serials restart each year. |
| `amount` | Decimal 12,2 |
| `paid_on` | Date |
| `method` | How the payer paid: `App\Enums\PaymentMethod` (`cash`, `mpesa`, `bank_transfer`, `card`, `cheque`, `other`) |
| `channel` | How the payment reached us: `App\Enums\PaymentChannel` (`manual`, `mpesa`, `bank`); defaults to `manual` |
| `status` | `App\Enums\PaymentStatus` (`pending`, `settled`, `failed`); manual entries start `settled` |
| `reference` / `notes` | Nullable; human reference from the payer |
| `provider` / `provider_reference` | Nullable; integration name (e.g. `daraja`, `equity`) and the provider's transaction id |
| `payload` | Nullable JSON; raw provider callback, kept for reconciliation |
| `failure_reason` | Nullable; why a collection failed |
| `confirmed_at` | Nullable; when the money was confirmed |
| `voided_at` / `void_reason` | Nullable; payments are voided, never deleted |
| timestamps | |

Indexes: unique `(account_id, number)`,
unique `(account_id, provider, provider_reference)`, `invoice_id`,
`(account_id, paid_on)`, `(account_id, status, channel)`.

Only **settled, non-void** payments count towards an invoice's `amount_paid`.
Pending collections reserve part of the balance so the same money cannot be
recorded twice; failed ones are kept as an audit trail.

### `document_number_sequences`

Stores one counter per account, document name (`INV` or `RCT`), and calendar
year. `count` is incremented under an account row lock, so numbering does not
scan all invoices or payments and concurrent writes cannot claim the same
number. The displayed number uses a four-digit minimum and a two-digit year,
such as `INV-0001/26` or `RCT-0001/26`.

Columns: `id`, `account_id` (FK, cascade), `name`, `count`, `year`, timestamps.
Unique index: `(account_id, name, year)`.

### `activity_log`

Used by `spatie/laravel-activitylog` v5 for the per-account owner audit log.
Columns: `id`, `account_id` (nullable FK → `accounts`, `nullOnDelete`),
`log_name` (indexed; `account`), `description` (text), `subject_type`/`subject_id`
(nullable morphs), `event` (whitelisted `AuditAction` value), `causer_type`/
`causer_id` (nullable morphs), `attribute_changes` (json, unused by Rently),
`properties` (json metadata), timestamps. Index: `(account_id, created_at)`.
`account_id` is nullable so logs survive account deletion and non-owner system
events are possible; `App\Models\Activity` exposes `account()`, and the owner page
queries only `$account->activities()`. `Activity` intentionally does **not** use
`BelongsToAccount`, because Spatie queries and console cleanup run without a
request context.

`properties` deliberately stays small: `actor_name`, `actor_role`, optional
`ip_address`, plus action-specific safe fields such as invoice/payment numbers,
amounts, reasons, method/channel labels or changed field names. Passwords,
tokens, references, raw request payloads and provider payloads are never logged.
Explicit logging happens only at whitelisted points through
`App\Support\AuditLogger` (no model observers or `LogsActivity` trait).

### `impersonations`

`id`, `admin_id` (nullable FK → `users`), `target_user_id` (nullable FK → `users`),
`started_at`, `ended_at` (nullable), `ip_address` (45), `user_agent` (text),
timestamps.

Indexes: `(admin_id, started_at)`, `(target_user_id, started_at)`.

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
- Sessions use `SESSION_EXPIRE_ON_CLOSE=true` (set in `.env` / `.env.example`,
  read by `config/session.php`): the session cookie lives only until the browser
  is closed, while `SESSION_LIFETIME=120` remains the in-browser idle timeout.
  The separate remember-me cookie (`remember_web_*`, 400 days) is unaffected if
  the user ticks that checkbox. Production environments must set
  `SESSION_EXPIRE_ON_CLOSE=true` in their env vars too.
- Phone numbers are stored exactly as normalized. Users must sign in with the same
  form they registered with (e.g. `+254712345678` and `0712345678` are different).
  Country-aware parsing was intentionally not added to avoid assuming a country.

### Account approval and status

Signup creates a **pending** account (`approved_at = null`) and the owner is not
signed in; `RegisteredUserController` redirects to login with a flash status
explaining that a platform administrator must approve the account. The owner's
email, phone and password are already stored, so once approved they sign in with
the same credentials.

The super-admin area supports the full lifecycle:

- `/admin/approvals` (`admin.approvals.index`, `Admin\ApprovalController@index`)
  lists only `pending` accounts, oldest first, paginated 15 per page, with the
  owner's name/email/phone and the account's sign-up date. Each row has an
  **Approve** confirm modal and a **Review** link to the account detail page.
  The dashboard's Pending approvals card and the Accounts page link to it.
- `PATCH /admin/accounts/{account}/approve` sets `status = active` and fills
  `approved_at` if it was null. `suspend` and `reactivate` work from the account
  detail page.
- `account.active` middleware and the login check enforce the result. Login
  returns a status-specific validation error (`AccountStatus::signInErrorMessage()`):
  pending owners are told the account awaits approval, suspended owners are told
  it is suspended. Any open session for a pending/suspended account is signed
  out on the next request.

Login redirects with `User::homeRouteName()`, so the same form serves every role.
Owners of inactive accounts get a validation error instead of a session.

---

## 6. Properties, units and tenants

- Properties, units and tenant records are soft-deleted.
- Deleting a property soft-deletes its units in the same transaction; a property
  or unit with an active tenancy cannot be deleted (the request returns with an
  `error` flash message).
- Property fields are free text; only `name` is required. The property modal
  captures name, address line, city, region and description.
- Unit type fields: `name` and `monthly_rent` required, `deposit_amount`
  optional (stored as 0 when blank), `description` optional. Names are unique per
  account. Deleting a type is refused while any unit (including a soft-deleted
  one) still uses it.
- Unit fields: `name` and `unit_type_id` required, `status` required on update.
  The rent is always read from the selected type, even if a `monthly_rent` field
  is posted.
- Unit names are validated unique per property among non-deleted rows.
- Tenant fields: `name`, `phone`, `move_in_date` required; `email`, `id_number`,
  `next_of_kin_name`, `next_of_kin_phone`, `unit_id` and `notes` optional. Rent is
  not tenant input: it is copied to the lease from the unit type, falling back to
  the stored unit rent for an untyped legacy unit. Identity and next-of-kin inputs
  accept empty strings and store `null`.
- `unit_id` validation only accepts units of the same account that are **vacant**
  or are the tenant's own current unit (so editing does not force a move).
- Ending a tenancy sets `status = ended`, stores `move_out_date`, and marks the
  unit `vacant` if no other active tenancy uses it.
- A tenant may be recorded without a unit (e.g. a renter who has not moved in yet).
- Currency lives on the account (`KES` default) and is rendered with
  `App\Support\Money::format()` via the `<x-money>` component. Do not use
  `Number::currency()`: it requires the `intl` extension, which the Render image
  does not include.

Routes:

```
/dashboard
/properties                        properties.index/create/store
/properties/{property}             properties.show/update/destroy
/properties/{property}/edit
/units                             units.index
/unit-types                        unit-types.index/store
/unit-types/{unitType}             unit-types.update/destroy
/properties/{property}/units/create
/properties/{property}/units/{unit}/edit
/tenants                           tenants.index/create/store
/tenants/{tenant}                  tenants.update/destroy
/tenants/{tenant}/edit
/tenants/{tenant}/end              PATCH tenants.end
/admin                             admin.dashboard
/admin/approvals                   admin.approvals.index
/admin/accounts                    admin.accounts.index/show
/admin/accounts/{account}/approve|suspend|reactivate
/admin/users                       admin.users.index
/admin/users/{user}/impersonate    POST
/impersonation                     DELETE impersonation.destroy
```

Owner routes are wrapped in `auth`, `verified`, `role:owner` and
`account.active`; admin routes in `auth`, `verified`, `role:super_admin` and
`not-impersonating`.

`properties.units` is a scoped nested resource with only `create`, `store`,
`edit`, `update`, `destroy`; units are listed on both the property page and the
account-wide `/units` page. Units and properties show their active tenant.

Create/edit `GET` routes remain as deep-link/no-JS fallbacks, but the primary UI
never navigates to them: forms open in modals on the dashboard, property index,
property detail, units index and tenants index.

---

## 6a. Leases, deposits, invoices and payments

### Starting a lease

- A lease starts when a tenant is assigned to a vacant unit (tenant create, or an
  update that assigns an unassigned tenant). The tenant form also captures an
  optional **security deposit** and **planned lease end date**.
- Inside one transaction `TenantLifecycle` creates the tenant, marks the unit
  occupied, creates the lease, then issues:
  1. the deposit invoice (only when `deposit_amount > 0`) — a one-off invoice dated
     the move-in date;
  2. the first-month rent invoice — a full month (`period_start` = move-in month
     start, `due_on` = move-in date). The first month is never prorated.
- A tenant can still be recorded without a unit; no lease or invoices are created.

### Numbering and issuing

- `App\Support\InvoiceIssuer` issues invoices and `App\Support\InvoiceLedger`
  assigns receipt numbers through `App\Support\DocumentNumberGenerator`.
  The generator locks the account row, increments the matching
  `document_number_sequences` row for that document type and year, and stores
  labels such as `INV-0001/26` and `RCT-0001/26`. Gaps are acceptable; numbers
  are never reused.
- Each invoice gets one `invoice_lines` row carrying the descriptive text. The
  deposit line is rewritten if the deposit changes; rent lines are historical.
- **Next rent invoice:** `POST /leases/{lease}/rent-invoices` issues the month
  after the latest non-void rent invoice and refuses ended leases. There is no
  scheduler: owners press "Issue rent invoice" on the lease page.
- Duplicate protection: a second non-void invoice for the same `period_start` is
  rejected.

### Payments, balances and voiding

- `App\Support\InvoiceLedger::recordPayment` records a **manual** payment
  (`channel = manual`, `status = settled`) after validating
  `0 < amount ≤ balance available after pending collections`, then recalculates
  `amount_paid` + `status`.
- Future bank/M-Pesa collection uses the same ledger without changing invoices:
  - `createPending($invoice, $attributes, $channel, $provider, $providerReference, $payload)`
    stores a `pending` payment and leaves the balance untouched;
  - `settle($payment, $providerReference, $payload)` confirms it and recalculates
    the invoice (works once per payment);
  - `fail($payment, $reason, $payload)` records a failed collection without
    touching the invoice.
  - Provider callbacks arrive without a session, so the integration must resolve
    the owning account and wrap the call in `Tenancy::runFor($account, ...)` — the
    ledger itself is session-agnostic.
  - Pending collections reserve their amount: a second manual or provider entry
    cannot claim the same balance. Failed and pending rows are never counted as
    paid.
- **Paying by tenant:** `recordForTenant` takes a tenant and one amount, then
  applies it to the tenant's open invoices oldest due first, splitting into one
  receipt per invoice. It rejects amounts above the open balance (or a tenant
  with nothing to pay) before writing anything, so the owner never has to pick an
  invoice first. The payment picker subtracts pending provider reservations from
  each open invoice before displaying the tenant's available balance.
- `InvoiceStatus`: `issued` (unpaid) → `partial` → `paid`. `void` is terminal.
  Overdue is derived (`due_on` in the past with a balance), never stored.
- `PaymentStatus`: `pending` → `settled` or `failed`. Only settled, non-void
  payments count towards `amount_paid`. Receipts are only issued for settled
  payments.
- A settled payment can be voided; the invoice is recalculated. A deposit payment
  cannot be voided after its lease refund has been recorded. Pending
  collections are resolved by settling or failing them, not voiding. Payments are
  never deleted, and voided/failed rows stay visible (dimmed).
- An invoice can only be voided while nothing has been paid and no collection is
  pending.
- Balance is always `total_amount - amount_paid`, floored at zero; voided
  invoices report a zero balance.

### Deposits and move-out settlement

- The **deposit amount locks** once a settled deposit payment is recorded. While a
  provider collection is pending, the deposit cannot change or be removed; a
  failed collection releases that temporary lock. Before any collection, the
  amount can be changed or removed (the invoice is voided).
- If an unpaid deposit is removed and later restored, the void invoice remains in
  history and the lease resolves the latest non-void deposit invoice.
- Deposit held = non-void payments on the deposit invoice. Refunds are not invoice
  payments; they are recorded on the lease.
- Ending a tenancy/lease captures the move-out date, damages and notes. The refund
  due is `max(deposit held − damages, 0)`.
- Damages may exceed the deposit held: the refund becomes zero and the uncovered
  amount is displayed on the lease page but **not invoiced** in this milestone.
- The refund may be recorded immediately in the end-modal or later from the lease
  page; either way it is recorded once (`deposit_refunded_on` non-null blocks a
  second). Damages cannot be edited after the lease ends.
- Moving a tenant to another unit updates the active lease's `unit_id` and rent;
  deposit and invoices stay attached to the same lease, so nothing is charged
  again. Rent changes affect future invoices only.
- Tenants with any invoice cannot be deleted — end the tenancy instead. Tenants
  with a lease but no invoices can still be deleted (the lease goes with them).

### Access rules

- All lease/invoice/payment routes live in the owner group. Policies compare
  `account_id`; another account's lease, invoice or payment returns 404.
- Tenant users are redirected away by the role middleware. While impersonating,
  a super admin can browse owner billing screens read-only; every write request is
  rejected and write controls are hidden.

### PDFs

- `barryvdh/laravel-dompdf` (v3.1) renders two kinds of documents:
  - **Single records:** `pdf/invoice.blade.php` and `pdf/receipt.blade.php` from
    `GET /invoices/{invoice}/pdf` (`invoices.pdf`) and
    `GET /payments/{payment}/receipt` (`payments.receipt`).
  - **List reports:** `pdf/reports/{properties,unit-types,units,tenants,leases,invoices,payments}.blade.php`
    from `GET /<resource>/pdf`, named `<resource>.report`. Reports are A4
    landscape and reuse `pdf/reports/partials/{header,summary,styles,footer}`.
- Templates are intentionally minimal, self-contained HTML/CSS (no layout,
  Tailwind or Poppins) so DOM PDF renders them reliably.
- Amounts use `App\Support\Money::format()` with the account currency. Do not use
  `Illuminate\Support\Number::currency()` in views or PDFs: it requires the
  `intl` extension, which is not installed on every host.
- Reports mirror the index filters: `q` on every list, `status` on
  leases/invoices/payments, `channel` on payments, and inclusive `from` / `to`
  date ranges on leases (`starts_on`), invoices (`issued_on`) and payments
  (`paid_on`). Invalid values are normalised to `null` before the query runs, so
  a stale bookmark shows everything instead of nothing. The controllers accept
  only strict `YYYY-MM-DD` dates (`DateTimeImmutable::createFromFormat('!Y-m-d')`
  round-trip check). Report headers show the from/to values as filter chips.
  `resources/views/components/date-range-filter.blade.php` renders the shared
  From/To form on those three index pages, preserving status/channel/search
  filters as hidden inputs. Downloads are generated on demand (never stored)
  with dated names such as `invoices-report-2026-12-17.pdf`.
- Every relation used by a report template must be eager-loaded because
  `Model::preventLazyLoading()` is enabled outside production. Lease reports
  additionally call `loadMissing('depositInvoice')` before `depositHeld()` and
  eager-load `invoices` for `outstandingBalance()`.
- `PdfRenderer::propertiesReport()`, `unitTypesReport()`, `unitsReport()`,
  `tenantsReport()`, `leasesReport()`, `invoicesReport()` and
  `paymentsReport()` all wrap the private `report()` helper, which sets the
  paper size and dated filename.

### Billing routes

```
/properties/pdf                             properties.report
/unit-types/pdf                             unit-types.report
/units/pdf                                  units.report
/tenants/pdf                                tenants.report
/leases/pdf                                 leases.report
/invoices/pdf                               invoices.report
/payments/pdf                               payments.report
/leases                                     leases.index
/leases/{lease}                             leases.show/update
/leases/{lease}/end                         PATCH leases.end
/leases/{lease}/refund                      PATCH leases.refund
/leases/{lease}/rent-invoices               POST leases.rent-invoices.store
/invoices/{invoice}                         invoices.show
/invoices/{invoice}/pdf                     invoices.pdf
/invoices/{invoice}/void                    PATCH invoices.void
/invoices/{invoice}/payments                POST invoices.payments.store
/payments                                   payments.index
/payments                                   POST payments.store
/payments/{payment}/receipt                 payments.receipt
/payments/{payment}/void                    PATCH payments.void
```

The static `/pdf` routes are declared before the resource/show routes. Otherwise
`/invoices/pdf` would be bound as `{invoice} = "pdf"` and return a 404.

### Account audit log

- `GET /audit-logs` (`audit-logs.index`, `AuditLogController@index`) sits inside
  the owner middleware group (`auth`, `verified`, `role:owner`, `account.active`)
  and lists `$account->activities()` newest first, paginated 20 with the query
  string preserved. The page is read-only (only GET is routed) and has an empty
  state and a sidebar **Audit log** link.
- Whitelisted actions (`App\Enums\AuditAction`):
  - Portfolio: `property.created/updated/deleted`,
    `unit_type.created/updated/deleted`, `unit.created/updated/deleted`.
  - Tenancy: `tenant.created/updated/deleted`, combined `tenancy.ended`,
    `lease.updated`, `lease.refund_recorded`.
  - Billing: `invoice.issued`, `invoice.voided`, `payment.recorded`,
    `payment.settled`, `payment.failed`, `payment.voided`.
  - Account/security: `account.registered`, `account.approved`,
    `account.suspended`, `account.reactivated`, `account.deleted`,
    `profile.updated`, `password.changed`.
- Composite behavior: adding a tenant logs `tenant.created` plus an
  `invoice.issued` entry for each initial invoice (deposit and first month);
  ending a tenancy logs one `tenancy.ended` entry; internal invoice status
  recalculations and deposit-invoice syncs add no entries. Pending collections are
  not logged until they settle or fail.
- Reads, searches, PDFs, validation failures, login/logout, profile no-op
  updates and impersonation (still only in `impersonations`) create no audit
  rows. Tests live in `tests/Feature/AuditLogTest.php`; they cover whitelisted
  events, combined entries, account isolation, actor metadata, no secret/payload
  leakage, pagination/empty state and read-only route.
- Retention: rows are currently kept indefinitely. `config/activitylog.php` is
  published with the custom `activity_model` and `default_log_name = 'account'`;
  Spatie's `activitylog:clean` command is not scheduled until an explicit
  retention period is chosen.

---

## 7. UI conventions

- Breeze Blade + Alpine + Tailwind **3.4** (installed version). Do not use Tailwind
  v4-only syntax such as `@theme` or `@import "tailwindcss"`.
- Poppins is configured as the default `font-sans` in `tailwind.config.js`, loaded
  from Google Fonts in both layouts, and set on `body` in `resources/css/app.css`.
- The authenticated shell is a fixed dark sidebar plus a white top bar:
  - Sidebar: `layouts/navigation.blade.php` with `x-sidebar-link`, rendering links
    by role — owners: Dashboard, Properties, Unit types, Units, Tenants, Leases,
    Invoices, Payments and Account → Audit log; super admins: Overview, Approvals,
    Accounts, Users.
    "Profile & password" and the current account/role sit at the bottom.
  - Top bar: theme toggle and a compact account menu (avatar + name + chevron).
    Email, role badge, "Profile & password" and logout live inside the dropdown
    so the bar stays uncluttered on narrow screens.
  - While impersonating, an amber banner sits under the top bar with the target
    identity, a read-only notice and a "Return to admin" button.
  - Mobile: the sidebar is off-canvas with an Alpine-controlled backdrop and a
    hamburger in the top bar. The sidebar uses `x-cloak` to avoid a first-paint
    flash before Alpine initialises.
- Dashboard cards use `x-stat-card` with optional `icon` slot, `tone`, `hint` and
  `progress`. The dashboard shows rent **collected this month** (with progress
  against the expected rent), **outstanding invoice balance** and **deposits held**
  (deposit payments minus recorded refunds).
- Dashboard onboarding uses the shared Alpine `x-modal` pattern. The main page
  shows a short “New to Rently?” prompt and a **View setup guide** button; the
  modal contains account progress, ordered setup steps, links to available
  screens, and practical examples. The sequence is property → unit type → units
  → tenant/lease → payment. Example: create Sunrise Apartments in Westlands,
  define Bedsitter at Ksh 8,000/month with an optional Ksh 8,000 deposit, add
  units A-01 and A-02, assign Jane Wanjiku to A-01, then record her M-Pesa
  payment. A tenant assigned to a vacant unit starts the lease and issues initial
  invoices; the ledger applies confirmed payments to the oldest open invoices.
  `DashboardController` derives progress from account records and the UI plus
  its examples are in `resources/views/dashboard.blade.php`.
- Full-page same-tab links activate the shared blocking loading overlay in
  `layouts/app.blade.php`. Delegated handlers in `resources/js/app.js` ignore
  modified clicks, downloads and cross-origin or new-tab navigation; they also
  clear the overlay when the browser restores a page from its back/forward cache.
  PDF report, invoice and receipt links carry `data-no-page-loading`, and
  `app.js` additionally skips same-origin URLs whose pathname ends in `/pdf` or
  `/receipt`, because attachment responses never navigate and would otherwise
  leave the overlay open. The overlay marks the app shell inert while the new
  page is resolving. Form submissions do not open the overlay; their submit
  buttons are disabled after a valid submit to prevent duplicate submissions.
- Resource index tables are server-paginated and render `links()`. Unit types
  show 15 rows per page; property detail units use a named `units_page` paginator
  (15 rows); lease invoice history uses `invoices_page` (15); invoice payment
  history uses `payments_page` (15); admin account users use `users_page` (10).
  Pagination limits row-action modals to the displayed page. Dashboard and
  admin account "recent" panels remain bounded to four, five or six records.
- Theme: Tailwind uses `darkMode: 'class'`. `x-theme-script` runs in the head of
  every layout, reads `localStorage.theme` (falling back to the OS preference) and
  toggles `.dark` on `<html>` before first paint. The app top bar has a
  sun/moon toggle that updates the class and stores `light`/`dark`.
- Money is rendered through `<x-money>` and `App\Support\Money::format()`, which
  group thousands and prefix a symbol (`KES` → `Ksh`) using `number_format`. Do not
  use `Illuminate\Support\Number::currency()` in views or PDFs: it needs the `intl`
  extension, which the Render PHP image does not include.
- Create/edit forms and delete confirmations are modals, not page navigations:
  - `x-form-modal` wraps `x-modal` with a title/subtitle header and close button.
  - Modal transitions run for 200 ms in and 200 ms out (400 ms round trip).
  - `x-confirm-dialog` wraps a small destructive form (CSRF + `@method`).
  - Opening buttons call `x-on:click="$dispatch('open-modal', 'name')"`.
  - Each form is included with a unique `prefix` so input IDs stay unique when a
    page contains several modals.
- The tenant form displays **Monthly rent** as read-only, using the selected unit's
  type rent or its stored rent when the unit has no type. Alpine updates this value
  when the selected unit changes; clearing the unit clears the displayed rent.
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
  slot), `x-status-badge` (unit), `x-tenant-status-badge`, `x-lease-status-badge`,
  `x-invoice-status-badge` (adds the derived "Overdue" label),
  `x-payment-status-badge` / `x-payment-channel-badge`, `x-account-status-badge`,
  `x-money`, `x-flash-message`, `x-select-input`, `x-textarea-input`,
  `x-date-range-filter` (shared From/To date range form on leases, invoices and
  payments indexes).
- Billing pages:
  - `leases/index` filters all/active/ended plus a From/To start-date range,
    then shows tenant, unit, rent, deposit, start date, outstanding balance and
    the lease status.
  - `invoices/index` combines status tabs, search and a From/To issued-date
    range; status pills, search and pagination preserve the active dates.
  - `payments/index` includes a From/To paid-date range in addition to status
    tabs, channel form and search; each filter preserves the others.
  - `leases/show` is the lease cockpit: edit-terms modal, "Issue rent invoice",
    end-lease modal (damages, live refund calculation, optional immediate refund),
    an optional "Record refund" modal after move-out, deposit-settlement summary
    and the invoice table.
  - `invoices/show` shows the line items, summary, payments (method, channel,
    status) with receipt links and the "Record payment" / "Void" modals.
  - `payments/index` is the account-wide receipt ledger: settled vs pending totals,
    status tabs, a channel filter and receipt/invoice links. "Record payment" opens
    a tenant picker (only tenants with an open balance) that auto-fills the amount,
    previews the balance after payment, and shows what each new receipt cleared.
  - Tenants index links to the active lease and its end-tenancy modal captures the
    same settlement fields.
- Refund previews use Alpine (`held − damages`, floored at zero) and `x-cloak` so
  the computed line never flashes before hydration.
- Required fields mark their label with `<x-input-label ... required />`, which
  appends a rose (`text-rose-500 dark:text-rose-400`) asterisk. Never bake `*`
  into the label text, so the marker always renders red.
- Flash messages use the `success` and `error` session keys.
- Pages use `x-app-layout` and provide their own page headers; the old Breeze
  `header` slot is no longer rendered by the layout.
- The public landing page (`welcome.blade.php`) is a self-contained minimal page:
  theme toggle, auth-aware calls to action (guest → register/login, signed in →
  dashboard), a static lease/receipt preview and three short sections (features,
  how it works, closing CTA). It uses no database queries and simply reuses the
  app's indigo/slate palette and Poppins.
- Native `confirm()` dialogs are not used; destructive actions go through
  `x-confirm-dialog`.

---

## 8. Testing

```bash
vendor/bin/pest --compact
vendor/bin/pint --format agent
npm run build
```

`php artisan test` is not defined in this project; call Pest through
`vendor/bin/pest` (or `vendor/bin/pest tests/Feature/... --compact`).

Coverage highlights:

- Registration (individual/organisation, normalization, uniqueness, validation).
- Login by email and phone, invalid credentials, logout, inactive-account
  rejection and role-based redirects.
- Property index isolation, create/update/delete, cross-account 404, soft deletes.
- Unit index isolation, create/update/delete, per-property name uniqueness, nested
  binding 404s, active-tenancy deletion guard.
- Tenant index isolation, create/update/end/delete, unit assignment and release,
  one-active-tenant invariant, cross-account 404, property deletion guard.
- Leases and billing (`tests/Feature/Leases/LeaseBillingTest.php`): deposit/first
  rent invoice issuing, per-account numbering, partial/paid transitions, overpayment
  rejection, payment voiding and invoice voiding rules, next-month invoicing,
  ended-lease guard, deposit lock during pending and settled collections, deposit
  invoice re-issue after removal, deposit settlement with damages, damages above
  the collected deposit, single refund and blocked payment void after refund,
  moving a tenant without a duplicate deposit, lease-rent display and untyped-unit
  rent fallback,
  cross-account 404s, invoice deletion guard, PDF downloads and tenant-role denial.
- Payment ledger (`tests/Feature/Payments/PaymentLedgerTest.php`): manual payments
  settle immediately on the `manual` channel, pending M-Pesa/bank collections only
  affect the invoice when settled, failing a collection leaves it untouched, pending
  collections reserve the balance, single settle, no receipt before settlement,
  status/channel filters, cross-account isolation and tenant-role denial. The
  tenant payment picker subtracts pending reservations. Tenant
  payments are applied oldest due first across invoices (with the balance-after
  preview on the page), and overpaying, paying a tenant with no open balance, or
  selecting another account's tenant is rejected.
- PDF reports (`tests/Feature/Reports/ReportPdfTest.php`): all seven resource
  downloads return `application/pdf` with a dated filename, contain only the
  authenticated account's rows, mirror the index search/status/channel/date-range
  filters, ignore invalid filter values (including malformed dates), render an
  empty account, and keep the active filters in each index page's Download PDF
  link. Guest redirects and tenant-role denial are covered as well. PDF text is
  extracted by inflating only content streams (those containing `BT` and a `Tf`
  font operator) and decoding UTF-16BE string literals. Date range filtering is
  also covered directly in `InvoiceIndexTest`, `PaymentLedgerTest` and
  `LeaseBillingTest`.
- Admin area access control, platform totals, the pending-approvals queue
  (pending-only, owner contact details, approve and then sign in), account
  list/detail, approve/suspend/reactivate, user list search (name, email, phone
  and account name, including empty results) and impersonation/return
  (including audit rows and blocked nested/repeat impersonation). Impersonation
  tests also cover read-only enforcement on writes and create/edit pages, hidden
  write controls across dashboard, properties, units, unit types, tenants, leases,
  invoices, payments and profile, plus allowed logout and return to admin.
- Registration creates a pending account without a session, rejects sign-in
  attempts until approval with the pending message, and ends existing sessions
  for pending accounts on the next request.
- Audit log (`tests/Feature/AuditLogTest.php`): owner-only/read-only page and
  empty state, portfolio/tenancy/billing/account/profile whitelisted entries,
  combined tenant creation and tenancy ending, pending settle/fail entries,
  actor metadata, no password/provider-payload/reference leakage, account
  isolation, newest-first pagination, and no entries for reads, searches, PDFs,
  validation failures, login/logout, unchanged profile updates or impersonation.
- Dashboard stats (properties, units, occupancy rate, expected rent, active
  tenants), setup-guide trigger/examples/progress, pagination links for resource
  and detail lists, and cross-account exclusion.
- Phone normalization unit tests.

Feature tests use `RefreshDatabase`. Because the global scope fails closed, tests
that need cross-account access must use `withoutGlobalScopes()` or create records
through explicit account relationships (see `AdminAreaTest`).

### Local demo data

`php artisan migrate:fresh --seed` creates:

- Account: **Rently Demo** (organisation)
- Owner login: `owner@rently.test` / `password123`
- Super-admin login: `admin@rently.test` / `password123`
- Two properties and three units.
- **Grace Mwangi** — active lease on A2 with a KES 48,000 deposit paid by M-Pesa and
  every rent month from move-in (8 months ago) through the current month paid.
- **Peter Otieno** — ended lease on B1: KES 110,000 deposit paid, KES 30,000
  damages, KES 80,000 refunded by bank transfer three months ago.

The demo seeder is for development only; do not run it in production.

---

## 9. Deliberately deferred

1. **Tenant portal, invites and tenant logins** — `tenants.user_id` is reserved, but
   renters cannot sign in or see their lease yet. `UserRole::Tenant` currently
   lands on `profile.edit`.
2. **Staff/memberships** — users currently belong to one account. Introduce an
   `account_user` membership table (and roles) when multiple users per account are
   needed.
3. **Proration, taxes, discounts and recurring invoices** — the first month is a
   full month, later months are issued manually, and nothing is emailed.
4. **Live bank/M-Pesa collection** — the payments table, ledger (`createPending`
   → `settle`/`fail`) and channel/status filters are ready, but no provider is
   wired up. Next step is a callback endpoint that verifies the signature,
   resolves the account/invoice and wraps the ledger call in `Tenancy::runFor`.
5. **Damage invoices for uncovered amounts** — the lease page shows the uncovered
   balance but it is not billed.
6. **Per-property/per-unit currency** — currency is account-level for now.
7. **Phone country parsing** — no assumption about country codes yet.
8. **Impersonation browse history** — only start/end and request metadata are
   stored; no action replay.
9. **Lease agreement PDFs and per-tenant statements** — invoice/receipt documents
   and the resource list reports exist; lease agreements and account statements
   do not.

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
   `app(Tenancy::class)->runFor(...)` in seeders/jobs.
9. If platform-wide aggregation is genuinely needed, add it to an
   `App\Http\Controllers\Admin` controller and opt out with
   `withoutGlobalScope(AccountScope::class)` per query — never in owner code.

---

## 11. Key files

| Concern | File |
|---------|------|
| Tenant resolution | `app/Support/Tenancy.php` |
| Tenant lifecycle | `app/Support/TenantLifecycle.php` |
| Lease billing services | `app/Support/{InvoiceIssuer,InvoiceLedger,DepositSettlement,RentSchedule,LeaseManager,PdfRenderer}.php` |
| Global scope | `app/Models/Scopes/AccountScope.php`, `app/Models/Concerns/BelongsToAccount.php` |
| Phone rules | `app/Support/PhoneNumber.php` |
| Enums | `app/Enums/{AccountType,AccountStatus,UserRole,UnitStatus,TenantStatus,LeaseStatus,InvoiceType,InvoiceStatus,PaymentMethod,PaymentChannel,PaymentStatus}.php` |
| Auth | `app/Http/Requests/Auth/{RegisterRequest,LoginRequest}.php`, `app/Http/Controllers/Auth/*` |
| Role/status gates | `app/Http/Middleware/{EnsureUserHasRole,EnsureAccountIsActive,PreventImpersonation,PreventImpersonationWrites}.php` |
| Properties/unit types/units/tenants | `app/Http/Controllers/{PropertyController,UnitTypeController,UnitController,TenantController}.php`, `app/Policies/*` |
| Unit type pricing | `app/Support/UnitTypeManager.php` |
| Leases/billing | `app/Http/Controllers/{LeaseController,InvoiceController,PaymentController}.php`, `app/Policies/{LeasePolicy,InvoicePolicy,PaymentPolicy}.php` |
| Payment ledger | `app/Support/InvoiceLedger.php` (manual + pending/settle/fail), `app/Enums/{PaymentChannel,PaymentStatus}.php` |
| Audit log | `app/Support/AuditLogger.php`, `app/Models/Activity.php`, `app/Enums/AuditAction.php`, `app/Http/Controllers/AuditLogController.php`, `resources/views/audit-logs/index.blade.php`, `config/activitylog.php` |
| Admin area | `app/Http/Controllers/Admin/*`, `app/Models/Impersonation.php` |
| Routes | `routes/web.php`, `routes/auth.php` |
| UI | `resources/views/{dashboard,properties,unit-types,units,tenants,leases,invoices,admin,auth,pdf}/*`, `resources/views/pdf/reports/*`, `resources/views/components/*` |
| Tests | `tests/Feature/*`, `tests/Unit/Support/{PhoneNumberTest,MoneyTest}.php` |
