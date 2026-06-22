# 01 — Gambaran Umum Sistem

## Daftar Isi
- [Apa Itu Sistem Ini?](#apa-itu-sistem-ini)
- [Komponen Utama](#komponen-utama)
- [Alur Kerja Lengkap](#alur-kerja-lengkap)
- [Arsitektur Sistem](#arsitektur-sistem)
- [Peran Pengguna](#peran-pengguna)
- [Struktur Folder](#struktur-folder)
- [Teknologi yang Digunakan](#teknologi-yang-digunakan)

---

## Apa Itu Sistem Ini?

SOLITNET Billing adalah sistem manajemen ISP (Internet Service Provider) berbasis web. Versi ini
adalah **penulisan ulang dengan Laravel 12** dari panel lama yang berbasis MikHMon (PHP prosedural).
Tujuannya: mempertahankan **semua fungsi** pengelolaan MikroTik (PPPoE & Hotspot) sekaligus
menambah modul bisnis modern, dengan kode yang rapi, aman, dan mudah dipelihara.

**Fitur inti (warisan MikHMon, dipertahankan penuh):**
- Manajemen PPPoE secrets (akun pelanggan) & profil + scheduler expiry
- Manajemen Hotspot: users, profil, active, hosts, IP bindings, cookies, log
- Generate & cetak voucher (A4 / kecil / thermal) + cetak ulang + Quick Print preset
- Laporan penjualan (harian/bulanan), user log, resume chart
- Monitor traffic, DHCP leases, scheduler, reboot/shutdown router

**Fitur tambahan yang diintegrasikan:**
- **Notifikasi WhatsApp otomatis** (Wablas) — pengingat jatuh tempo + konfirmasi pembayaran
- **Payment Gateway** (Midtrans/Xendit/Tripay) — pelanggan bayar sendiri
- **Aktivasi otomatis** — akun aktif kembali setelah pembayaran terkonfirmasi
- **Portal pelanggan**, **Cek Tagihan**, **Status Voucher**, **Tiket dukungan**, **Inventaris**,
  **Laporan keuangan**, **Peta jaringan**, **Manajemen user (admin/operator)**

---

## Komponen Utama

```
┌────────────────────────────────────────────────────────────────┐
│                       SOLITNET BILLING (Laravel 12)             │
│                                                                 │
│  ┌──────────────┐   ┌──────────────┐   ┌──────────────┐         │
│  │ Panel Admin  │   │ Payment GW   │   │  WhatsApp    │         │
│  │ (Blade+BS5)  │   │ (3 gateway)  │   │  (Wablas)    │         │
│  └──────┬───────┘   └──────┬───────┘   └──────┬───────┘         │
│         │                  │                  │                 │
│  ┌──────▼──────────────────▼──────────────────▼──────────────┐  │
│  │                     MySQL Database                         │  │
│  │  routers · payment_customers · payment_transactions ·      │  │
│  │  payment_settings · tickets · inventory_items ·            │  │
│  │  voucher_presets · users · roles (spatie)                  │  │
│  └────────────────────────┬───────────────────────────────────┘  │
│                           │                                     │
│  ┌────────────────────────▼───────────────────────────────────┐  │
│  │             MikroTik RouterOS API (port 8728)              │  │
│  │   PPP secrets/profiles · Hotspot users/profiles ·          │  │
│  │   system scheduler/script · queue · dhcp · log             │  │
│  └────────────────────────────────────────────────────────────┘  │
└────────────────────────────────────────────────────────────────┘
```

### 1. Panel Admin (Laravel + Blade)
Aplikasi web tempat admin/operator mengelola router, pelanggan, voucher, billing, laporan, tiket,
dan inventaris. Tampilan memakai Bootstrap 5 (CDN) — tanpa npm/Vite.

### 2. MySQL Database
Menyimpan data yang tidak ada di MikroTik: nomor WA & harga paket pelanggan, riwayat transaksi,
log notifikasi, konfigurasi gateway/WA, tiket, inventaris, preset voucher, akun & peran pengguna.

### 3. MikroTik RouterOS
Backend jaringan. Menyimpan PPP Secrets (akun pelanggan), profil bandwidth, dan system scheduler
(timer expiry per pelanggan). Diakses lewat RouterOS API.

### 4. Payment Gateway (opsional)
| Gateway | Metode Pembayaran |
|---------|-------------------|
| **Midtrans** | QRIS, Virtual Account, GoPay, OVO, ShopeePay, Kartu Kredit |
| **Xendit** | Virtual Account BCA/BNI/BRI/Mandiri, OVO, Dana, LinkAja |
| **Tripay** | QRIS, Virtual Account, Alfamart, Indomaret |

**Opsional** — jika ISP tidak pakai gateway, tersedia **Transfer Manual**: ISP menampilkan info
rekening di halaman bayar, admin menekan **Konfirmasi Bayar** setelah transfer diterima
(tandai lunas + aktifkan + catat ke laporan keuangan).

### 5. Wablas WhatsApp API (opsional)
Mengirim pesan WhatsApp otomatis dari nomor WA bisnis. **Opsional** — tanpa Wablas, admin tetap
bisa kirim link manual (salin / wa.me dari WhatsApp sendiri) dan pelanggan bisa cek tagihan sendiri.

---

## Alur Kerja Lengkap

### A. Setup Awal (Admin, sekali saja)

```
Admin → Sistem → Pengaturan Sistem
        ↓
Isi: Info ISP, Logo, Gateway, Wablas, Profile Isolir, Cron Key
        ↓
Sistem → Router → Tambah Router (host, user/pass API) → Tes Koneksi
        ↓
Billing → Data Pelanggan → Edit
        ↓
Isi: Nomor WA, Harga Paket, Profile Aktif, Profile Isolir → Simpan
        ↓
Data tersimpan di MySQL (payment_customers, payment_settings, routers)
```

### B. Notifikasi Otomatis (Harian, via Cron)

```
Cron cPanel tiap menit → php artisan schedule:run
        ↓
Jam 07:00 menjalankan → php artisan billing:check-expiry
   (atau dipicu manual GET /api/check-expiry?cron_key=XXX)
        ↓
Untuk tiap router & pelanggan:
    → Ambil PPP Secret + scheduler dari MikroTik (RouterOsService)
    → Baca "next-run" scheduler = tanggal expiry
        ↓
Jika sudah lewat (daysLeft = 0):
    → Set profile PPP → isolir_profile + kick sesi aktif (BillingService::isolirUser)
Jika ≤ H- (default 3 hari):
    → Cek anti-spam (payment_notification_log) & transaksi pending
    → Buat transaksi + payment link gateway bila perlu
    → Kirim WA pengingat + link bayar (WablasApi) + catat log
```

### C. Proses Pembayaran (Pelanggan)

```
Pelanggan terima WA → klik link → /pay?token=TOKEN
        ↓
PaymentController menampilkan info paket (username, paket, harga)
        ↓
Pelanggan pilih metode bayar (Midtrans / Xendit / Tripay)
        ↓
Redirect ke halaman pembayaran gateway
        ↓
Pelanggan bayar (QRIS / VA / e-wallet / minimarket)
        ↓
Gateway kirim callback ke webhook
```

### D. Aktivasi Otomatis (Setelah Bayar)

```
Gateway → POST /webhook/{midtrans|xendit|tripay}   (CSRF-exempt)
        ↓
PaymentWebhookController verifikasi signature/token
   (Midtrans SHA512 · Xendit callback-token · Tripay HMAC-SHA256)
        ↓
BillingService::activate(transaksi):
    1. Cari .id PPP Secret berdasarkan username
    2. Set profile: isolir → active_profile (hanya profile yang berubah)
    3. Kick sesi aktif (/ppp/active/remove) → reconnect dapat IP paket aktif
    4. Reset scheduler: start-date = hari ini, disabled = no
        ↓
Update status transaksi = "paid"
        ↓
Kirim WA sukses ke pelanggan
```

### E. Manual (Admin/Operator inisiatif)

```
Billing → Data Pelanggan → pilih pelanggan
        ↓
[Aktifkan]  → profile aktif + reset scheduler + WA sukses
[Isolir]    → profile isolir + kick sesi
[Kirim Link]→ buat transaksi + link gateway + WA berisi link bayar
```

---

## Arsitektur Sistem

### Request Flow — Panel Admin

```
Browser Admin
    ↓ HTTP request
routes/web.php  (rute + middleware: auth, role)
    ↓
App\Http\Controllers\*  (mis. PppSecretController)
    ↓ trait ConnectsToRouter
App\Services\RouterContext   → tentukan router aktif
App\Services\RouterOsService → koneksi TCP ke MikroTik :8728
    ↓
resources/views/*.blade.php  → render (extends layouts/admin)
```

### Request Flow — Pembayaran

```
Browser Pelanggan
    ↓ GET /pay?token=TOKEN
PaymentController → baca payment_transactions (MySQL)
    ↓ pilih gateway
App\Services\BillingService → HTTPS ke api gateway (buat transaksi)
    ↓ redirect
Halaman Pembayaran Midtrans/Xendit/Tripay
    ↓ pelanggan bayar
    ↓ gateway callback
POST /webhook/{gateway} → PaymentWebhookController (verifikasi signature)
    ↓
BillingService::activate() → RouterOsService → MikroTik API
    ↓
Update transaksi = paid + WA sukses (WablasApi)
```

### Catatan arsitektur penting

> **ID RouterOS (`.id`) mengandung `*`.** cPanel mod_security memblokir `*` di path URL, sehingga
> semua aksi yang butuh `.id` mengirimnya lewat **query string / body POST**, bukan segmen route.
> Lihat [Panduan Developer](05-PANDUAN-DEVELOPER.md).

---

## Peran Pengguna

| Peran | Login di | Akses |
|-------|----------|-------|
| **super_admin** | `/login` → `/platform` | **Platform** — kelola semua tenant, paket, & tagihan ISP (lintas-tenant) |
| **admin** | `/login` | Penuh atas data ISP-nya sendiri (semua modul + Manajemen User + Pengaturan) |
| **operator** | `/login` | Operasional ISP-nya (tanpa Manajemen User, CRUD Router, Pengaturan) |
| **customer** | `/pelanggan/login` | Portal pelanggan (paket, riwayat, tiket) |
| **partner** | `/login` | Portal partner/reseller (disembunyikan, tidak dipakai) |

Hak akses memakai **spatie/laravel-permission** (pivot `model_has_roles`, tanpa FK di tabel users).

---

## Mode Multi-Tenant (SaaS)

Selain dipakai satu ISP, sistem berjalan sebagai **SaaS multi-tenant** — satu instalasi melayani
banyak ISP, masing-masing terisolasi penuh.

```
PLATFORM (SolitNet) — super_admin  →  /platform
   kelola tenant · paket · tagihan ISP · suspend/aktifkan
   ┌─────────────────────────────────────────────────────┐
Tenant "ISP A"        Tenant "ISP B"        Tenant "ISP C"
 admin + operator      admin + operator      admin + operator
 (data, router,        (terisolasi)          (terisolasi)
  pelanggan sendiri)
```

**Cara kerja isolasi:** setiap baris data punya kolom `tenant_id`. Sebuah **Global Scope** otomatis
menambahkan `WHERE tenant_id = <tenant aktif>` ke semua query — jadi ISP A tidak mungkin melihat
data ISP B, dijamin di lapisan aplikasi **dan** foreign key database. Tenant aktif ditentukan dari
akun user yang login (`users.tenant_id`); `super_admin` (tanpa tenant) melihat lintas-tenant.

**Loop SaaS:** ISP daftar di `/daftar` → trial 14 hari → pakai panel sendiri (terbatas paket) →
tagihan langganan → bayar (manual via super_admin **atau** online via gateway SolitNet) → langganan
diperpanjang. Langganan habis → otomatis suspend → ISP diblok sampai bayar.

**Paket** (`plans`): Bronze/Silver/Gold/Platinum membatasi jumlah router, pelanggan, dan fitur
(WA, gateway, voucher, tiket, inventaris, API) per tenant.

**Tabel platform:** `tenants`, `plans`, `tenant_invoices`. ISP SolitNet sendiri = **Tenant #1**
(paket internal, unlimited) sehingga pemakaian single-ISP tidak terpengaruh enforcement.

**Halaman publik per-tenant:** halaman pelanggan (`/cek-tagihan`, `/status-voucher`, `/tiket/buka`)
mengenali tenant dari parameter slug `?t=<slug>` (trait `ResolvesPublicTenant`); halaman bayar `/pay`
dari token transaksi. Tiap ISP punya **slug** (diatur super admin) dan melihat link siap-salin di
menu **Link Pelanggan**. Tanpa `?t=`, fallback ke tenant pertama → single-ISP tetap jalan.

> Detail lengkap: [07 — Arsitektur Multi-Tenant](07-ARSITEKTUR-MULTITENANT.md) ·
> pengelolaan platform: [08 — Panduan Super Admin](08-PANDUAN-SUPER-ADMIN.md).

---

## Struktur Folder

```
solitnet-billing-laravel/
│
├── app/
│   ├── Http/Controllers/          ← satu controller per modul
│   │   ├── Concerns/ConnectsToRouter.php    ← ★ trait koneksi router aktif
│   │   ├── Concerns/ResolvesPublicTenant.php ← ★ tenant dari ?t=slug (halaman publik)
│   │   ├── CustomerLinkController.php        ← ★ link pelanggan siap-salin (per tenant)
│   │   └── Platform/              ← ★ panel super admin (Dashboard/Plan/Tenant/Invoice)
│   ├── Http/Middleware/
│   │   ├── SetTenant.php          ← ★ set tenant aktif dari user login
│   │   ├── EnsureTenantActive.php ← ★ blokir tenant suspended/kadaluarsa
│   │   └── CheckFeature.php       ← ★ gate fitur per paket (feature:x)
│   ├── Models/
│   │   ├── Concerns/BelongsToTenant.php  ← ★ trait isolasi tenant
│   │   ├── Scopes/TenantScope.php        ← ★ global scope tenant_id
│   │   ├── Tenant.php · Plan.php · TenantInvoice.php  ← ★ tabel platform
│   │   └── Router, PaymentCustomer, ... (semua ber-tenant_id)
│   ├── Services/
│   │   ├── RouterOsService.php · BillingService.php · WablasApi.php
│   │   ├── RouterContext.php      ← ★ penentu router aktif (session)
│   │   ├── Tenancy.php            ← ★ holder tenant aktif (dibaca TenantScope)
│   │   └── TenantBillingService.php  ← ★ tagih ISP via gateway SolitNet
│   ├── Support/Feature.php        ← ★ cek limit & fitur paket tenant
│   └── Console/Commands/
│       ├── CheckExpiry.php           ← billing:check-expiry (per tenant)
│       ├── CheckTenantSubscription.php ← ★ tenants:check-subscription (suspend kadaluarsa)
│       ├── ImportLegacy.php · DeployChecklist.php
│
├── routes/
│   └── web.php                    ← ★ semua rute web (publik + admin + portal)
│
├── resources/views/
│   ├── layouts/
│   │   ├── admin.blade.php        ← shell panel tenant (sidebar/topbar)
│   │   └── portal.blade.php       ← shell portal pelanggan
│   ├── platform/                  ← ★ view panel super admin (tenant/plan/invoice)
│   ├── tenant/                    ← ★ blocked, billing (langganan ISP), links (link pelanggan)
│   ├── ppp/ · hotspot/ · vouchers/ · reports/ · system/ · billing/
│   ├── settings/payment.blade.php ← Pengaturan Sistem
│   ├── public/                    ← cek_tagihan, voucher_status, ...
│   └── auth/login.blade.php · auth/register.blade.php (self-signup)
│
├── database/
│   ├── migrations/                ← skema tabel (termasuk tenants/plans/tenant_invoices)
│   └── seeders/                   ← RoleSeeder, PlanSeeder, PaymentSettingsSeeder
│
├── bootstrap/app.php              ← ★ alias middleware + jadwal (schedule)
├── public/uploads/                ← logo yang diunggah (tanpa symlink)
│
├── .env.production.example        ← template env produksi
├── DEPLOY-CPANEL.md               ← panduan deploy ringkas
└── docs/                          ← dokumentasi ini
    ├── README.md (lihat ../README.md)
    ├── 01-gambaran-umum.md
    ├── 02-PANDUAN-ADMIN.md
    ├── 03-PANDUAN-OPERATOR.md
    ├── 04-PANDUAN-PELANGGAN.md
    ├── 05-PANDUAN-DEVELOPER.md
    └── 06-SETUP-DEPLOY.md
```

> **★** = komponen kunci hasil migrasi/integrasi.

---

## Teknologi yang Digunakan

| Komponen | Teknologi |
|----------|-----------|
| Framework | Laravel 12 |
| Bahasa pemrograman | PHP 8.2+ |
| Web server | Apache/Nginx + PHP (cPanel) |
| Database | MySQL 5.7+ / MariaDB 10.3+ |
| Database MikroTik | RouterOS API (TCP port 8728) |
| Frontend | Blade + Bootstrap 5 (CDN), Bootstrap Icons |
| Chart | Chart.js |
| Peta | Leaflet.js |
| Session / Queue / Cache | driver `database` (tanpa Redis) |
| Hak akses | spatie/laravel-permission 6.25 |
| WhatsApp API | Wablas (wablas.com) |
| Payment Gateway 1 | Midtrans (midtrans.com) |
| Payment Gateway 2 | Xendit (xendit.co) |
| Payment Gateway 3 | Tripay (tripay.co.id) |
| Enkripsi kredensial | Router API password + key gateway/Wablas — Laravel encrypter (`Crypt`) |
| Status (transaksi/tenant/invoice/komisi/tiket) | PHP backed enum (`app/Enums/*`) |
| Testing | PHPUnit @ sqlite `:memory:` (`php artisan test`) |
