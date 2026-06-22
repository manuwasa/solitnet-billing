# 02 — Panduan Admin

Untuk **pemilik / admin ISP**. Admin punya akses penuh ke semua fitur **milik ISP-nya sendiri**.

> **Konteks multi-tenant:** jika sistem dijalankan sebagai SaaS, setiap ISP adalah satu *tenant*
> yang terisolasi — Anda hanya melihat data ISP Anda. Pengelolaan platform (paket, tenant lain)
> dilakukan **super admin SolitNet**, bukan Anda. Lihat [08 — Panduan Super Admin](08-PANDUAN-SUPER-ADMIN.md).
> Jika sistem hanya untuk satu ISP, abaikan hal ini — Anda adalah Tenant #1 tanpa batasan.

---

## 0. Mulai sebagai ISP baru (jika SaaS)

Jika Anda mendaftar sendiri di `/daftar`: pilih paket → isi data → langsung masuk panel dengan
**masa trial 14 hari**. Setelah trial/masa langganan habis, panel terkunci sampai tagihan dibayar
(lihat bagian **Langganan & Tagihan** di bawah).

---

## 1. Login pertama kali

1. Buka URL panel → halaman login.
2. Masuk dengan kredensial default: `admin@solitnet.local` / `password`.
3. **Segera ganti password & email** lewat menu **Profil & Password** (klik nama Anda di kanan atas).

---

## 2. Pengaturan awal (wajib)

Buka **Sistem → Pengaturan Sistem**. Isi bagian-bagian berikut:

### Informasi ISP
Nama ISP, telepon/WA bisnis, email, alamat. Dipakai di voucher & halaman publik.

### Logo
Unggah logo (PNG/JPG, maks 1MB). Tampil di voucher cetak & halaman status voucher.

### Kustomisasi Voucher
- **Judul Voucher** — teks header voucher (kosong = pakai Nama ISP).
- **Catatan Kaki** — mis. "Hubungi 08xx jika bermasalah".
- **Mata Uang** — default `Rp`.
- **Tampilkan harga di voucher** — centang/hapus.

### Payment Gateway (opsional)
Pilih gateway default, isi kredensial Midtrans / Xendit / Tripay sesuai yang dipakai.
Centang **Production** jika sudah memakai key live (jangan dicentang saat masih sandbox).
URL webhook yang harus didaftarkan ke gateway tertera di bagian bawah halaman.
**Boleh dikosongkan** — kalau tidak diisi, pelanggan tidak melihat opsi bayar online (pakai
Transfer Manual di bawah).

### Transfer Manual (tanpa gateway)
Centang **Aktifkan pembayaran transfer manual** dan isi **Info Rekening / Instruksi Transfer**
(mis. "Transfer BCA 12345 a.n. ISP Anda, konfirmasi via WA 08xx"). Info ini muncul di halaman
bayar pelanggan. Cocok bila ISP **tidak memakai payment gateway**. Setelah pelanggan transfer,
admin klik **Konfirmasi Bayar** (ikon 💰) di **Data Pelanggan** → layanan aktif & tercatat lunas
(masuk laporan keuangan). Tidak butuh gateway maupun Wablas.

### WhatsApp (Wablas) — opsional
Isi Token & Domain Wablas. Edit template pesan pengingat & sukses (variabel tersedia di placeholder).
Gunakan tombol **Tes Kirim WhatsApp** untuk memastikan konfigurasi benar sebelum produksi.
**Boleh dikosongkan** — tanpa Wablas, kirim link tetap bisa manual (tombol **Link Bayar** → salin
atau "Kirim via WhatsApp Saya"/wa.me), dan pelanggan bisa cek tagihan sendiri.

### Sistem
- **Ingatkan H- (hari)** — berapa hari sebelum expired kirim pengingat.
- **Profile Isolir** — nama profil isolir default di MikroTik.
- **App URL** — URL panel (untuk link bayar di WA).

> Cron cek-expiry **tidak diatur di sini** — berjalan terpusat oleh sistem (operator hosting).

---

## 3. Tambah router MikroTik

**Sistem → Router → Tambah Router**. Isi:
- Nama sesi (label)
- Host/IP & port API (default 8728)
- User & password API MikroTik

Pastikan **API service aktif** di MikroTik (`/ip service` → `api`). Klik **Tes Koneksi** untuk
verifikasi. Router aktif dipilih lewat dropdown di kanan atas panel.

> Reboot/Shutdown router juga tersedia di daftar Router (hati-hati, ada konfirmasi).

---

## 4. Manajemen User (admin & operator)

**Sistem → Manajemen User** (hanya admin yang melihat menu ini).
- Tambah akun admin atau operator.
- Edit nama/email/password/role.
- Operator tidak bisa mengelola user, CRUD router, atau ubah pengaturan sistem.
- Anda tidak bisa menghapus atau mengubah role akun yang sedang login.

---

## 5. Tugas rutin admin

| Tugas | Lokasi |
|---|---|
| Tambah/isolir/aktifkan pelanggan | Billing → Data Pelanggan |
| Generate voucher hotspot | Voucher → Generate Voucher |
| Cetak ulang voucher | Voucher → Cetak Ulang Voucher |
| Lihat laporan penjualan/keuangan | Voucher & Laporan |
| Pantau tiket pelanggan | Tiket Dukungan |
| Kelola stok barang | Inventaris |
| Salin link publik untuk pelanggan | Link Pelanggan (sidebar → Portal) |
| Kelola tagihan pelanggan | Billing → Data Pelanggan |

> Cek expiry manual ada di panel **Super Admin** (terpusat), bukan di sini.

---

## 6. Billing pelanggan (PPPoE)

**Billing → Data Pelanggan**, tombol per pelanggan:
- ✏️ **Edit** — isi nomor HP, nominal tagihan, profil aktif, profil isolir.
- ▶️ **Aktifkan** — set profil ke aktif + reset scheduler (+ WA sukses bila Wablas ada).
- ⏸️ **Isolir** — set profil ke isolir + putus sesi.
- 🔗 **Link Bayar** (manual) — buat link pembayaran → **salin** atau **kirim via WhatsApp Anda**
  (wa.me). Tanpa Wablas.
- 💰 **Konfirmasi Bayar** — setelah pelanggan transfer manual: tandai **lunas** + aktifkan layanan
  + catat ke laporan keuangan. Tanpa gateway/Wablas.
- 💬 **WA (Wablas)** — kirim link otomatis via Wablas (hanya jika Wablas dikonfigurasi).

Aktivasi & isolir otomatis berjalan lewat cron harian; tombol di atas untuk tindakan manual.

---

## 7. Langganan & Tagihan (jika SaaS)

Klik nama Anda (kanan atas) → **Langganan & Tagihan** (`/langganan/tagihan`):
- Lihat paket, status, dan masa aktif langganan Anda ke SolitNet.
- Tagihan yang belum dibayar bisa dibayar via tombol **Bayar Online** (QRIS/VA/e-wallet) —
  langganan otomatis aktif lagi setelah bayar; atau bayar manual sesuai arahan SolitNet.

Jika langganan habis, panel terkunci dan diarahkan ke halaman ini sampai tagihan lunas.

### Batas paket
Paket Anda membatasi jumlah **router** & **pelanggan**, serta fitur yang tersedia. Jika menu
tertentu (mis. Voucher, Tiket, Inventaris) tidak muncul, atau muncul pesan "Batas paket…" saat
menambah router/pelanggan, artinya paket Anda belum mencakupnya — hubungi SolitNet untuk upgrade.

---

## 8. Keamanan

- Ganti password default segera — **akun admin ISP dan super_admin** (`superadmin@solitnet.local`).
- Jangan centang "Production" gateway sampai benar-benar siap.
- Batasi akun admin; beri staf akun **operator** saja.
- Login & halaman publik (cek-tagihan/portal) sudah **dibatasi rate** (anti coba-coba password).
- Kredensial gateway/Wablas **disimpan terenkripsi**; webhook gateway memverifikasi tanda tangan
  **dan jumlah bayar** sebelum mengaktifkan layanan (anti pembayaran palsu / kurang bayar).
