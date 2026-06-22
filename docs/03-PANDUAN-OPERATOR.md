# 03 — Panduan Operator

Untuk **staf operasional**. Operator menangani tugas harian tapi **tidak bisa** mengubah
konfigurasi sistem.

---

## Yang BISA dilakukan operator

- Login di `/login` dengan akun yang dibuatkan admin.
- Kelola **PPPoE**: tambah/edit/hapus secret, enable/disable, putus sesi aktif.
- Kelola **Hotspot**: tambah/edit/hapus user, generate voucher, hapus by comment, hapus
  kadaluarsa, export.
- **Voucher**: generate, cetak, cetak ulang, pakai Quick Print.
- **Billing → Data Pelanggan**: aktifkan, isolir, kirim link bayar.
- Lihat **Laporan** (penjualan, user log, resume, keuangan).
- **Router**: lihat daftar, pilih router aktif, tes koneksi, reboot/shutdown.
- **Tiket** & **Inventaris**: lihat & kelola.
- **Link Pelanggan** (sidebar → Portal): salin link cek-tagihan/status-voucher/tiket + QR untuk dibagikan.
- Ganti password sendiri lewat **Profil & Password**.

---

## Yang TIDAK BISA dilakukan operator

| Dilarang | Alasan |
|---|---|
| Manajemen User | Hanya admin boleh tambah/hapus akun |
| Tambah/edit/hapus Router | Hanya admin (data koneksi sensitif) |
| Pengaturan Sistem (gateway, WA, logo, dll) | Hanya admin |

Menu-menu di atas **tidak muncul** di sidebar operator. Jika mencoba akses URL-nya langsung,
sistem menolak (error 403).

---

## Alur kerja harian umum

### Menambah pelanggan PPPoE baru
1. **PPPoE → Secrets → Tambah** — buat secret (username, password, profil).
2. **Billing → Data Pelanggan → Edit** — isi HP, nominal, profil aktif & isolir.

### Menjual voucher hotspot
1. **Voucher → Generate Voucher** — pilih profil, jumlah, klik Generate.
   (atau klik salah satu **Quick Print** untuk preset cepat)
2. Halaman cetak terbuka otomatis → cetak (A4 / kecil / thermal).

### Mengaktifkan pelanggan yang sudah bayar (manual)
1. **Billing → Data Pelanggan** → cari pelanggan.
2. Klik **Aktifkan** (profil kembali normal + WA sukss terkirim).

### Menangani komplain
1. **Tiket Dukungan** → buka tiket → balas.
2. Ubah status (open → in progress → closed) sesuai penanganan.

---

## Tips

- Pastikan **router aktif** yang benar terpilih di dropdown kanan atas sebelum mengelola
  PPPoE/Hotspot — semua aksi berlaku pada router yang sedang dipilih.
- Jika muncul banner "Router tidak terhubung", hubungi admin (cek koneksi/kredensial router).
- **Menu bisa berbeda antar ISP.** Beberapa menu (Voucher, Tiket, Inventaris) hanya muncul jika
  paket langganan ISP mencakupnya. Begitu pula batas jumlah router/pelanggan. Jika butuh fitur
  yang tidak ada, sampaikan ke admin/pemilik untuk upgrade paket.
- Jika seluruh panel terkunci ke halaman "Langganan Tidak Aktif", berarti langganan ISP ke
  SolitNet habis — hubungi admin/pemilik untuk pembayaran.
