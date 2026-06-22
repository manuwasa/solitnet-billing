# 05 — Panduan Developer

Referensi teknis untuk pengembangan & pemeliharaan kode.

---

## 1. Stack & prinsip

- **Laravel 12**, PHP 8.2+. Blade + Bootstrap 5 via CDN — **tanpa npm/Vite/Tailwind** (agar
  mudah di shared hosting cPanel).
- Driver `database` untuk session, queue, cache (tanpa Redis).
- Hak akses: **spatie/laravel-permission**.
- Pola migrasi: *strangler* — app baru berdampingan dengan app legacy (Mikhmon) yang tidak diubah.

---

## 2. Struktur direktori penting

```
app/
  Enums/                   # backed enums: TransactionStatus, TenantStatus, InvoiceStatus,
                           #   CommissionStatus, TicketStatus, Gateway   (lihat §8c)
  Http/Controllers/        # satu controller per modul
    Concerns/ConnectsToRouter.php      # trait: koneksi router aktif
    Concerns/ResolvesPublicTenant.php  # resolusi tenant halaman publik (?t=slug)
  Services/
    RouterOsService.php    # wrapper RouterOS API (comm() selalu kembalikan array)
    BillingService.php     # logika isolir/aktivasi/WA/komisi
    Gateways/              # MidtransGateway, XenditGateway, TripayGateway
                           #   + PaymentGatewayInterface (kontrak createTransaction)
    WablasApi.php          # client WhatsApp Wablas
    RouterContext.php      # menentukan router aktif (session)
  Support/
    Phone.php              # normalisasi nomor 62xxx (dipakai WA + login portal)
    Feature.php            # enforcement paket
    legacy_helpers.php     # decrypt legacy + generator kode voucher (random_int)
  Models/                  # Eloquent models
  Console/Commands/
    CheckExpiry.php        # billing:check-expiry
    CheckTenantSubscription.php  # tenants:check-subscription
    ImportLegacy.php       # solitnet:import-legacy
    DeployChecklist.php    # solitnet:deploy-check
resources/views/
  partials/styles.blade.php  # tag CDN CSS bersama (Bootstrap + Icons) — §9
  partials/scripts.blade.php # tag CDN JS bersama (Bootstrap bundle) — §9
  layouts/admin.blade.php  # shell panel (sidebar/topbar)
  layouts/portal.blade.php # shell portal pelanggan
  public/                  # halaman publik (cek tagihan, status voucher)
routes/web.php             # semua rute (login/publik/webhook di-throttle)
bootstrap/app.php          # middleware alias + jadwal (schedule)
tests/                     # PHPUnit @ sqlite :memory: (isolasi, webhook, enum…) — §8e
```

---

## 3. Koneksi RouterOS — aturan wajib

ID record RouterOS mengandung `*`, dan cPanel mod_security memblokir `*` di path URL. **Selalu**
kirim `.id` (dan nilai RouterOS lain yang mungkin mengandung karakter aneh) lewat **query string
atau body**, **jangan** sebagai route parameter.

```php
// BENAR
Route::get('/secrets/edit', [PppSecretController::class, 'edit']);   // ?id=*1A
Route::delete('/secrets',   [PppSecretController::class, 'destroy']); // body: id=*1A

// SALAH (akan kena blokir mod_security di cPanel)
Route::get('/secrets/{id}/edit', ...);
```

Gunakan trait `ConnectsToRouter` di controller:

```php
class FooController extends Controller {
    use ConnectsToRouter;
    public function index() {
        $this->bootRouter();              // set $this->ros, $this->connected, $this->activeRouter
        if ($this->connected) {
            $rows = $this->ros->comm('/ip/hotspot/user/print');
            $this->disconnectRouter();
        }
        // view tetap render walau tidak connect (banner "tidak terhubung")
    }
}
```

---

## 4. Hak akses (spatie)

Tidak ada FK di tabel `users`. Relasi peran lewat pivot `model_has_roles`
(`role_id`, `model_type`, `model_id`). User model memakai trait `HasRoles`.

```php
$user->assignRole('admin');
$user->hasRole('operator');
```

Middleware alias terdaftar di `bootstrap/app.php`: `role`, `permission`, `customer.portal`.
Rute admin-only dibungkus `->middleware('role:admin')`. Di Blade gunakan `@role('admin') ... @endrole`.

Peran: `admin`, `operator`, `partner` (disembunyikan), `customer` (portal).

---

## 5. Pengaturan key-value (`payment_settings`)

Semua konfigurasi runtime (gateway, WA, info ISP, logo, kustomisasi voucher, currency) disimpan
di tabel `payment_settings` sebagai key-value. Akses:

```php
$all = PaymentSetting::allSettings();   // array asosiatif
PaymentSetting::put('company_name', 'SolitNet');
```

Daftar key yang diizinkan ada di `PaymentSettingController::KEYS`. Tambahkan key baru di sana
agar bisa disimpan dari form pengaturan.

Key rahasia (gateway/Wablas: `midtrans_server_key`, `xendit_secret_key`, `xendit_callback_token`,
`tripay_api_key`, `tripay_private_key`, `wablas_token`) **dienkripsi at-rest** via APP_KEY
(`PaymentSetting::SECRET_KEYS`). `allSettings()` mendekripsi otomatis (baris plaintext lama tetap
terbaca) dan **di-cache per-request per-tenant** — panggil `PaymentSetting::flushCache()` di tes.

---

## 6. Billing & pembayaran

**Di mana data pembayaran disimpan (MySQL):**

| Tabel | Isi |
|---|---|
| `payment_transactions` | Setiap transaksi/order: `order_id`, `amount`, `gateway` (midtrans/xendit/tripay/**manual**), `token`, `status` (enum `TransactionStatus`), `paid_at`, `tenant_id`, **`router_id` (FK → routers)** |
| `payment_customers` | Data billing per pelanggan (phone, amount, active/isolir profile, `tenant_id`, **`router_id` FK**) |
| `payment_settings` | Konfigurasi per-tenant (key gateway, info transfer manual, dll) |
| `payment_notification_log` | Audit kiriman WA + anti-spam |
| `tenant_invoices` | Pembayaran langganan ISP → SolitNet (platform) |

Laporan keuangan = `PaymentTransaction::where('status','paid')->sum('amount')` (ter-scope tenant).

**Alur (sudah diperkuat — lihat juga §8d):**
- `BillingService` — logika isolir, aktivasi, pembuatan transaksi, kirim WA, komisi partner.
- `BillingService::activate($tx)` — kerja RouterOS (profil isolir→active, kick sesi, reset scheduler)
  dibungkus `try/finally` (socket selalu ditutup), lalu **klaim transisi `pending→paid` secara atomik
  di dalam `DB::transaction`** (anti double-process saat gateway kirim ulang callback), baru kredit
  komisi partner. WA sukses best-effort di luar transaksi. Dipakai webhook **dan** konfirmasi manual.
  Router diambil lewat relasi `$tx->router` (FK `router_id`), bukan `Router::find((int) $router_session)`.
- Webhook gateway di `PaymentWebhookController` (`/webhook/*`, CSRF-exempt, **di-throttle**):
  verifikasi tanda tangan **lalu assert jumlah dibayar == jumlah ditagih** (`amountMatches`) sebelum
  aktivasi/settle. Midtrans SHA512 + Tripay HMAC-SHA256 + Xendit callback-token — **semua `hash_equals`**.
  Objek gateway dibuat lewat `BillingService::makeGateway()` (satu sumber; tiap gateway implement
  `PaymentGatewayInterface`).

**Pembayaran tanpa gateway/Wablas (opsional):**
- `manual_transfer_enabled` + `manual_transfer_info` di `payment_settings` → ditampilkan di `/pay`.
- `CustomerBillingController@manualLink` — buat link bayar + wa.me (tanpa Wablas).
- `CustomerBillingController@confirmPayment` — admin konfirmasi transfer → `BillingService::activate`
  (lunas + aktif + tercatat). Semua jalur ini tetap ter-scope tenant.

---

## 7. Voucher

- `VoucherController::store()` — generate massal (mode `up`/`vc`, 7 set karakter).
- `print()` — cetak/cetak ulang by `?commt=`; saat reprint batch lama, meta profil
  (validity/price) direkonstruksi dari profil user aktual.
- `batches()` — daftar batch (grup by comment) untuk cetak ulang.
- **Quick Print preset** disimpan di tabel `voucher_presets` (model `VoucherPreset`).
- 3 template: `vouchers/print`, `print_small`, `print_thermal` — semua menerima `$brand`
  (judul, logo, footer, currency, show_price).

---

## 8. Artisan commands

| Command | Fungsi |
|---|---|
| `php artisan billing:check-expiry` | Cek expiry → isolir → WA. Per tenant. Dijadwalkan harian 07:00 |
| `php artisan tenants:check-subscription` | Suspend tenant yang langganannya habis. Harian 01:00 |
| `php artisan solitnet:import-legacy [--with-data]` | Impor router dari config.php lama; `--with-data` impor `payment_*` dari DB lama |
| `php artisan solitnet:deploy-check` | 20 pemeriksaan kesiapan deploy |

Jadwal didefinisikan di `bootstrap/app.php` (`->withSchedule(...)`).

---

## 8b. Multi-Tenant (SaaS)

Arsitektur lengkap: [07 — Arsitektur Multi-Tenant](07-ARSITEKTUR-MULTITENANT.md). Inti untuk developer:

### Isolasi data
- **`App\Services\Tenancy`** (singleton) menyimpan `tenant_id` aktif. `set()`, `id()`,
  `runFor($id, fn)`, `runWithout(fn)`.
- **`App\Models\Scopes\TenantScope`** — global scope yang menambahkan `WHERE tenant_id = Tenancy::id()`.
  No-op saat tenant belum di-set (super_admin / console / pra-auth).
- **`App\Models\Concerns\BelongsToTenant`** — trait di tiap model ber-tenant: pasang scope +
  auto-isi `tenant_id` saat `creating`. **User TIDAK memakai trait ini** (agar auth/login tak ter-scope);
  isolasi user ditangani manual di `UserController`.

```php
class Foo extends Model { use BelongsToTenant; }   // otomatis ter-scope + auto-fill tenant_id
```

### Resolusi tenant (middleware)
- **`SetTenant`** (alias `tenant`) — set Tenancy dari `auth()->user()->tenant_id`. Dipasang di grup
  admin & partner.
- **`EnsureTenantActive`** (alias `tenant.active`) — blokir tenant suspended/kadaluarsa → `/langganan`.
- **`CheckFeature`** (alias `feature:x`) — 403 jika paket tenant tak punya fitur `x`.
- Konteks non-web set tenant dari data, bukan user: **webhook** (dari transaksi / order `SUBINV-`),
  **cron** (`CheckExpiry` loop per router), **portal pelanggan** (dari session customer).

### Paket & fitur
- **`App\Support\Feature`** — `Feature::has('tickets')`, `Feature::canAddRouter()`,
  `Feature::canAddCustomer()`. Tanpa tenant (super_admin) → semua diizinkan.
- Blade: `@feature('vouchers') ... @endfeature`. Route: `->middleware('feature:vouchers')`.

### Tabel platform & billing tenant
- `tenants`, `plans`, `tenant_invoices` — **bukan** ber-tenant (tabel platform).
- **`App\Services\TenantBillingService`** — tagih ISP via gateway SolitNet (setting Tenant #1);
  order `SUBINV-{id}-{time}`; `markPaid()` memperpanjang langganan. Dipakai panel platform (manual)
  & webhook (online).
- Panel super admin: `app/Http/Controllers/Platform/*` di rute `/platform` (middleware `role:super_admin`,
  tanpa scope tenant).

### Halaman publik (tanpa auth)
- Resolusi tenant pakai trait `App\Http\Controllers\Concerns\ResolvesPublicTenant` →
  `$this->resolvePublicTenant($request)` membaca `?t=<slug>` (query atau body), set Tenancy, fallback
  ke tenant pertama. Dipakai di `CekTagihanController`, `VoucherStatusController`, `TicketController@store`.
- `/pay` me-resolve tenant dari **token** transaksi (token unik global): cari `runWithout`, lalu
  `Tenancy::set($tx->tenant_id)`.
- Form publik harus meneruskan `t` (hidden input) agar POST/GET berikutnya tetap ter-scope.
- `CustomerLinkController` (`/link-pelanggan`) menampilkan link siap-salin + QR berisi slug tenant;
  slug diedit super admin di panel platform (unik antar tenant).

### Aturan emas
- Model bisnis baru **wajib** `use BelongsToTenant` + kolom `tenant_id` (nullable, index, FK → tenants).
- **JANGAN** pakai `DB::table()` untuk tabel ber-tenant — mem-bypass global scope (bug yang pernah
  terjadi di laporan keuangan). Pakai model Eloquent agar ter-scope.
- Unique index pada tabel ber-tenant harus **komposit** `(tenant_id, …)`, bukan global.
- Jangan meng-query model ber-tenant di konteks tanpa tenant kecuali memang ingin lintas-tenant
  (pakai `Tenancy::runWithout()` secara sadar).
- Tenant #1 = SolitNet (paket internal, unlimited) → single-ISP tak terpengaruh enforcement.

---

## 8c. Enum status & gateway

Kolom status di-cast ke backed enum (`app/Enums/`):

| Model | Kolom | Enum (cases) |
|---|---|---|
| `PaymentTransaction` | status | `TransactionStatus` — Pending/Paid/Expired/Failed |
| `Tenant` | status | `TenantStatus` — Trial/Active/Suspended |
| `TenantInvoice` | status | `InvoiceStatus` — Pending/Paid/Cancelled |
| `PartnerCommission` | status | `CommissionStatus` — Pending/Paid |
| `Ticket` | status | `TicketStatus` — Open/InProgress/Closed |

Aturan pakai:
- PHP: bandingkan dengan **case enum** → `if ($tx->status === TransactionStatus::Paid)`.
- Query: `where('status', TransactionStatus::Paid)` — Laravel bind nilai enum otomatis.
- **Blade**: enum **tidak** boleh punya `__toString` (dilarang PHP), jadi pakai `->value`:
  `@if($tx->status->value === 'paid')`, `match($tx->status->value) { ... }`. **Jangan** echo
  `{{ $x->status }}` mentah.
- `TenantStatus`/`InvoiceStatus`/`TicketStatus` punya `::values()` untuk whitelist validasi (`Rule::in(...)`).
- `Gateway` enum **tidak di-cast** (kolom `gateway` tetap string untuk `strtoupper`); dipakai untuk
  satu-sumber whitelist: `Gateway::onlineValues()` di `PaymentController` + `BillingService::makeGateway`.

## 8d. Keamanan (hardening) — pola wajib

- **Webhook**: verifikasi tanda tangan (`hash_equals`) → cek `amountMatches` (jumlah==tagihan) →
  baru aktivasi/settle. Lihat §6.
- **Idempotensi uang**: klaim `pending→paid` di `DB::transaction` (sekali kredit komisi). Lihat §6.
- **Injeksi skrip RouterOS**: input yang masuk ke skrip RouterOS (nama profil hotspot, nama PPP
  secret, price/validity) **di-whitelist regex** di controller (`HotspotProfileController::validateProfile`,
  `PppSecretController::validateSecret`) → blokir `" [ ] \ ; $` & newline.
- **XSS**: data user yang dirender via JS `innerHTML`/Leaflet popup **di-escape** (helper `esc()` di
  `network/map.blade.php`). Blade `{{ }}` aman default; waspadai `{!! !!}`.
- **Rate limit**: `->middleware('throttle:N,1')` di login, registrasi, lookup publik (`/cek-tagihan`,
  `/status-voucher`, portal login), webhook, dan `/api/check-expiry`.
- **Rahasia at-rest**: key gateway/Wablas dienkripsi (§5); `Router::api_password` cast `encrypted`.
- **TLS**: semua cURL gateway/Wablas `CURLOPT_SSL_VERIFYPEER => true`.
- **Logging**: `Log::*` di jalur uang/kritis (webhook, activate, isolir, login, gagal-connect router)
  dengan konteks array — mis. `Log::warning('webhook.xendit.amount_mismatch', ['order_id'=>..])`.
- **CSPRNG**: kode voucher pakai `random_int()` (`legacy_helpers`), token transaksi `Str::random(32)`.
- **Reboot/shutdown router** dibatasi `role:admin` (operator hanya lihat/select/test).

## 8e. Testing

Suite PHPUnit di `tests/` berjalan di **sqlite `:memory:`** (lihat `phpunit.xml`). Jalankan:

```bash
php artisan test
```

- Helper di `tests/TestCase.php`: `makeTenant()`, `makePlan()`, `actingTenant()`; `setUp()` memanggil
  `PaymentSetting::flushCache()` agar cache settings tak bocor antar-tes.
- Untuk RouterOS tanpa perangkat nyata, bind `FakeRouterOsService` (lihat `WebhookSecurityTest::setUp`).
- Cakupan: isolasi tenant + anti-spoof + relasi `router()` FK, tanda tangan gateway, webhook
  (amount/forgery/idempotensi), state-machine activate/isolir, batas paket, login portal (format HP
  08/62), render Blade enum status, gate tenant suspended, alur tiket, settle invoice.
- **Tambahkan tes** untuk setiap fitur baru yang menyentuh uang atau isolasi tenant.

---

## 9. Konvensi & catatan

- **Bahasa UI**: Indonesia.
- **Diagnostik IDE Intelephense (P1009/P1010/P1013/P1014)** sering muncul sebagai *false positive*
  karena language server tidak meng-index framework Laravel. Bukan error runtime. Verifikasi
  sebenarnya: `php -l <file>`, `php artisan route:list`, `php artisan view:cache`.
- Setelah ubah `routes`/`.env`/Blade saat dev, jalankan `php artisan optimize:clear`.
- Upload file (logo) disimpan ke `public/uploads/` (tanpa symlink — aman di cPanel).
- **Aset CDN bersama**: pakai `@include('partials.styles')` (CSS) & `@include('partials.scripts')`
  (JS Bootstrap) — jangan duplikat tag CDN per halaman. Aset spesifik halaman (Leaflet, Chart.js,
  qrcode) tetap inline via `@push('scripts')`.
- **Nomor HP**: normalisasi via `App\Support\Phone::normalize()` / `::candidates()` — jangan tulis
  logika `62xxx` inline.
- Format kode dengan `./vendor/bin/pint` sebelum commit; file baru tambahkan `declare(strict_types=1);`.
- Cek kerentanan dependensi rutin: `composer audit` (CVE muncul setelah rilis).

---

## 10. Menambah modul baru (pola umum)

1. Buat migration (sertakan `tenant_id` nullable + index + FK → tenants; FK lain dijaga MySQL-only
   bila perlu agar tes sqlite tetap jalan) + model dengan `use BelongsToTenant` (jika data milik
   tenant). Cast kolom `status` ke backed enum (§8c).
2. Buat controller (pakai `ConnectsToRouter` jika butuh RouterOS).
3. Tambah rute di `routes/web.php` (admin-only? `role:admin`; butuh fitur paket? `feature:x`).
4. Buat view extends `layouts.admin`.
5. Tambah link di sidebar `resources/views/layouts/admin.blade.php` (pakai `@role`/`@feature` bila perlu).
6. Verifikasi: `php artisan test` (+ tulis **tes isolasi/uang** bila relevan — data tenant A tak
   terlihat tenant B), `php artisan route:list`, `php artisan view:cache`, `./vendor/bin/pint`.
