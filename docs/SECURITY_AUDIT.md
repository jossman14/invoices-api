# Ringkasan audit keamanan

Tanggal: 30 Desember 2026. Cakupan: seluruh kode aplikasi, konfigurasi, dependensi Composer, dan riwayat git.
Cara: tinjauan manual seluruh berkas sumber, gitleaks, semgrep, osv-scanner, `composer audit`, dan uji lokal.
Tidak ada server produksi yang diuji. Rincian teknis temuan sengaja tidak dimuat di sini.

## Sebelum dan sesudah

| Pemeriksaan | Sebelum | Sesudah |
|-|-|-|
| `composer audit` | 130 advisory pada 19 paket (Laravel 8, sudah lewat masa dukungan) | 0 |
| osv-scanner | advisory terbuka pada dependensi | 0 (108 paket) |
| semgrep | 2 (keduanya bukan celah: hash contoh di factory, router server pengembangan) | 0 |
| gitleaks (seluruh riwayat) | 0 | 0 |

## Temuan

| Tingkat | Temuan | Status | Tes regresi |
|-|-|-|-|
| Critical | Unggahan tanda tangan menerima berkas jenis apa pun | Diperbaiki: hanya PNG/JPG menurut isi, maksimal 2 MB, nama acak | `InvoiceTest::test_signature_*` |
| High | Semua endpoint, termasuk ubah dan hapus, terbuka tanpa autentikasi | Diperbaiki: token Sanctum dengan masa berlaku | `AuthTest` |
| High | Kerangka dan dependensi usang dengan advisory terbuka | Diperbaiki: Laravel 13 | `composer audit` |
| Medium | Galat internal ikut terkirim ke klien; contoh `.env` mengaktifkan debug | Diperbaiki | `InvoiceTest::test_missing_invoice_*` |
| Medium | Tanpa validasi: data keuangan salah atau setengah tersimpan | Diperbaiki: Form Request, transaksi, total dihitung server, nomor unik | `InvoiceTest`, `LineItemTest`, `InvoiceStatusTest` |
| Low | Data milik invoice yang sudah dihapus masih terbaca | Diperbaiki | `LineItemTest`, `InvoiceStatusTest` |
| Low | Halaman dokumentasi otomatis terbuka pada pemasangan pengembangan | Dihapus | |

Tidak ada temuan Critical atau High terkonfirmasi yang tersisa.

## Risiko tersisa

- Tidak ada peran atau pemilik data: setiap token berakses penuh. Cocok hanya untuk satu organisasi.
- Berkas tanda tangan berada di disk publik; siapa pun yang mengetahui URL acaknya dapat mengunduhnya.
- Permintaan tanpa token ditolak sebelum pembatas laju; batasi di reverse proxy bila perlu.
- CORS mengizinkan semua origin. Autentikasi memakai header, bukan cookie.
- Konfigurasi server (HTTPS, document root `public/`, tidak menjalankan PHP di `public/storage`) di luar repo ini.

## Tindakan untuk pemasangan lama

- Perbarui ke versi ini, lalu periksa `storage/app/public/images/signature` dan hapus berkas yang bukan gambar.
- Bila pemasangan lama pernah bisa diakses dari internet, anggap datanya mungkin sudah dibaca atau diubah:
  periksa catatan server, ganti `APP_KEY` dan kredensial database.
