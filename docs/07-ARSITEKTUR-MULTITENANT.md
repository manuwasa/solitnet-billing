# 07 — Arsitektur Multi-Tenant

> **Status: TERIMPLEMENTASI + diperkuat.** Fase 1–6 (multi-tenant) selesai, lalu **audit penuh
> keamanan/kualitas/performa** dengan remediasi (lihat ["Hardening Keamanan & Kualitas"](#hardening-keamanan--kualitas-audit-penuh-pasca-multi-tenant)).
> Test suite ter-commit di `tests/` (`php artisan test`, sqlite `:memory:`) — hijau. Dokumen ini =
> arsitektur + catatan implementasi. Operasional harian: [08 — Panduan Super Admin](08-PANDUAN-SUPER-ADMIN.md);
> referensi developer (enum/keamanan/testing): [05 — Panduan Developer](05-PANDUAN-DEVELOPER.md).

## Daftar Isi
- [Keputusan Inti](#keputusan-inti)
- [Gambaran Lapisan](#gambaran-lapisan)
- [Strategi Tenancy](#strategi-tenancy)
- [Peran Pengguna](#peran-pengguna)
- [Skema Database](#skema-database)
- [Isolasi Data (Global Scope)](#isolasi-data-global-scope)
- [Penegakan Batas Paket](#penegakan-batas-paket)
- [Siklus Hidup Tenant & Billing SolitNet](#siklus-hidup-tenant--billing-solitnet)
- [Dampak ke Komponen yang Ada](#dampak-ke-komponen-yang-ada)
- [Migrasi Data Lama](#migrasi-data-lama)
- [Roadmap Berfase](#roadmap-berfase)
- [Risiko & Catatan](#risiko--catatan)

---

## Keputusan Inti

| Aspek | Keputusan | Alasan |
|---|---|---|
| Strategi isolasi | **Satu database, kolom `tenant_id`** (shared schema) | cPanel/Niagahoster tidak praktis bikin DB per-ISP |
| Identifikasi tenant | **Dari akun user** (`users.tenant_id`), login di satu URL | Paling simpel & aman di shared hosting; tanpa wildcard DNS |
| Billing ke SolitNet | **Manual transfer + payment gateway** | Fleksibel untuk pasar Indonesia |
| Subdomain per tenant | **Ditunda** (opsional, fase lanjutan) | Fondasi user-based tidak menghalangi penambahan subdomain nanti |
| Roles | spatie tetap global; isolasi lewat `users.tenant_id` | Nama role sama di semua tenant; tak perlu fitur "teams" spatie |

---

## Gambaran Lapisan

```
PLATFORM (SolitNet)  ── super_admin ───────────────────────────┐
   kelola tenant · paket · tagihan tenant · suspend/aktifkan    │
   ┌──────────────────────────────────────────────────────────┴─┐
   │                            │                                 │
Tenant "ISP Kota A"       Tenant "ISP Kota B"          Tenant "ISP Desa C"
 admin + operator          admin + operator             admin + operator
 ├ routers (MikroTik A)    ├ routers (MikroTik B)        ├ routers (MikroTik C)
 ├ payment_customers A     ├ payment_customers B         ├ payment_customers C
 ├ payment_settings A      ├ payment_settings B          ├ payment_settings C
 │  (gateway/WA/logo A)    │                             │
 └ end-customer (portal)   └ end-customer                └ end-customer
```

Dua tingkat billing yang TERPISAH:
1. **Tenant → pelanggannya** (sudah ada: `payment_*`, isolir, WA) — kini per-tenant.
2. **SolitNet → tenant** (baru: `tenant_invoices`) — langganan ISP ke platform.

---

## Strategi Tenancy

- Setiap baris data "milik" satu tenant lewat kolom `tenant_id`.
- Tenant aktif ditentukan dari **user yang login** (`auth()->user()->tenant_id`), disimpan di
  resolver `Tenancy` (singleton) oleh middleware di awal request.
- **Global Scope** otomatis menambahkan `WHERE tenant_id = <aktif>` ke semua query model
  ber-tenant, dan mengisi `tenant_id` otomatis saat `create()`.
- `super_admin` (tanpa `tenant_id`) **melewati** scope; untuk melihat data 1 tenant ia
  menetapkan konteks tenant secara eksplisit (impersonate/pilih tenant).

---

## Peran Pengguna

| Peran | Level | `tenant_id` | Akses |
|---|---|---|---|
| **super_admin** | Platform | `null` | Semua tenant, paket, tagihan tenant — bebas scope |
| **admin** | Tenant | ada | Penuh atas data ISP-nya (modul existing) |
| **operator** | Tenant | ada | Operasional ISP-nya (tanpa pengaturan/CRUD router) |
| **customer** | Tenant | ada | Portal pelanggan |
| **partner** | Tenant | ada | Portal partner (tetap disembunyikan) |

Roles tetap memakai spatie/laravel-permission (global). Pemisahan antar-ISP murni lewat
`users.tenant_id` + global scope.

---

## Skema Database

### Tabel baru

```
plans
  id, name, slug, price, billing_period (monthly|yearly),
  max_routers (int, null = unlimited),
  max_customers (int, null = unlimited),
  features (json: ["whatsapp","payment_gateway","tickets","inventory","api", ...]),
  is_active (bool), sort_order

tenants
  id, name, slug (unik),
  plan_id (fk → plans),
  status (enum: trial | active | suspended),
  trial_ends_at (datetime, null),
  active_until (datetime, null),     # batas langganan aktif
  owner_name, owner_email, owner_phone,
  notes, created_at, updated_at

tenant_invoices
  id, tenant_id (fk), plan_id (fk),
  amount, period_start, period_end,
  status (enum: pending | paid | cancelled),
  method (enum: manual | gateway),
  gateway, payment_url, gateway_ref,
  paid_at, created_at, updated_at
```

### Tabel yang ditambah `tenant_id`

Tambahkan `tenant_id` (unsigned big int, index, FK → tenants) ke:

```
users · routers · payment_customers · payment_transactions ·
payment_notification_log · payment_settings · tickets · ticket_replies ·
inventory_items · network_nodes · voucher_presets ·
partners · partner_customers · partner_commissions
```

> **Tidak** ditambah `tenant_id`: `roles`, `permissions`, `model_has_*`, `role_has_permissions`
> (global), `jobs`, `job_batches`, `failed_jobs`, `cache`, `sessions`, serta `plans`, `tenants`,
> `tenant_invoices` (tabel platform).

### Catatan unik per-tenant

Beberapa indeks unik harus jadi unik **per tenant**, bukan global. Contoh:
`payment_settings(tenant_id, key)`, `voucher_presets(tenant_id, name)`. `users.email` tetap unik
global (satu email = satu akun).

### FK router & cast status (pasca-audit, lihat Hardening di bawah)

- `payment_customers` & `payment_transactions` mendapat kolom **`router_id`** (FK → `routers`,
  `nullOnDelete`, MySQL-only; nullable) + relasi `router()` → menggantikan `Router::find((int) $router_session)`.
  Kolom string `router_session` **tetap** ada sebagai kunci join antar-tabel + kompatibilitas impor
  legacy (Mikhmon menyimpan nama sesi, bukan id numerik) — lihat 05 §6 & §8d.
- Kolom `status` di `payment_transactions` / `tenants` / `tenant_invoices` / `partner_commissions` /
  `tickets` di-**cast ke backed enum** (`app/Enums/*`). Lihat 05 §8c.

---

## Isolasi Data (Global Scope)

### Komponen

```
App\Services\Tenancy            singleton: current()/set()/forget(), id tenant aktif
App\Models\Scopes\TenantScope   global scope: where tenant_id = Tenancy::id()
App\Models\Concerns\BelongsToTenant  trait: pasang scope + auto-isi tenant_id saat creating
App\Http\Middleware\SetTenant   set Tenancy dari auth()->user()->tenant_id tiap request
```

### Pola model

```php
class Router extends Model
{
    use BelongsToTenant;   // ← cukup tambah ini di tiap model ber-tenant
}
```

`BelongsToTenant::booted()`:
- `addGlobalScope(new TenantScope)` — semua query difilter.
- event `creating` → isi `tenant_id = Tenancy::id()` bila kosong.

### Aliran request

```
Request → middleware auth → middleware SetTenant
   → Tenancy::set( user.tenant_id )
   → semua query model ber-scope otomatis
super_admin → SetTenant tidak mengunci; scope di-bypass
   (saat "masuk" ke tenant tertentu, super_admin memanggil Tenancy::set(id) eksplisit)
```

### Hal yang TIDAK boleh lupa
- **Webhook gateway** (tanpa user login) → set tenant dari `payment_transactions.tenant_id`,
  bukan dari user.
- **Cron** → loop tenant, `Tenancy::set($tenant->id)` per iterasi.
- **RouterContext** → query router sudah ter-scope; pastikan dipanggil setelah tenant di-set.

---

## Penegakan Batas Paket

### Limit kuantitas
Sebelum membuat router/pelanggan, cek terhadap `plans`:
```php
if ($tenant->routers()->count() >= $tenant->plan->max_routers) {
    abort/redirect → "Paket {plan} maksimal {n} router. Upgrade?"
}
```
Diterapkan di `store()` Router & saat menambah pelanggan billing.

### Feature flags
`plans.features` (json) mengontrol modul yang tampil/aktif:
```
"whatsapp"        → menu & fitur WA
"payment_gateway" → menu gateway
"tickets"         → modul tiket
"inventory"       → modul inventaris
"api"             → akses API (fase lanjut)
```
Helper Blade: `@feature('tickets') ... @endfeature` + middleware `feature:tickets` di route.

### Contoh tiers (final menyusul)

| Paket | Router | Pelanggan | Fitur |
|---|---|---|---|
| Bronze | 1 | 50 | PPPoE, Hotspot, laporan dasar |
| Silver | 5 | 300 | + 1 gateway, WA, voucher |
| Gold | 15 | 1.000 | + semua gateway, tiket, inventaris |
| Platinum | ∞ | ∞ | + API |

---

## Siklus Hidup Tenant & Billing SolitNet

```
1. DAFTAR        ISP isi form (nama, email, HP, pilih paket) → tenant status=trial
2. TRIAL         trial_ends_at = +14 hari; akses penuh
3. INVOICE       sistem buat tenant_invoices (pending) untuk paket pilihan
4. BAYAR
   a. manual     transfer → super_admin tandai "paid"
   b. gateway    bayar online → webhook → tandai "paid"
5. AKTIF         status=active, active_until = +1 bulan/tahun
6. CEK HARIAN    cron tenants:check-subscription:
                   - active_until ≤ H-3  → ingatkan (email/WA)
                   - active_until lewat  → status=suspended
7. SUSPEND       login tenant diblok / halaman "Perpanjang Langganan"
8. PERPANJANG    invoice baru → bayar → active_until diperpanjang
```

### Panel super_admin (baru)
Route group `/platform/*` (middleware `role:super_admin`):
- Daftar tenant + status + sisa langganan
- Tambah/suspend/aktifkan tenant, ubah paket
- Kelola `plans`
- Daftar & konfirmasi `tenant_invoices` (manual)
- Statistik platform (jumlah tenant, MRR, dll)

---

## Dampak ke Komponen yang Ada

| Komponen | Perubahan |
|---|---|
| `PaymentSetting::allSettings()` | Scoped per tenant (tiap ISP punya gateway/WA/logo sendiri) |
| `RouterContext::current()` | Query router ter-scope tenant aktif |
| `BillingService` (webhook/expiry) | Set konteks tenant dari transaksi/loop, bukan user |
| `CheckExpiry` command | Loop tenant → set konteks → jalankan logika lama |
| Webhook gateway pelanggan | Resolusi tenant via `payment_transactions.tenant_id` |
| Login & redirect | super_admin → `/platform`; admin/operator → `/dashboard` (scoped) |
| Halaman publik (cek-tagihan, status-voucher) | Perlu identifikasi tenant (mis. via slug/param) — desain fase lanjut |
| Sidebar | Menu disaring oleh feature flags paket |

---

## Migrasi Data Lama

ISP SolitNet yang berjalan sekarang menjadi **Tenant #1**:

```
1. Buat 1 baris plans (mis. "internal/unlimited").
2. Buat tenants #1 = "SolitNet", plan internal, status=active, active_until jauh.
3. Backfill: UPDATE semua tabel ber-tenant SET tenant_id = 1 (data existing).
4. users existing → tenant_id = 1, role admin/operator tetap.
5. Buat 1 akun super_admin BARU (tenant_id null) untuk kelola platform.
```

Migration backfill dibungkus transaksi; dijalankan sekali saat upgrade. Disertai perintah
rollback yang aman.

---

## Roadmap Berfase

> Tiap fase punya checkpoint review. Sistem tetap berfungsi single-tenant selama transisi.

### Fase 1 — Fondasi Database  ✅ SELESAI
- ✅ Migration `plans`, `tenants`, `tenant_invoices`.
- ✅ Tambah kolom `tenant_id` (nullable + index) ke 14 tabel ber-tenant. FK ditunda ke Fase 2.
- ✅ Migration data: plan Internal + Tenant #1 (SolitNet) + backfill data lama + akun super_admin.
- ✅ Model `Plan`, `Tenant`, `TenantInvoice`.
- ✅ *Verifikasi:* data lama utuh & ter-backfill ke tenant_id = 1; super_admin (tenant_id null)
  dengan role `super_admin`; aplikasi tetap berjalan (Global Scope belum aktif → perilaku sama).

> **Akun super_admin baru:** `superadmin@solitnet.local` / `password` — ganti setelah dipakai.
> Catatan: kolom `tenant_id` sengaja **nullable** di fase ini agar insert lama tetap jalan;
> auto-isi & FK menyusul di Fase 2.

### Fase 2 — Isolasi & Scope  ✅ SELESAI
- ✅ `Tenancy` (singleton), `TenantScope` (global scope), trait `BelongsToTenant`, middleware `SetTenant`.
- ✅ Trait dipasang ke 13 model data. **User sengaja TIDAK di-scope** (agar auth/login tidak rusak) —
  isolasi User ditangani manual di `UserController` (filter + guard cross-tenant + auto-isi tenant_id).
- ✅ Titik resolusi tenant: `SetTenant` di grup `auth`+`partner`; `CustomerPortalMiddleware` (dari
  session customer); `PaymentWebhookController` (dari transaksi, sebelum load settings);
  `CheckExpiry` (per router dalam loop).
- ✅ *Verifikasi:* tes isolasi 2 tenant — 7/7 lulus (partisi data sempurna, tidak ada kebocoran
  silang, super_admin lihat semua, auto-isi tenant_id bekerja).

> **Catatan:** halaman publik kini tenant-aware (lihat hasil audit di bawah) — `/pay` resolve
> tenant dari token transaksi; `/cek-tagihan`, `/status-voucher`, `/tiket/buka` resolve dari
> `?t=<slug>` (trait `ResolvesPublicTenant`, fallback tenant pertama untuk single-ISP).

---

## Audit Kesiapan Multi-Tenant (penuh)

Audit menyeluruh tiap fungsi. **Temuan bug + perbaikan:**

| # | Lokasi | Masalah | Fix |
|---|---|---|---|
| 1 | `FinancialReportController` | Pakai `DB::table('payment_transactions')` → **bypass scope**, laporan keuangan campur semua tenant | Ganti ke model `PaymentTransaction` (ter-scope) |
| 2 | `PaymentController@show` (/pay) | Load settings/gateway tanpa set tenant → kredensial gateway tenant salah | Set tenant dari `token` transaksi |
| 3 | `CekTagihanController` (publik) | Lookup tanpa scope → lintas tenant | `ResolvesPublicTenant` via `?t=slug` |
| 4 | `VoucherStatusController` (publik) | Pakai router aktif global → tenant salah | `ResolvesPublicTenant` via `?t=slug` |
| 5 | `TicketController@store` (publik) | Tiket dibuat `tenant_id=null` → tak terlihat ISP | `ResolvesPublicTenant` via `?t=slug` |

**Ronde-2 (audit lebih dalam) — temuan + fix:**

| # | Lokasi | Masalah | Severity | Fix |
|---|---|---|---|---|
| 6 | `CustomerPortalController@login` | Login publik tanpa scope → pelanggan bisa cocok ke akun tenant lain (username/phone bentrok) | **HIGH** | `ResolvesPublicTenant` + grup `orWhere` |
| 7 | `CekTagihan` & portal login `orWhere` | Presedensi SQL: `where(tenant)…orWhere(phone)` → `phone` bocor lintas tenant | **HIGH** | Bungkus OR dalam closure `where(fn)` |
| 8 | `PartnerController@store` | User partner dibuat `tenant_id=null` → SetTenant/EnsureTenantActive no-op (gate bypass) + query portal lintas tenant | **HIGH** | Set `tenant_id` dari Tenancy saat buat user |
| 9 | `ImportLegacy` | Impor jalan setelah migrasi backfill → baris impor `tenant_id=null` (tak terlihat) | **MED** | Bungkus impor dalam konteks Tenant #1; admin di-set tenant_id |
| 10 | `payment_customers` unique | Unik `(router_session, ppp_username)` global (benar tapi rapuh) | **LOW** | Jadikan komposit `(tenant_id, router_session, ppp_username)` |

**Diverifikasi AMAN (tanpa perubahan):**
- **Router** — route-model binding `{router}` menerapkan global scope; `RouterContext::find()` ter-scope + fallback ke router milik tenant; `CustomerBillingController` `Router::findOrFail()` ter-scope; navRouters (view composer) ter-scope. Tenant **tidak bisa** select/test/reboot/shutdown/edit router tenant lain (404).
- **Mass-assignment**: `tenant_id` **tidak** ada di `$fillable` model manapun → tak bisa di-spoof lewat request (terverifikasi tes).
- 13 model ber-tenant semua pakai `BelongsToTenant`; `users/plans/tenants/tenant_invoices` benar tidak.
- Semua pemanggil `PaymentSetting` punya konteks tenant (admin via middleware, webhook/cron/import via data, publik via slug/token).
- Tidak ada `withoutGlobalScope`; dua bypass `Tenancy::runWithout()` (webhook, /pay) selalu re-pin tenant dari kunci unik global sebelum menulis.
- `DB::table` tersisa hanya `DeployChecklist` (cek deploy operator, lintas-DB sengaja).

*Verifikasi:* tes isolasi menyeluruh **12/12 lulus** (partisi 7 model, cross-find null, orWhere ter-scope, mass-assignment tak bisa spoof, partner user tenant_id terisi) + 5/5 tes ronde-1.

**Ronde-3 (audit ulang penuh — 3 agen + tes) — temuan + fix:**

| # | Lokasi | Masalah | Severity | Fix |
|---|---|---|---|---|
| 11 | `App\Support\Feature` | Memo statik `$plan` tak pernah di-flush → di worker queue lama, plan tenant pertama bisa nyangkut untuk tenant lain (laten) | **HIGH (laten)** | Hapus memo statik; resolve fresh tiap call (relasi `$user->tenant` sudah di-cache per-request) |
| 12 | `BillingService::createGatewayUrl` | Param `$customer` non-nullable, tapi `/pay` bisa kirim null → TypeError bila data customer terhapus | **LOW** | Jadikan `?PaymentCustomer` + `$customer?->phone` |

Selain itu, sweep penuh 40 controller + semua service/command menyatakan **tidak ada kebocoran lintas-tenant** (semua query ter-scope/ter-guard; `DB::table` hanya di DeployChecklist; tidak ada `withoutGlobalScope`; tidak ada `orWhere` tak-dikelompokkan; `tenant_id` tak ada di `$fillable` mana pun). *Verifikasi ronde-3:* 6/6 tes (Feature segar per-user Bronze=1↔Gold=15, gateway nullable).

### Fase 3 — Panel Super Admin & Paket  ✅ SELESAI
- ✅ Route `/platform/*` + middleware `auth` + `role:super_admin` (tanpa scope tenant).
- ✅ Layout platform terpisah (warna ungu), Dashboard statistik, CRUD Paket, CRUD Tenant.
- ✅ Buat tenant sekaligus **akun admin pertama** tenant (tenant_id + role admin).
- ✅ Suspend / aktifkan tenant; guard hapus (tenant utama & yang masih ada data tak bisa dihapus).
- ✅ Seed 4 paket Bronze/Silver/Gold/Platinum (`PlanSeeder`).
- ✅ Login super_admin → diarahkan ke `/platform`.
- ✅ *Verifikasi:* 8/8 tes — buat tenant+admin, tenant baru mulai kosong (terisolasi), plans benar.

> **Akses:** login `superadmin@solitnet.local` / `password` → otomatis ke panel Platform.

### Fase 4 — Billing Tenant & Lifecycle  ✅ SELESAI (manual)
- ✅ Middleware `EnsureTenantActive` (alias `tenant.active`) — blokir staf tenant yang
  suspended/kadaluarsa → halaman `/langganan`. Dipasang di grup admin & partner. super_admin &
  tenant internal lolos.
- ✅ Command `tenants:check-subscription` (dijadwalkan harian 01:00) — suspend tenant lewat tempo.
- ✅ `tenant_invoices` manual di panel platform: buat invoice → tandai lunas → `active_until`
  diperpanjang + status `active`. Batalkan invoice pending.
- ✅ Relasi `User->tenant()`; helper `Tenant::accessBlocked()`.
- ✅ *Verifikasi:* 7/7 tes — kadaluarsa terblokir, command men-suspend, bayar memperpanjang,
  tenant internal tak pernah terblokir.

> **Gateway untuk billing tenant** kini SUDAH ada (lihat Fase 6) — ISP bisa bayar online; manual
> (super_admin tandai lunas) tetap tersedia.

### Fase 5 — Penegakan Paket & Feature Flags  ✅ SELESAI
- ✅ Helper `App\Support\Feature` (limit router/pelanggan + cek fitur paket tenant aktif).
- ✅ Directive Blade `@feature('x')` + middleware `feature:x` (alias terdaftar).
- ✅ Limit router ditegakkan di `RouterController` (create+store); limit pelanggan di
  `CustomerBillingController@upsert` (hanya saat pelanggan baru).
- ✅ Route voucher/tiket/inventaris di-gate `feature:*`; menu sidebar dibungkus `@feature`.
- ✅ super_admin / tenant internal (semua fitur, limit null) tak terbatas.
- ✅ *Verifikasi:* 11/11 tes — Bronze fitur benar, limit router=1 & pelanggan=50 ditegakkan,
  super_admin bypass.

---

## Status implementasi

**Fase 1–5 SELESAI** (33/33 tes lulus). SaaS multi-tenant fungsional: isolasi data, panel
platform, billing tenant (manual), lifecycle suspend/perpanjang, dan penegakan paket.

**Fase 6 (sebagian SELESAI):**
- ✅ Registrasi mandiri ISP (self-signup) di `/daftar` → trial 14 hari + auto-login. Link dari
  halaman login. *Verifikasi:* 6/6 tes — trial tak terblokir, terisolasi, trial habis → terblokir.

- ✅ **FK kolom `tenant_id`** ditambahkan ke 14 tabel (→ `tenants.id`, `nullOnDelete`). Integritas
  ditegakkan di level DB — insert dengan tenant_id tak valid ditolak. (Migration idempotent,
  dijalankan setelah verifikasi 0 orphan.)

- ✅ **Gateway billing tenant** — ISP bayar langganan ke SolitNet *online*. Memakai akun gateway
  SolitNet (setting Tenant #1). Order id `SUBINV-{id}-{time}` membedakan pembayaran langganan dari
  pembayaran pelanggan biasa di webhook gateway yang sama. Halaman `/langganan/tagihan` (tenant
  lihat & bayar; reachable walau suspended) → bayar → webhook → otomatis aktif. Manual (super_admin
  tandai lunas) tetap tersedia. *Verifikasi:* 10/10 tes.

- ✅ **Halaman publik per-tenant (slug)** — `/cek-tagihan`, `/status-voucher`, `/tiket/buka`
  resolve tenant dari `?t=<slug>` (trait `ResolvesPublicTenant`); `/pay` dari token. **Slug tenant
  bisa diedit** super admin (unik). Menu **Link Pelanggan** di panel tenant menampilkan link
  siap-salin + QR. *Verifikasi:* 5/5 tes.

- ✅ **Audit isolasi penuh** — diperiksa tiap fungsi; 5 bug diperbaiki (lihat bagian Audit di atas).

**Tersisa (opsional, butuh infra):** subdomain per tenant (wildcard DNS) — *tidak dipilih*.
Root tetap `/` → login; entry SaaS lewat `/daftar`; link publik via `?t=slug`.

### Fase 6 — Polish
- ✅ Halaman publik per-tenant (cek-tagihan/status-voucher/tiket dengan slug) + Link Pelanggan + QR.
- ⏳ (opsional) Subdomain per tenant (wildcard DNS) — *tidak dipilih*.
- ⏳ (opsional) Branding/landing per tenant.

---

## Hardening Keamanan & Kualitas (audit penuh pasca multi-tenant)

Setelah isolasi multi-tenant terverifikasi, dilakukan **audit kode menyeluruh** (keamanan, kualitas,
performa, dependensi) dengan remediasi penuh + test suite ter-commit. Ringkasan:

**Keamanan / jalur uang**
- Webhook: verifikasi tanda tangan `hash_equals` (token Xendit kini timing-safe) **+ assert jumlah
  dibayar == ditagih** sebelum aktivasi (anti underpayment/forgery).
- `BillingService::activate` transaksional + klaim `pending→paid` **atomik** (anti double-credit
  komisi saat gateway kirim ulang callback).
- Injeksi skrip RouterOS ditutup (whitelist input profil hotspot **dan** PPP secret).
- XSS tersimpan di Peta Jaringan ditutup (escape `innerHTML`/popup Leaflet).
- Rate limiting (`throttle`) di login/registrasi/lookup publik/webhook/cron.
- Rahasia gateway/Wablas **dienkripsi at-rest**; TLS verify diaktifkan di semua cURL gateway/WA.
- Logging terstruktur di jalur kritis; kode voucher pakai CSPRNG (`random_int`).

**Kualitas / struktur**
- Backed enum untuk semua kolom status + enum `Gateway` (dedup whitelist gateway).
- FK `router_id` + relasi `router()` (gantikan cast `(int) $router_session`).
- `PaymentGatewayInterface`; helper `App\Support\Phone` (normalisasi HP); validasi PPP secret &
  voucher dideduplikasi; dead code & scaffolding dibersihkan; `declare(strict_types=1)` di file baru.

**Performa**
- Index komposit pada `payment_transactions` / `tickets` / `payment_notification_log` /
  `partner_commissions`; cache settings per-request; perbaikan N+1 & query non-sargable portal partner;
  cron `CheckExpiry` `try/finally` (socket selalu ditutup).

**Dependensi** — 3 CVE Guzzle (CVE-2026-55767 / 55568 / 55766) ditambal: guzzle 7.12.1 / psr7 2.12.1;
`composer audit` bersih. `laravel/sail` & `laravel/pail` (tak terpakai) dihapus.

**Testing** — suite PHPUnit ter-commit (`tests/`, sqlite `:memory:`): isolasi tenant + relasi FK,
tanda tangan gateway, webhook (amount/forgery/idempotensi), state-machine activate/isolir, batas
paket, login portal (format HP), render Blade enum status, gate tenant suspended, alur tiket, settle
invoice. Detail pola: 05 §8d/§8e.

**Tersisa (butuh data eksternal/ops):** nilai hash **SRI** untuk aset CDN (PERF-33) — tambahkan saat
self-host/pin aset (`partials/styles`/`scripts` sudah siap dengan `crossorigin`). Ops: jalankan
`php artisan migrate` di server untuk migration FK `router_id` + index performa terbaru.

---

## Risiko & Catatan

| Risiko | Mitigasi |
|---|---|
| Lupa pasang scope di 1 model → kebocoran data antar-ISP | Audit: pastikan SEMUA model ber-tenant pakai trait; tes isolasi di Fase 2 |
| Query berat 1 ISP mempengaruhi yang lain (shared DB) | Index `tenant_id` di semua tabel; pantau; naik ke VPS bila perlu |
| Webhook/cron tanpa user → tenant salah | Selalu set tenant dari data (transaksi/loop), bukan request |
| Unik global vs per-tenant | ✅ DITANGANI — `payment_settings.setting_key`, `routers.session_name`, `partners.email` dijadikan komposit `(tenant_id, …)`. `order_id`/`token`/`users.email` sengaja tetap global |
| Migrasi backfill salah | Bungkus transaksi + dump DB sebelum upgrade + perintah rollback |
| `php artisan ... ` di shared hosting | Semua command tenant-aware bisa jalan via cron/Terminal |

---

## Ringkasan

Fondasi: **1 DB + `tenant_id` + Global Scope**, tenant dikenali dari **akun user**. Tambahan
utama: tabel `plans`/`tenants`/`tenant_invoices`, peran `super_admin`, panel `/platform`, dan
lapisan billing SolitNet→tenant. Data ISP existing menjadi **Tenant #1**. Implementasi
**berfase** dengan sistem tetap jalan di tiap tahap.
