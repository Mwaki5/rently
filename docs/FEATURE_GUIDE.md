# Rently — Feature Guide for New Developers

This guide explains **how each feature works, where it lives, and which conventions to copy** when you build the next one. It is the beginner's companion to [`IMPLEMENTATION.md`](IMPLEMENTATION.md), which records the exact schema, rules and test coverage.

Read this top to bottom once. After that, use sections 5 and 7 as reference while you build.

---

## Contents

1. [The mental model](#1-the-mental-model)
2. [Folder map](#2-folder-map)
3. [The request lifecycle](#3-the-request-lifecycle)
4. [The tenancy layer](#4-the-tenancy-layer)
5. [Feature by feature](#5-feature-by-feature)
6. [Conventions you must copy](#6-conventions-you-must-copy)
7. [Recipe: adding a new feature](#7-recipe-adding-a-new-feature)
8. [Traps that will bite you](#8-traps-that-will-bite-you)
9. [Reading order](#9-reading-order)

---

## 1. The mental model

Rently is **one Laravel application serving many rental businesses (accounts)**. Every business shares the same tables, but every row carries an `account_id`. A **global scope** silently adds `where account_id = <current>` to every query, so one owner can never read another owner's data.

On top of that sits a small domain layer in `app/Support` that performs multi-step and money-related work inside database transactions. Controllers stay thin: they validate, authorize, call that layer, and redirect.

```
Browser
  → Route (routes/web.php)
  → Middleware (auth, verified, role, account.active)
  → Controller
  → FormRequest (validate + authorize)
  → Policy (row-level permission)
  → Support service (business logic, DB::transaction)
  → Model / Eloquent (global account scope)
  → Blade view (+ Alpine)
  → Redirect with flash message
```

---

## 2. Folder map

| Path | What it holds | Rule of thumb |
|---|---|---|
| `routes/web.php` | Every URL in the app | All owner URLs live inside one middleware group |
| `app/Http/Controllers` | Thin orchestrators, one per resource | No business maths here |
| `app/Http/Requests` | Validation + authorization for one action | `StoreX`, `UpdateX`, `EndX`, `VoidX` |
| `app/Http/Middleware` | Route gates (`role`, `account.active`, `not-impersonating`) and the read-only impersonation write guard | Cross-cutting checks only |
| `app/Models` | Tables, relations, casts, small read helpers (`balance()`) | No writes that span several models |
| `app/Models/Scopes`, `app/Models/Concerns` | The tenancy safety net | Add `BelongsToAccount` to every tenant-owned model |
| `app/Policies` | "May this user touch this row?" | Always compare `account_id` |
| `app/Enums` | Fixed vocabularies stored as strings | Add `label()` for UI text |
| `app/Support` | The real business logic (ledger, issuance, lifecycle, tenancy) | Anything with money or multiple writes |
| `database/migrations` | Schema history | One table per migration |
| `database/factories` | Test and demo data with named states | `forTenant()`, `withDeposit()`, `ended()` |
| `resources/views` | Blade screens, shared `components/`, and `pdf/` | One folder per resource |
| `tests/Feature` | HTTP-level behaviour tests | Mirror the view folders |

---

## 3. The request lifecycle

### Reading a list — `GET /properties`

1. `routes/web.php` matches the owner group: `auth`, `verified`, `role:owner`, `account.active`.
2. `PropertyController@index` calls `Gate::authorize('viewAny', Property::class)`.
3. It asks `Tenancy` for the current account and queries **through the relation**: `$account->properties()->withCount(...)->paginate(9)`.
4. It returns `view('properties.index', [...])` with only the data the page needs.
5. Blade renders `<x-app-layout>`, the header, the table or empty state, and the create/edit modals.

### Writing a record — `POST /properties`

1. `StorePropertyRequest` runs first. `authorize()` consults the policy, `prepareForValidation()` trims input, `rules()` declares what is allowed.
2. The controller creates through the relation:

   ```php
   $property = $tenancy->requireAccount()
       ->properties()
       ->create($request->validated());
   ```

   Creating through the relation means `account_id` cannot be forged by the browser.
3. It redirects with `->with('success', 'Property created.')`, rendered by `x-flash-message` in the layout.

That shape — **validate → authorize → write through the account relation → redirect with a flash** — is the pattern for every simple CRUD feature.

---

## 4. The tenancy layer

Three files make cross-account leakage nearly impossible.

### `app/Support/Tenancy.php`

Answers "which account am I working in?". For a web request it reads the signed-in user's `account_id`. Console commands, seeders, queued jobs, tests and provider callbacks have no session, so they must say so explicitly:

```php
app(Tenancy::class)->runFor($account, function () {
    // every query here is scoped to $account
});
```

`runFor()` restores the previous context even when the callback throws.

### `app/Models/Scopes/AccountScope.php`

Every query on a tenant-owned model gets `where account_id = <current>`. If there is no context it **throws** `TenantNotResolvedException` rather than returning everything. That is deliberate: a missing context is a bug, not permission.

### `app/Models/Concerns/BelongsToAccount.php`

One `use` statement gives a model three things:

1. the global scope,
2. `account_id` auto-filled on create,
3. an `account()` relation.

Applied to: `Property`, `Unit`, `Tenant`, `Lease`, `Invoice`, `InvoiceLine`, `Payment`. **Not** applied to `Account` or `User`, which define accounts.

### Why another account's record is a 404

Route model binding runs a scoped query, so the row is invisible, Laravel throws `ModelNotFoundException`, and the response is 404. You rarely need to write that check yourself. See [`IMPLEMENTATION.md` §3](IMPLEMENTATION.md#3-multitenancy-and-security-model) for the full security model.

---

## 5. Feature by feature

### 5.1 Authentication, roles and areas

**Files:** `app/Enums/UserRole.php`, `app/Http/Requests/Auth/{LoginRequest,RegisterRequest}.php`, `app/Http/Controllers/Auth/*`, `app/Http/Middleware/{EnsureUserHasRole,EnsureAccountIsActive,PreventImpersonation,PreventImpersonationWrites}.php`.

- Three roles: `owner`, `tenant`, `super_admin`.
- One login form accepts **email or phone**; `LoginRequest` normalises the identifier through `App\Support\PhoneNumber`.
- `EnsureUserHasRole` sends a signed-in user who reaches the wrong area back to `User::homeRouteName()` instead of showing a dead end.
- `EnsureAccountIsActive` blocks pending and suspended accounts, ending any existing session and redirecting to login with a message that explains the account's status.
- Registration creates a **pending** `Account` (`approved_at` is `null`) and does **not** sign the owner in; the form redirects to login with a notice that approval is required. Pending owners who try to sign in are rejected with "Your account is awaiting approval by a platform administrator."
- Super admins review pending owners at `/admin/approvals` (Approvals in the sidebar). The page lists only pending accounts, oldest first, with owner name/email/phone and sign-up date, and offers an Approve action plus a link to the full account. Approving sets the status to active and fills `approved_at`; the owner can then sign in. Account detail pages still allow suspend and reactivate later.
- `SESSION_EXPIRE_ON_CLOSE=true` makes the session cookie a browser-session cookie, so closing all browser windows requires signing in again. The 2-hour `SESSION_LIFETIME` idle timeout still applies within an open browser. Ticking **Remember me on this device** still keeps a separate 400-day cookie and bypasses this.

### 5.2 Properties

**Files:** `PropertyController`, `StorePropertyRequest` / `UpdatePropertyRequest`, `PropertyPolicy`, `Property`, `views/properties/{index,create,edit,show,partials/form}`.

- `index` lists properties with unit counts; `show` is the property page that also hosts the **unit** modals.
- Resource indexes use paginators with visible navigation links. The property detail page also paginates its unit table (15 per page) and renders edit/delete modals only for the current page; summary counts come from database counts, not from loading every unit.
- Create and edit use modals dispatched with `$dispatch('open-modal', 'property-create')`.
- Deleting soft-deletes the property **and** its units in one transaction, and is refused while an active tenancy exists:

  ```php
  if ($property->tenants()->active()->exists()) {
      return back()->with('error', 'End the active tenancies before deleting this property.');
  }
  ```

### 5.3 Unit types

**Files:** `UnitTypeController`, `StoreUnitTypeRequest` / `UpdateUnitTypeRequest`, `UnitTypePolicy`, `UnitType`, **`app/Support/UnitTypeManager.php`**, `views/unit-types/{index,partials/form}`.

A unit type is a reusable template — `Bedsitter`, `Shop`, `1 Bedroom`. Each one stores a `monthly_rent` and an optional `deposit_amount`. Units point at a type (`units.unit_type_id`) and copy its rent, so pricing lives in one place instead of being retyped on every room.

- `unit-types.index` is a modal CRUD page like properties. Add its sidebar link with `x-sidebar-link` icon `types`.
- Unit types are paginated 15 per page, including their row actions and modals, with pagination links below the table.
- `UnitController::store` ignores any posted rent and reads `monthly_rent` from the chosen type. A unit can never silently disagree with its type.
- Changing a type's rent reprices **only vacant units**. Occupied units keep the rent their lease was signed at:

  ```php
  $unitType->units()
      ->where('status', UnitStatus::Vacant)
      ->update(['monthly_rent' => $unitType->monthly_rent]);
  ```

- A type can only be deleted when no unit uses it. The guard counts soft-deleted units too, so a deleted unit cannot leave a dangling foreign key.
- The tenant form puts `data-deposit` on each unit option and pre-fills the lease deposit from the selected unit's type. The owner can still overwrite it before saving.
- Validation: `name` and `monthly_rent` required, `deposit_amount` optional (blank becomes 0), names unique per account.
- Tests: `tests/Feature/UnitTypes/UnitTypeControllerTest.php` covers create, duplicate names, cross-account isolation, repricing and the delete guard.

### 5.4 Units

**Files:** `UnitController`, unit requests and policy, `views/units/*`, plus unit modals inside `properties/show`.

Two route entries, because a unit is both "all units" and "a unit of a property":

```php
Route::get('units', [UnitController::class, 'index'])->name('units.index');
Route::resource('properties.units', UnitController::class)->scoped()->except(['index', 'show']);
```

`->scoped()` makes `/properties/5/units/9` verify that unit 9 belongs to property 5 (and, through the global scope, to your account). `Unit.status` is `vacant` / `occupied` and is maintained by the tenant lifecycle, never edited by hand.

The create and edit form is shared (`views/units/partials/form.blade.php`). It receives `$unitTypes` from the controller, renders a type picker, and shows the type's rent and deposit live with Alpine as the selection changes — so the owner sees the price before saving. `monthly_rent` is not an input: it is copied server-side.

### 5.5 Tenants and the tenancy lifecycle

**Files:** `TenantController`, `StoreTenantRequest` / `UpdateTenantRequest` / `EndTenantRequest`, `TenantPolicy`, `Tenant`, **`app/Support/TenantLifecycle.php`**, `views/tenants/*`.

This is the first place where one click performs several writes, so the logic lives in a service. `TenantLifecycle::create()` runs inside `DB::transaction`:

```
lock the chosen unit → check it is vacant and has no active tenant/lease
→ create the Tenant (status active)
→ mark the unit occupied
→ create the Lease (rent comes from the unit type, falling back to the stored unit rent; starts_on = move_in_date)
→ issue the deposit invoice (when deposit > 0)
→ issue the first month rent invoice
```

`end()` reverses it: release the unit, set the tenant to `ended` with a `move_out_date`, close the lease, record damages and compute the refund. `update()` is the delicate one — changing the unit must keep the tenant row, the unit status and the active lease in agreement. `Tenant.unit_id` and `Tenant.status` are current-state projections; the lease stores the agreed rent and its history. Rent is not stored on the tenant record. Tenant lists show the latest lease rent, and the tenant form displays the selected unit's rent as read-only (using its type price, or the stored unit price for an untyped legacy unit).

`delete()` refuses once invoices exist, because financial records outlive people records.

### 5.6 Leases and billing

**Files:** `LeaseController`, lease requests, `LeasePolicy`, `Lease`, **`InvoiceIssuer`**, **`LeaseManager`**, **`RentSchedule`**, `views/leases/{index,show}`.

`leases/show` is the cockpit: terms, deposit position, invoice list, and actions (issue next rent, edit terms, end lease, record refund).

The invoice history on a lease page is paginated 15 per page with links. Invoice
payment history on the invoice page is also paginated 15 per page; the matching
void-payment modals are rendered only for the current page.

The lease list has a **From / To** date range filter that matches the lease start date (`starts_on`). A lease starting on the boundary day is included, only a `From` or only a `To` may be supplied, and malformed dates are ignored rather than emptying the list.

`InvoiceIssuer` owns all invoice creation:

| Method | When it runs | Behaviour |
|---|---|---|
| `issueDeposit($lease)` | Tenant created, deposit changed | Keeps one current non-void deposit invoice; void invoices remain in history. Deposit terms cannot change while a collection is pending or after money is recorded |
| `issueFirstMonthRent($lease)` | Tenant created | Full month, due on move-in |
| `issueNextRent($lease)` | Owner clicks "Issue next rent" | Latest `period_start` + 1 month; refuses duplicates and ended leases |
| `syncDepositInvoice($lease)` | Lease terms edited | Refuses changes while a collection is pending or after settled money has been recorded |

Numbering uses one counter per account, document type, and year. The generator
locks the account row before incrementing the counter so concurrent writes stay
unique, without scanning invoice or payment rows:

```php
[$serial, $number] = $generator->nextInvoiceNumber($accountId, $year);
// INV-0001/26, INV-0002/26 …
```

Receipts use a separate counter with the same format, such as `RCT-0001/26`.

### 5.7 Invoices

**Files:** `InvoiceController`, `VoidInvoiceRequest`, `InvoicePolicy`, `Invoice`, `InvoiceLine`, `views/invoices/show`, `views/pdf/invoice`.

An invoice stores a cached `amount_paid` and a `status` (`issued` / `partial` / `paid` / `void`). "Overdue" is **derived**, never stored:

```php
$invoice->status->isOpen() && $invoice->due_on->isBefore(today()) && $invoice->balance() > 0
```

Voiding is only allowed while `amount_paid = 0` **and** there are no pending collections — a voided invoice that once held money would leave an unexplained gap in the ledger. PDFs are produced by `PdfRenderer` (dompdf) from the same data the screen shows.

After a refund is recorded, a settled deposit payment can no longer be voided, because that would make the recorded refund exceed the deposit held.

The invoice list combines status tabs, search, and a **From / To** date range filter on `issued_on`. The range is inclusive and survives paging, status changes, searches and the PDF download; invalid dates are ignored instead of returning an empty list.

### 5.8 Payments

**Files:** `PaymentController`, `StorePaymentRequest`, `StoreTenantPaymentRequest`, `VoidPaymentRequest`, `PaymentPolicy`, `Payment`, **`app/Support/InvoiceLedger.php`**, `views/payments/index`, the payment modal in `invoices/show`, `views/pdf/receipt`.

The owner's happy path is: **pick a tenant → enter the amount → see the maths → confirm.**

The payments ledger filters by status tabs, channel, search, and a **From / To** date range on `paid_on`. The range stays active while switching status, channel, search or downloading the PDF report; invalid dates are ignored.

1. `PaymentController@index` builds the picker from open invoice balances less pending collections, so the displayed amount matches the ledger's available balance:

   ```php
   $pendingPayments = Payment::query()->pending()
       ->select('invoice_id')
       ->selectRaw('SUM(amount) AS pending_amount')
       ->groupBy('invoice_id');

   // Join those reservations to open invoices before grouping by tenant.
   ```

2. The modal pre-fills the amount, and Alpine shows **Outstanding** and **After this payment** live.
3. `POST /payments` calls `InvoiceLedger::recordForTenant($tenant, $attributes)`, which:
   - locks the tenant's open invoices,
   - rejects a tenant with nothing open,
   - rejects overpayment,
   - applies the money **oldest due first**, creating one settled receipt per invoice,
   - recalculates each invoice.
4. The flash message names the cleared invoices: *"Payment recorded and applied to INV-0002/26, INV-0003/26."*

The ledger is also the seam for future M-Pesa and bank collection:

| Method | Purpose |
|---|---|
| `recordPayment` / `recordForTenant` | Owner-entered money: `manual` + `settled` |
| `createPending` | Provider collection; reserves balance, does **not** change the invoice |
| `settle` / `fail` | Provider callback confirms or abandons |
| `voidPayment` | Never deletes — sets `voided_at`, then recalculates |
| `recalculate` | Single source of truth for `amount_paid` and `status` |

Only **settled, non-void** payments count. Pending ones merely *reserve* the balance so the same money cannot be claimed twice. The tenant picker subtracts those reservations too. Provider callbacks arrive without a session, so wrap them:

```php
app(Tenancy::class)->runFor($account, fn () => $ledger->settle($payment, $reference, $payload));
```

### 5.9 Deposits and refunds

**Files:** `DepositSettlement`, `RecordRefundRequest`, `EndLeaseRequest`, `EndTenantRequest`.

The rule in one line: **refund = max(deposit actually collected − damages, 0)**. Damages beyond the deposit are exposed as `uncoveredDamages()` rather than turned into a debt. The deposit cannot change while a collection is pending and locks once money settles. `hasRefundBeenPaid()` prevents paying a refund twice.

The deposit cannot change while a provider collection is pending, and locks once the first payment settles. A failed collection releases that temporary lock. Removing an unpaid deposit voids its invoice but keeps it in history; restoring the deposit creates a new current invoice, and the lease resolves the latest non-void deposit invoice.

### 5.10 Dashboard, admin area, public site

- `DashboardController` is an invokable single-action controller. It aggregates counts, occupancy, expected versus collected rent, outstanding balances and deposits held.
- Admin account details paginate the account's users 10 per page. Their property and tenant panels are explicitly limited to the six most recent records; admin account and user index pages are paginated as well.
- The dashboard keeps onboarding compact: a **View setup guide** trigger opens an on-demand modal instead of showing the full checklist in the main page. The modal shows account progress, completed and available steps, links to the relevant screens, and examples for setting up a sample apartment building.
- The guided setup order is property → unit type → units → tenant/lease → payment. For example, an owner can create **Sunrise Apartments** in Westlands, define a **Bedsitter** at Ksh 8,000/month with an optional Ksh 8,000 deposit, add units **A-01** and **A-02**, assign **Jane Wanjiku** to A-01, then record her M-Pesa payment and reference. The examples are illustrative; owners should use their actual rental details.
- Setup completion is derived from the account's existing records. The guide links to the next available step; later steps explain which earlier records are needed. Assigning a vacant unit while adding a tenant starts the lease and issues the initial rent and deposit invoices. Recorded payments are applied to the oldest open invoices first.
- The guide UI lives in `resources/views/dashboard.blade.php`; setup status and step destinations are assembled by `DashboardController`. `tests/Feature/DashboardTest.php` covers the trigger, rendered guide examples, progress, dashboard stats and account isolation.
- The super-admin **Pending approvals** page (`/admin/approvals`, `admin.approvals.index`) lists pending owner registrations oldest first with account type, owner name/email/phone and sign-up date. Each row has an **Approve** button (confirm modal, `PATCH /admin/accounts/{account}/approve`) and a **Review** link to the account detail. The dashboard's **Pending approvals** card and the Accounts page both link to it. Only super admins reach it; the admin dashboard and accounts pages paginate their lists.
- The super-admin **Users** page (`/admin/users`, `admin.users.index`) lists every login on the platform and can be searched by user name, email, phone or account name. Searches are case-insensitive and paginate with the query string preserved; an empty result shows a clear message. `Admin\UserController` performs the `q` filter.
- `app/Http/Controllers/Admin/*` sits under `/admin` behind `role:super_admin` and `not-impersonating`. Impersonation stores a session marker, and `PreventImpersonation` blocks admin routes while it is active.
- Impersonation is **read-only**: `PreventImpersonationWrites` runs on every web request and rejects any non-GET/HEAD/OPTIONS request while the session is impersonating, except **Return to admin** (`DELETE /impersonation`) and **Log out** (`POST /logout`). Mutating requests redirect back with `Impersonation is read-only. Return to your admin account to make changes.` (JSON gets a 403); direct visits to `*.create` / `*.edit` pages redirect to the target user's home with the same message, except the read-only `/profile` view. Owner screens hide create, edit, delete, pay, void, refund, end-lease/tenancy and profile-write controls during impersonation, and `/profile` shows details read-only instead of forms. The amber banner explains that changes are disabled.
- `resources/views/welcome.blade.php` is self-contained (no database queries) with a theme toggle and auth-aware calls to action.

### 5.11 Downloadable PDF reports

Every list page — properties, unit types, units, tenants, leases, invoices and payments — has a **Download PDF** button in its page header. It produces a landscape A4 PDF that mirrors the filters currently applied to the list, so an owner can print or file a hard copy without exporting the whole account.

| Page | Download URL | What the PDF contains |
|---|---|---|
| Properties | `GET /properties/pdf` (`properties.report`) | Property, location, and unit / vacant / occupied counts |
| Unit types | `GET /unit-types/pdf` (`unit-types.report`) | Type, description, rent, suggested deposit, units in use |
| Units | `GET /units/pdf` (`units.report`) | Unit, property, type, current tenant, status, monthly rent |
| Tenants | `GET /tenants/pdf` (`tenants.report`) | Tenant, phone/email, current unit, status, move-in/out dates |
| Leases | `GET /leases/pdf` (`leases.report`) | Tenant, unit, dates, rent, deposit held, outstanding balance |
| Invoices | `GET /invoices/pdf` (`invoices.report`) | Number, tenant/unit, issued/due dates, status, total/paid/balance |
| Payments | `GET /payments/pdf` (`payments.report`) | Receipt, date, tenant, method/channel, reference, status, amount |

- **Filters carry over.** The button builds its link from the current query string: `q` on every list, `status` on leases/invoices/payments, `channel` on payments, and `from` / `to` date ranges on leases (`starts_on`), invoices (`issued_on`) and payments (`paid_on`). Invalid filter values, including malformed dates, are ignored (the report falls back to everything) so an old bookmark cannot produce a misleading empty report. When a date range is active, the report header lists the From/To dates and the rows are limited to that range.
- **Files are dated snapshots.** The download name includes the resource and the generation date, for example `invoices-report-2026-12-17.pdf`. A report reflects the data at the moment it was generated; it is not stored on the server.
- **Layout.** Each report shares the same parts: account name and title, generated timestamp, filter chips, a summary row of counts or money totals, the data table, and a footer. Amounts use `App\Support\Money::format()` so they render identically on hosts without the `intl` extension.
- **Downloads do not trigger the loading overlay.** Every PDF/receipt anchor carries `data-no-page-loading`, and `resources/js/app.js` also skips same-origin URLs ending in `/pdf` or `/receipt`. Those endpoints answer with `Content-Disposition: attachment` and the browser never navigates, so without this the full-page overlay would stay open forever.
- **Isolation.** The queries start from `$account->...()`, exactly like the list pages, so another account's rows can never appear. Guests are redirected to login, and tenant-role users are sent back to their own area by the owner middleware.
- **Files.** `PdfRenderer` exposes one `...Report()` method per resource and a shared private `report()` helper. The Blade templates live in `resources/views/pdf/reports/` and share `partials/header`, `partials/summary`, `partials/styles` and `partials/footer`. Every relation the template touches is eager-loaded because `Model::preventLazyLoading()` is enabled outside production; lease reports also load the deposit invoice before calling `depositHeld()`.
- **Tests.** `tests/Feature/Reports/ReportPdfTest.php` renders all seven reports, checks the PDF content type and dated filename, proves another account's data is absent, exercises search/status/channel/date filters and invalid values, covers an empty account, and confirms every index button keeps the active filters. Index pages also have matching feature tests for date range filtering in `InvoiceIndexTest`, `PaymentLedgerTest` and `LeaseBillingTest`.

### 5.12 Account audit log

**Files:** `app/Support/AuditLogger.php`, `app/Models/Activity.php`, `app/Enums/AuditAction.php`, `app/Http/Controllers/AuditLogController.php`, `resources/views/audit-logs/index.blade.php`, `config/activitylog.php`, `database/migrations/..._create_activity_log_table.php`.

- **What owners see.** Owners get a read-only **Audit log** link under the Account section of the sidebar, pointing at `GET /audit-logs` (`audit-logs.index`). The page is inside the owner middleware group (`auth`, `verified`, `role:owner`, `account.active`), lists the signed-in account's entries newest first, paginates 20 per page, and shows an empty state before the first change. Guests are redirected to login; tenants are redirected to their own area.
- **How logging is wired.** `spatie/laravel-activitylog` v5 provides storage and the query helper, but Rently never uses `LogsActivity` traits or model observers. Instead, explicit calls to `App\Support\AuditLogger::log(...)` happen only at whitelisted write points. `log_name` is always `account`, `event` is an `App\Enums\AuditAction` value, `description` is a concise human-readable sentence, and `properties` contains a small safe snapshot (`actor_name`, `actor_role`, optional `ip_address`) plus action-specific safe metadata such as amounts, invoice/payment numbers, methods/channels, reasons or changed field names.
- **Whitelisted actions.** Portfolio: `property.*`, `unit_type.*`, `unit.created/updated/deleted`. Tenancy: `tenant.created/updated/deleted`, `tenancy.ended`, `lease.updated`, `lease.refund_recorded`. Billing: `invoice.issued/voided`, `payment.recorded/settled/failed/voided`. Account/security: `account.registered/approved/suspended/reactivated/deleted`, `profile.updated`, `password.changed`.
- **Composite rules.** Adding a tenant with a unit logs `tenant.created` plus each `invoice.issued` (deposit, first-month rent). Ending a tenancy logs one `tenancy.ended` entry; closing/settling the lease and syncing the deposit invoice add nothing extra. Pending provider collections are not logged until they settle or fail. `AuditLogger` records metadata only, never passwords, tokens, references, raw request payloads or provider payloads.
- **What is intentionally silent.** Reads, searches, PDF downloads, validation failures, login/logout, unchanged profile updates and impersonation add no audit rows. Impersonation stays in `impersonations` only. Internal invoice recalculations and deposit-invoice syncs are not logged separately.
- **Isolation and schema.** `activity_log.account_id` is a nullable FK with `nullOnDelete`, and the table has an `(account_id, created_at)` index. `App\Models\Activity` extends Spatie's model with an `account()` relation; `Account::activities()` is the owner-facing query. `Activity` does **not** use `BelongsToAccount` because Spatie queries and console cleanup have no request tenancy context. Every logger call supplies the account explicitly.
- **Retention.** Rows are kept indefinitely for now. Spatie's `activitylog:clean` command/config exists but is not scheduled until a retention period is chosen.
- **Tests.** `tests/Feature/AuditLogTest.php` covers access/read-only/empty state, whitelisted portfolio/tenancy/billing/account/profile events, composite tenant entries, pending settle/fail, actor metadata, secret/payload redaction, account isolation, pagination and silent operations.

---

## 6. Conventions you must copy

### PHP

- Curly braces always; constructor property promotion; explicit parameter and return types.
- `#[Fillable([...])]` on models rather than a `$fillable` property.
- Model helpers must not lazy-load — `Model::preventLazyLoading()` is enabled outside production. Use `relationLoaded('x') ? $this->x : $this->x()->first()`, and eager load in controllers.
- Qualify columns inside scopes: `$query->qualifyColumn('status')`. `HasManyThrough` joins tables that share column names.
- Money: `decimal(12,2)` columns, `'decimal:2'` casts, and `round((float) $value, 2)` before comparing. Never compare floats directly. Render amounts with `<x-money>` or `App\Support\Money::format()` — never `Number::currency()`, which requires the `intl` extension that some hosts (including the Render image) omit.
- Multi-step writes: a class in `app/Support`, `DB::transaction`, `lockForUpdate()` on rows you read-then-write, and `ValidationException::withMessages([...])` for business-rule failures (these render as normal field errors).
- Fixed vocabularies are backed enums with `label()`; derive transient state ("overdue") with a method instead of storing it.

### HTTP

- Owner routes belong inside the single middleware group; use `->scoped()` on nested resources.
- One FormRequest per writing action. `authorize()` delegates to a policy, `prepareForValidation()` trims and normalises, and any ID from the browser uses `Rule::exists(...)->where('account_id', ...)`.
- Controllers: `Gate::authorize` → `$tenancy->requireAccount()` → write via the account relation → `redirect()->route(...)->with('success'|'error', ...)`.
- One policy method per ability (`viewAny`, `view`, `create`, `update`, `delete`) plus domain abilities such as `recordPayment`, `void`, `refund`.

### Blade and UI

- `<x-app-layout>`, `<x-page-header>`, `<x-stat-card>`, `<x-empty-state>`, `<x-form-modal>`.
- Modals open with `x-on:click="$dispatch('open-modal', 'name')"`. The form uses `<x-form-modal :show="old('_modal') === 'name'">` and a hidden `<input type="hidden" name="_modal" value="name">` so a validation error reopens the same modal with the user's input.
- Full-page same-tab link navigation shows a blocking loading overlay while the new page loads. Form submissions do not show that overlay; their submit buttons are disabled after a valid submit to prevent duplicate submissions. The shared overlay is in `layouts/app.blade.php`; delegated handling is in `resources/js/app.js`.
- Required fields use `<x-input-label ... required />`, which renders the red asterisk.
- Every colour has a `dark:` twin, and every user-facing string goes through `__()`.
- Secondary table columns are hidden on small screens. Check 320–375 px before calling a layout done.

### Tests (Pest)

- Feature tests only for behaviour. `RefreshDatabase` is applied to `tests/Feature` in `tests/Pest.php`.
- `User::factory()->create()` also creates an account, so `Account::findOrFail($user->account_id)` is the usual setup.
- Prefer factory states (`forTenant`, `forUnit`, `forLease`, `withDeposit`, `ended`) over hand-built rows.
- Every feature needs: the happy path, a validation failure, a cross-account 404, and role denial.

---

## 7. Recipe: adding a new feature

Example: **maintenance requests**. The order matters less than the completeness; each step is small and testable.

```powershell
php artisan make:migration create_maintenance_requests_table --no-interaction
php artisan make:model MaintenanceRequest -mf --no-interaction
php artisan make:policy MaintenanceRequestPolicy --model=MaintenanceRequest --no-interaction
php artisan make:request StoreMaintenanceRequest --no-interaction
php artisan make:controller MaintenanceRequestController --resource --no-interaction
php artisan make:test MaintenanceRequestTest --pest --no-interaction
```

1. **Migration** — `account_id` foreign key, `unit_id` foreign key, the fields, timestamps, and an index starting with `account_id`.
2. **Model** — `use BelongsToAccount;`, relations (`unit()`; `account()` comes free), casts (status enum, dates), and a `scopeOpen(Builder $query)` that qualifies columns.
3. **Factory** — sensible defaults plus a `forUnit(Unit $unit)` state that also sets `account_id`.
4. **Relations** — add `maintenanceRequests()` to `Account` and `Unit` only if you will query through them.
5. **Enum** — `MaintenanceStatus` with `label()` when the status set is fixed.
6. **Policy** — `viewAny` and `create` require `isOwner() && account_id !== null`; `view`, `update` and `delete` compare `account_id`.
7. **FormRequest** — trim in `prepareForValidation()`, validate with account-scoped `Rule::exists`, and add a `messages()` entry for a friendly error.
8. **Controller** — `index` queries `$account->maintenanceRequests()->with('unit.property')->paginate(...)`; `store` creates through the relation; `destroy` checks business rules before deleting.
9. **Service** — only if one action writes more than one row (for example, closing a request also creates an invoice). Put it in `app/Support` and wrap it in `DB::transaction`.
10. **Routes** — inside the existing owner group:

    ```php
    Route::resource('maintenance', MaintenanceRequestController::class)->except('show');
    ```

11. **Views** — copy the structure of `properties/index` and its modal. Add a nav entry in `layouts/navigation.blade.php`; `x-sidebar-link` has a default icon, so an unknown icon name still renders.
12. **Tests** — happy path, validation error, cross-account 404, tenant-role redirect, and the business-rule failure.
13. **Finish** — `vendor/bin/pest --compact`, `vendor/bin/pint --dirty --format agent`, `php artisan view:cache`, `npm.cmd run build`, then append the change to [`IMPLEMENTATION.md`](IMPLEMENTATION.md).

Steps 1–8 are the same checklist as [`IMPLEMENTATION.md` §10](IMPLEMENTATION.md#10-how-to-add-a-new-tenant-owned-model); this version adds the UI and verification steps.

---

## 8. Traps that will bite you

| Symptom | Cause | Fix |
|---|---|---|
| `TenantNotResolvedException` | Query ran outside a request context | Wrap in `Tenancy::runFor($account, ...)` |
| Lazy-loading violation in tests | `preventLazyLoading()` is on | Add `->with([...])` in the controller |
| "column reference `status` is ambiguous" | `HasManyThrough` join and an unqualified scope | `$query->qualifyColumn('status')` |
| Duplicate invoice or receipt numbers | Counter incremented without its transaction and account lock | Increment the matching account/type/year row through `DocumentNumberGenerator` |
| Payment exceeds the balance | You used `balance()` instead of the pending-aware balance | Let `InvoiceLedger` validate and subtract pending reservations in displayed balances |
| Modal does not reopen on error | Missing `_modal` input or `:show` binding | Follow the `x-form-modal` usage exactly |
| Another account's data appears | Raw ID with `Model::query()` | Query through `$account->relation()` or use route binding |
| Stale UI after a Blade change | Compiled views | `php artisan view:cache` (or `view:clear`) |
| Data looks empty in a seeder or job | No tenancy context | `runFor($account, ...)` inside the seeder or job |

---

## 9. Reading order

1. `routes/web.php` — the whole surface area in about 80 lines.
2. `app/Support/Tenancy.php`, `app/Models/Scopes/AccountScope.php`, `app/Models/Concerns/BelongsToAccount.php` — the safety net.
3. `app/Http/Controllers/PropertyController.php` + `StorePropertyRequest` + `PropertyPolicy` — the canonical CRUD shape.
4. `app/Support/TenantLifecycle.php` — how multi-step domain logic is written.
5. `app/Support/InvoiceIssuer.php`, then `app/Support/InvoiceLedger.php` — how money is created and moved.
6. `app/Http/Controllers/PaymentController.php` + `resources/views/payments/index.blade.php` — the most product-like flow.
7. `tests/Feature/Payments/PaymentLedgerTest.php` — how behaviour is proven.

For schema, rules and per-milestone coverage, continue with [`IMPLEMENTATION.md`](IMPLEMENTATION.md).
