# 06 — Setup & Deploy

Instalasi untuk pengembangan lokal (Laragon/XAMPP) dan deploy produksi ke **Niagahoster**
(shared hosting cPanel + CloudLinux).

---

## A. Setup lokal (development)

### Prasyarat
- PHP 8.2+, Composer, MySQL (mis. lewat Laragon).

### Langkah

```bash
# 1. Dependensi
composer install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Edit .env — sesuaikan database
#    DB_DATABASE=solitnet_billing
#    DB_USERNAME=root
#    DB_PASSWORD=
#    APP_URL=http://solitnet-billing-laravel.test

# 4. Migrasi + seeder (buat tabel, role, admin default)
php artisan migrate --seed

# 5. Jalankan
php artisan serve      # atau pakai vhost Laragon
```

Akun default (`migrate --seed` membuat keduanya + paket Bronze/Silver/Gold/Platinum):
- Admin ISP (Tenant #1): `admin@solitnet.local` / `password` → panel ISP
- Super Admin (platform): `superadmin@solitnet.local` / `password` → `/platform`

### (Opsional) impor data dari sistem lama
```bash
php artisan solitnet:import-legacy            # router dari config.php lama
php artisan solitnet:import-legacy --with-data # + payment_* dari DB lama (butuh koneksi legacy)
```

### Mode demo tanpa router (Fake driver)

Untuk mencoba/melihat seluruh UI **tanpa MikroTik asli**, aktifkan fake driver di `.env`:
```ini
MIKROTIK_FAKE=true
```
Lalu `php artisan config:clear`. Semua layar (PPPoE, Hotspot, Voucher, Dashboard, Reports, DHCP,
Traffic) akan tampil dengan **data contoh** dari `App\Services\FakeRouterOsService`. Jika belum ada
router di database, sistem memakai router sintetis "Demo (Fake)" otomatis.

> Fake driver **tidak** mengubah apa pun secara nyata (tombol tambah/edit/hapus = no-op sukses).
> Untuk verifikasi perilaku RouterOS sebenarnya, pakai CHR VM. Set `MIKROTIK_FAKE=false`
> (atau hapus) di produksi.

---

## B. Deploy ke Niagahoster (cPanel)

Niagahoster memakai **cPanel di atas CloudLinux**. Beberapa kekhasan yang harus dipahami:
- Nama database & user **otomatis diberi prefix** username cPanel, mis. `u1234567_solitnet`.
- Document root subdomain **bisa diatur** saat membuat subdomain → ini kunci agar `public/` jadi root.
- Versi PHP dipilih lewat **Select PHP Version** (bukan default sistem).
- **Composer/SSH/Terminal** tersedia di paket Bisnis ke atas. Di paket lebih rendah,
  pakai cara **build di lokal lalu upload** (Cara B2 di bawah).
- **SSL gratis** (Let's Encrypt) lewat menu SSL/TLS Status.

Masuk: **Member Area Niagahoster → Hosting → Kelola → cPanel**.

### Langkah 1 — Pilih versi PHP & ekstensi

cPanel → **Select PHP Version** (atau MultiPHP Manager):
- Set **PHP 8.2** (atau lebih baru).
- Aktifkan ekstensi: `bcmath`, `ctype`, `curl`, `fileinfo`, `gd`, `mbstring`, `openssl`,
  `pdo`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.

### Langkah 2 — Buat database MySQL

cPanel → **MySQL® Databases**:
1. Buat database **baru** khusus SolitNet, mis. `solitnet` → tersimpan sebagai `u1234567_solitnet`.
2. Buat user DB + password kuat → tersimpan sebagai `u1234567_solit`.
3. **Add user to database** → centang **ALL PRIVILEGES**.
4. Catat ketiganya; host = `localhost`.

> ⚠️ **JANGAN pakai database lama (Mikhmon) sebagai database aplikasi.** Jika `DB_DATABASE`
> diarahkan ke DB lama (mis. `u1234567_mikhmon`) lalu dijalankan `migrate` / `migrate:fresh`,
> data lama bisa **bentrok** ("table already exists") atau **terhapus permanen**. DB lama hanya
> dipakai sebagai **sumber baca** untuk import (lihat `LEGACY_DB_*` di Langkah 5 & bagian import).

### Langkah 3 — Buat subdomain dengan document root ke `public/`

cPanel → **Domains / Subdomains** → buat subdomain, mis. `app.domainanda.com`.
Saat membuat, **set Document Root** ke folder `public` aplikasi.

> ⚠️ **Niagahoster mengunci Document Root di dalam `public_html`.** Field Document Root
> punya prefix tetap `🏠/public_html/` dan tidak menerima `../`, jadi aplikasi **harus**
> diletakkan di dalam `public_html`. Letakkan app di
> `/home/u1234567/public_html/solitnet-billing-laravel`, lalu isi Document Root dengan:
> ```
> solitnet-billing-laravel/public
> ```
> sehingga hasil akhirnya `/home/u1234567/public_html/solitnet-billing-laravel/public`.

> Struktur akhir di server:
> ```
> /home/u1234567/public_html/solitnet-billing-laravel/         ← root app (artisan, .env, app/, dst)
> /home/u1234567/public_html/solitnet-billing-laravel/public/  ← document root subdomain
> ```

**Kesalahan umum:** mengakses lewat URL seperti `app.domainanda.com/public/...` atau lupa
menambah `/public` di Document Root → muncul **404**. URL yang benar cukup `https://app.domainanda.com/`
(tanpa embel-embel) setelah Document Root mengarah ke `.../public`.

#### Amankan file sensitif (wajib, karena app di dalam `public_html`)

Karena app berada di dalam `public_html`, file seperti `.env` (berisi password DB & API key
gateway) **berpotensi diakses lewat domain utama**, mis. `https://domainanda.com/solitnet-billing-laravel/.env`.
Buat `.htaccess` di **root app** untuk memblokir file diawali titik:
```bash
cat > ~/public_html/solitnet-billing-laravel/.htaccess << 'EOF'
# Blokir file diawali titik (.env, .git, dll). Aman untuk subdomain — halaman normal
# tidak diawali titik, jadi tetap dilayani.
<FilesMatch "^\.">
    Require all denied
</FilesMatch>
EOF
```
> ⚠️ **Jangan** pakai `Require all denied` tanpa `<FilesMatch>` di root app. Server Niagahoster
> memakai **LiteSpeed**, yang membaca `.htaccess` folder induk juga — deny-all menyeluruh akan
> ikut memblokir folder `public` dan membuat **seluruh subdomain 403 Forbidden**.

Verifikasi:
```bash
curl -I https://app.domainanda.com/                                  # harus 200/302
curl -I https://domainanda.com/solitnet-billing-laravel/.env         # harus 403
```

### Langkah 4 — Siapkan file aplikasi

Pilih salah satu cara:

**Cara B1 — ada Terminal/SSH (paket Bisnis ke atas):**
1. Upload semua file ke `~/public_html/solitnet-billing-laravel` (File Manager: zip → upload → Extract; atau FTP).
2. cPanel → **Terminal**:
   ```bash
   cd ~/public_html/solitnet-billing-laravel
   composer install --no-dev --optimize-autoloader
   ```

**Cara B2 — tanpa Terminal (paket lebih rendah):**
1. Di komputer lokal jalankan dulu: `composer install --no-dev --optimize-autoloader`.
2. Upload **seluruh folder termasuk `vendor/`** (kecuali `.git/`). Cara cepat: zip lokal →
   upload via File Manager → **Extract**.
3. Generate APP_KEY di lokal: `php artisan key:generate --show` → salin nilainya untuk `.env`.

### Langkah 5 — Konfigurasi `.env`

Lewat File Manager, salin `.env.production.example` menjadi `.env` lalu **Edit**:
```ini
APP_NAME="SolitNet Billing"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://app.domainanda.com
APP_KEY=base64:...        # dari key:generate (Terminal) atau --show (lokal)

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=u1234567_solitnet     # DB BARU SolitNet (bukan DB lama Mikhmon)
DB_USERNAME=u1234567_solit
DB_PASSWORD=passwordDB

# DB lama Mikhmon — hanya dibaca saat import (opsional). Kosongkan jika tak ada data lama.
LEGACY_DB_HOST=localhost
LEGACY_DB_DATABASE=u1234567_mikhmon
LEGACY_DB_USERNAME=u1234567_mikh
LEGACY_DB_PASSWORD=passwordDBlama

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database

BILLING_CRON_KEY=stringAcakPanjang
```

### Langkah 6 — Migrasi, seeder, cache

**Jika ada Terminal:**
```bash
php artisan key:generate          # jika belum diisi manual
php artisan migrate --force        # termasuk FK router_id + index performa terbaru
php artisan db:seed --force
php artisan optimize               # config + route + view cache
composer audit                     # pastikan tak ada CVE dependensi (jalankan rutin)
php artisan solitnet:deploy-check  # 20 cek harus lulus
```

**Jika tanpa Terminal:** pastikan `APP_KEY` sudah diisi (Langkah 4 B2), lalu buat tabel via
**phpMyAdmin** — impor file SQL dump yang Anda hasilkan di lokal:
```bash
# di lokal, hasilkan dump struktur+seed:
php artisan migrate --seed
mysqldump -u root solitnet_billing > solitnet.sql
```
cPanel → **phpMyAdmin** → pilih database → **Import** → unggah `solitnet.sql`.

> Catatan: upload **logo** disimpan ke `public/uploads/` (tanpa symlink) — jadi
> `php artisan storage:link` tidak wajib untuk fitur ini.
>
> ⚠️ Di Niagahoster fungsi **`exec()` dimatikan**, sehingga `php artisan storage:link` gagal
> dengan `Call to undefined function ... exec()`. Jika suatu saat butuh symlink storage, buat
> manual lewat Terminal (tanpa `exec()`):
> ```bash
> ln -s storage/app/public public/storage
> ```

### Langkah 7 — Aktifkan SSL (HTTPS)

cPanel → **SSL/TLS Status** → pilih subdomain → **Run AutoSSL**. Wajib karena `APP_URL`
dan webhook gateway harus `https://`.

### Langkah 8 — Pasang 2 Cron Job

cPanel → **Cron Jobs** → tambahkan dua entri (interval: Once Per Minute / `* * * * *`):
```
# Scheduler Laravel (menjalankan billing:check-expiry 07:00 + tenants:check-subscription 01:00)
* * * * * /usr/local/bin/php /home/u1234567/public_html/solitnet-billing-laravel/artisan schedule:run >> /dev/null 2>&1

# Queue worker (proses kirim WA dll, berhenti setelah 50 detik)
* * * * * /usr/local/bin/php /home/u1234567/public_html/solitnet-billing-laravel/artisan queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1
```
Ganti `u1234567` dengan home Anda. Path PHP di Niagahoster umumnya `/usr/local/bin/php`
(mengikuti versi di Select PHP Version). Jika ragu, cek di Terminal: `which php` (terkonfirmasi
`/usr/local/bin/php` → PHP 8.2.x), atau gunakan path versi spesifik seperti `/usr/local/bin/ea-php82`.

> Jika sebelumnya ada cron sistem lama (mis. `curl ... /api/check_expiry.php?cron_key=...`),
> **hapus** setelah SolitNet berjalan penuh agar tidak ada dua sistem billing jalan bersamaan.

### Langkah 9 — Login & amankan

1. Buka `https://app.domainanda.com` → login `admin@solitnet.local` / `password`.
2. **Segera ganti password & email** (menu Profil & Password) — untuk akun **admin ISP DAN
   super_admin** (`superadmin@solitnet.local`). Password seed default `password` **tidak boleh
   dibiarkan** di produksi (login publik, walau sudah di-rate-limit `throttle:5,1`).

### Langkah 10 — Daftarkan webhook gateway

Di dashboard masing-masing gateway, set URL callback ke:
```
https://app.domainanda.com/webhook/midtrans
https://app.domainanda.com/webhook/xendit
https://app.domainanda.com/webhook/tripay
```

### (Opsional) impor data dari sistem lama
Lewat Terminal: `php artisan solitnet:import-legacy --with-data` (lihat bagian A & DEPLOY-CPANEL.md).

---

### Memakai domain utama (tanpa subdomain)

Jika ingin aplikasi di `https://domainanda.com` langsung (bukan subdomain), document root utama
Niagahoster terkunci di `public_html` dan tidak bisa dipindah. Solusinya:
1. Letakkan **isi** folder `public/` aplikasi ke dalam `public_html/`.
2. Letakkan sisa folder aplikasi satu tingkat di atas, mis. `/home/u1234567/solitnet-app/`.
3. Edit `public_html/index.php` → arahkan dua baris `require` ke lokasi baru:
   ```php
   require __DIR__.'/../solitnet-app/vendor/autoload.php';
   $app = require_once __DIR__.'/../solitnet-app/bootstrap/app.php';
   ```
**Cara subdomain (Langkah 3) jauh lebih sederhana dan direkomendasikan.**

---

### Mode SaaS multi-tenant (opsional)

Tidak ada langkah deploy tambahan — multi-tenant aktif otomatis. Yang perlu diperhatikan:
- `migrate --seed` membuat **Tenant #1 (SolitNet)**, paket Bronze/Silver/Gold/Platinum, dan akun
  **super_admin** (`superadmin@solitnet.local`).
- Setelah deploy, login super_admin → `/platform` untuk kelola tenant & paket. Lihat
  [08 — Panduan Super Admin](08-PANDUAN-SUPER-ADMIN.md).
- Untuk menagih ISP via gateway, isi kredensial gateway pada **Tenant #1** (login admin Tenant #1
  → Pengaturan Sistem). Itu menjadi akun gateway platform.
- Cron `tenants:check-subscription` (auto via `schedule:run`) men-suspend tenant kadaluarsa.
- Hanya untuk satu ISP? Tidak perlu lakukan apa-apa — pakai Tenant #1 seperti biasa.

---

## C. Pemeliharaan

Jalankan lewat cPanel → **Terminal** (di folder `~/public_html/solitnet-billing-laravel`):

| Tugas | Perintah |
|---|---|
| Cek expiry manual | `php artisan billing:check-expiry` |
| Bersihkan semua cache | `php artisan optimize:clear` |
| Re-cache setelah ubah `.env` | `php artisan optimize` |
| Lihat log | `tail -f storage/logs/laravel.log` |
| Cek kesiapan deploy | `php artisan solitnet:deploy-check` |
| Cek CVE dependensi | `composer audit` |
| Jalankan test suite | `php artisan test` |

> **Penting:** setiap kali mengubah `.env` atau menambah rute/view, jalankan `php artisan optimize`
> (atau `optimize:clear` lalu `optimize`). Tanpa Terminal, hapus manual file di `bootstrap/cache/`
> (`config.php`, `routes-*.php`) lewat File Manager agar perubahan `.env` terbaca.

---

## D. Setup sisi MikroTik (agar fitur berjalan)

Panel hanya mengendalikan router; konfigurasi berikut dilakukan **di MikroTik**:

1. **Aktifkan API service**: `/ip service` → enable `api` (port 8728), batasi IP bila perlu.
2. **User API** dengan hak cukup (read/write untuk hotspot, ppp, system).
3. **Hotspot server** aktif di interface WiFi (untuk voucher).
4. **Halaman login hotspot** (`login.html`) — boleh dikustom dengan logo/branding.
5. **Profil isolir** (mis. `isolir`) yang sesuai dengan setting "Profile Isolir" di panel.

---

## E. Cutover dari sistem lama

Setelah terverifikasi jalan di subdomain (`app.domainanda.com`):
1. Arahkan domain utama ke aplikasi ini — paling mudah tetap pakai subdomain, atau ikuti
   bagian **"Memakai domain utama"** di atas (memindah isi `public/` ke `public_html`).
2. Arsipkan folder app lama (`solitnetbilling.putrateknologiindonesia.com/`).
3. Aplikasi lama tidak lagi diperlukan.

> Selama transisi, app lama dan baru bisa berjalan bersamaan (app lama di domain utama,
> app baru di subdomain) sampai Anda yakin semua fitur berfungsi.
