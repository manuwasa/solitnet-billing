# 08 — Panduan Super Admin (Platform)

Untuk **pengelola platform SolitNet** — pihak yang menjual/menyewakan panel ini ke banyak ISP
(tenant). Super admin beroperasi di level platform, **di atas** semua tenant, dan melihat lintas
semua ISP.

> Hanya relevan jika Anda menjalankan SolitNet sebagai **SaaS** (melayani banyak ISP). Jika hanya
> untuk satu ISP sendiri, abaikan dokumen ini dan pakai [02 — Panduan Admin](02-PANDUAN-ADMIN.md).

---

## 1. Masuk ke Platform

1. Buka `/login`.
2. Masuk dengan akun super admin default: `superadmin@solitnet.local` / `password`.
3. Otomatis diarahkan ke panel **Platform** (`/platform`, tema ungu).
4. **Ganti password** segera (menu akun) — akun ini mengontrol seluruh platform.

Super admin **tidak** punya `tenant_id`, sehingga tidak terbatas isolasi data; ia melihat dan
mengelola semua tenant.

---

## 2. Kelola Paket (`/platform/plans`)

Paket menentukan batas & fitur tiap ISP.

| Field | Arti |
|---|---|
| Harga + periode | Tarif langganan (bulanan/tahunan) |
| Max Router | Batas jumlah router; kosong = tanpa batas |
| Max Pelanggan | Batas pelanggan billing; kosong = tanpa batas |
| Fitur | Centang modul yang aktif: WA, gateway, voucher, tiket, inventaris, API, dll |
| Aktif | Hanya paket aktif yang bisa dipilih saat daftar/buat tenant |

Bawaan: **Bronze / Silver / Gold / Platinum** (sudah di-seed). Bebas tambah/ubah.

---

## 3. Kelola Tenant/ISP (`/platform/tenants`)

### Tambah tenant baru
**Tambah Tenant** → isi nama ISP, pilih paket, status, masa aktif, **email + password admin
pertama**. Sistem otomatis membuat:
- 1 baris tenant
- 1 akun **admin** untuk ISP itu (terikat `tenant_id`, role admin)

ISP langsung bisa login pakai akun itu dan mengelola panelnya sendiri (terisolasi).

### Status tenant
- **trial** — masa coba (punya `trial_ends_at`)
- **active** — berlangganan aktif (punya `active_until`)
- **suspended** — diblokir; staf ISP tidak bisa masuk panel

Tombol **Suspend / Aktifkan** ada di daftar tenant & halaman detail.

### Slug tenant (untuk link publik)
Di form edit tenant ada field **Slug** (mis. `kota-a`). Slug ini dipakai di link pelanggan
(`?t=kota-a`) pada Cek Tagihan / Status Voucher / Buka Tiket. Harus unik antar tenant; ubah agar
rapi & mudah diingat. Admin ISP melihat link siap-salin di menu **Link Pelanggan** panel mereka.

### Detail tenant
Klik nama tenant → lihat jumlah user/router/pelanggan, daftar user, dan **tagihan langganan**.

### Hapus tenant
Hanya boleh jika tenant **tanpa data** (router/user). Tenant utama (`solitnet`) tidak bisa dihapus.
Untuk ISP yang berhenti, gunakan **Suspend**, jangan hapus.

---

## 4. Tagihan & Pembayaran Langganan ISP

Dua cara menagih ISP — keduanya tersedia:

### A. Manual (transfer)
Di halaman detail tenant → **Buat Invoice** (jumlah default = harga paket, periode otomatis).
Saat ISP transfer, klik **Tandai Lunas** → langganan tenant otomatis diperpanjang & status `active`.

### B. Online (payment gateway)
ISP membuka **Langganan & Tagihan** di panel mereka → **Bayar Online** → membayar via gateway
(QRIS/VA/e-wallet). Webhook otomatis menandai lunas & memperpanjang langganan — tanpa intervensi
super admin.

> Gateway yang dipakai untuk menagih ISP = **akun gateway SolitNet sendiri** (konfigurasi gateway
> pada Tenant #1 / SolitNet di Pengaturan Sistem). Order langganan diberi awalan `SUBINV-` agar
> webhook membedakannya dari pembayaran pelanggan biasa.

---

## 5. Siklus Langganan Otomatis

```
Tenant aktif → active_until lewat
   ↓ cron harian (tenants:check-subscription, 01:00)
status = suspended → staf ISP diblok (halaman "Langganan Tidak Aktif")
   ↓ ISP bayar (manual/online)
active_until diperpanjang + status active → ISP bisa masuk lagi
```

Cron ini berjalan otomatis lewat `schedule:run` (lihat [06 — Setup & Deploy](06-SETUP-DEPLOY.md));
tidak perlu cron tambahan.

---

## 6. Registrasi Mandiri ISP

Calon ISP bisa mendaftar sendiri di **`/daftar`** (tertaut dari halaman login): pilih paket → isi
data → langsung dapat **trial 14 hari** & otomatis login. Tidak butuh persetujuan super admin untuk
mulai trial; setelah trial habis, mereka harus membayar (lihat bagian 4).

---

## 7. Ringkasan Tanggung Jawab

| Super Admin (platform) | Admin ISP (tenant) |
|---|---|
| Kelola paket & tenant | Kelola router, pelanggan, voucher, dll milik ISP-nya |
| Tagih & konfirmasi langganan ISP | Bayar langganan ke SolitNet |
| Suspend/aktifkan ISP | Tidak bisa lihat ISP lain |
| Lihat statistik semua tenant | Lihat data sendiri saja |

Untuk operasional harian sebuah ISP, lihat [02 — Panduan Admin](02-PANDUAN-ADMIN.md).
