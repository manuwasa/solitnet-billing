# 04 — Panduan Pelanggan

Untuk **pelanggan internet** dari sebuah ISP. Pelanggan tidak mengakses panel admin. Ada dua jenis
pelanggan: **PPPoE** (langganan bulanan) dan **Hotspot** (voucher).

> Pada mode SaaS, setiap ISP terpisah — Anda berinteraksi hanya dengan layanan ISP Anda
> (cek tagihan, portal, voucher milik ISP tersebut). Pengalaman di bawah sama untuk semua ISP.
>
> **Penting:** gunakan link yang **diberikan oleh ISP Anda** (mengandung `?t=<slug-isp>`), bukan
> URL polos — agar data yang muncul benar milik ISP Anda. Mis. `…/cek-tagihan?t=kota-a`. ISP Anda
> bisa menyalin link & QR ini dari panel mereka.

---

## A. Pelanggan Voucher (Hotspot)

### Cara login internet

Login voucher **TIDAK lewat panel ini** — tapi di **halaman captive portal MikroTik** yang
muncul otomatis saat Anda connect ke WiFi.

```
1. Connect ke WiFi hotspot (mis. "Hotspot-SolitNet")
2. Halaman login muncul otomatis di HP/laptop
   (jika tidak, buka browser ke alamat mana saja atau http://ip-router)
3. Masukkan kode voucher
4. Internet aktif
```

> Halaman login itu disediakan oleh **router MikroTik**, bukan aplikasi billing.

### Cek sisa kuota / masa aktif voucher

Buka **`/status-voucher`** (link tersedia di halaman login panel). Masukkan kode voucher,
akan tampil: profil, masa berlaku, waktu/data terpakai, status online.

---

## B. Pelanggan PPPoE (langganan bulanan)

### Cek tagihan

Buka **`/cek-tagihan`** (link "Cek Tagihan" ada di halaman login panel). Masukkan username
atau nomor HP → tampil nominal tagihan & tombol bayar.

### Membayar

1. Klik tombol bayar (atau buka link yang dikirim ISP Anda).
2. Tergantung ISP, ada dua kemungkinan:
   - **Bayar online** — pilih QRIS / Virtual Account / e-wallet (jika ISP pakai payment gateway).
     Setelah bayar, koneksi **otomatis aktif kembali**.
   - **Transfer manual** — halaman menampilkan **info rekening** ISP. Transfer sesuai nominal,
     lalu konfirmasi ke ISP. Petugas mengaktifkan layanan setelah verifikasi.

### Portal pelanggan (opsional)

Buka **`/pelanggan/login`**. Masuk dengan **username atau nomor HP** (tanpa password). Di portal
Anda bisa melihat:
- Paket & tanggal kedaluwarsa langganan
- Sisa hari aktif
- Riwayat pembayaran
- Tiket dukungan Anda

### Notifikasi WhatsApp

Anda otomatis menerima WA:
- **Pengingat** beberapa hari sebelum jatuh tempo (berisi link bayar).
- **Konfirmasi** setelah pembayaran berhasil.

---

## C. Butuh bantuan?

Buka tiket dukungan di **`/tiket/buka`** — isi nama, kontak, dan keluhan. Admin akan membalas
dan Anda bisa memantau statusnya di portal pelanggan.
