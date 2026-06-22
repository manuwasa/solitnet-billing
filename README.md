# SolitNet Billing

Panel manajemen ISP berbasis **Laravel 12** — manajemen MikroTik (PPPoE & Hotspot),
billing otomatis, payment gateway, notifikasi WhatsApp, voucher, tiket, inventaris, dan
portal pelanggan. Merupakan migrasi modern dari panel lama berbasis Mikhmon v3.20.

Kini juga berjalan sebagai **SaaS multi-tenant**: satu instalasi dapat melayani banyak ISP, tiap
ISP terisolasi penuh, dengan panel platform (super admin), paket berlangganan, registrasi mandiri,
dan penagihan ke ISP (manual + gateway). Instalasi tetap bisa dipakai untuk **satu ISP saja**
(Tenant #1) tanpa perubahan perilaku.

## Teknologi

| Komponen | Pilihan |
|---|---|
| Framework | Laravel 12 (PHP 8.2+) |
| Tampilan | Blade + Bootstrap 5 (CDN) — tanpa npm/Vite |
| Hak akses | spatie/laravel-permission 6.25 |
| Database | MySQL |
| Session / Queue / Cache | driver `database` (cocok shared hosting, tanpa Redis) |
| Integrasi MikroTik | RouterOS API (port dari `routeros_api.class.php`) |
| Payment | Midtrans, Xendit, Tripay |
| WhatsApp | Wablas |

## Dokumentasi

Semua panduan ada di folder [`docs/`](docs/):

| Dokumen | Untuk siapa |
|---|---|
| [01 — Gambaran Umum Sistem](docs/01-gambaran-umum.md) | Semua (arsitektur & alur) |
| [02 — Panduan Admin](docs/02-PANDUAN-ADMIN.md) | Pemilik / admin ISP (tenant) |
| [03 — Panduan Operator](docs/03-PANDUAN-OPERATOR.md) | Staf operasional |
| [04 — Panduan Pelanggan](docs/04-PANDUAN-PELANGGAN.md) | Pelanggan internet |
| [05 — Panduan Developer](docs/05-PANDUAN-DEVELOPER.md) | Programmer |
| [06 — Setup & Deploy](docs/06-SETUP-DEPLOY.md) | Instalasi lokal & Niagahoster/cPanel |
| [07 — Arsitektur Multi-Tenant](docs/07-ARSITEKTUR-MULTITENANT.md) | Arsitektur SaaS (terimplementasi) |
| [08 — Panduan Super Admin (Platform)](docs/08-PANDUAN-SUPER-ADMIN.md) | Pengelola platform SolitNet |

## Mulai cepat (lokal)

```bash
composer install
cp .env.example .env
php artisan key:generate
# isi DB di .env, lalu:
php artisan migrate --seed
php artisan serve
```

Akun default (ganti segera setelah login pertama):
- **Admin ISP** (Tenant #1): `admin@solitnet.local` / `password` → panel ISP
- **Super Admin** (platform): `superadmin@solitnet.local` / `password` → panel `/platform`

Untuk deploy ke cPanel, lihat [docs/06-SETUP-DEPLOY.md](docs/06-SETUP-DEPLOY.md).
