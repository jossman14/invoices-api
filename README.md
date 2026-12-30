# Invoices API

REST API faktur berbasis Laravel 13: invoice beserta baris pekerjaan (`work_services`), termin
pembayaran (`payment_services`), dan catatan status pembayaran (`invoice_status`). Tidak ada antarmuka web.

Spesifikasi lengkap: [`docs/openapi.yaml`](docs/openapi.yaml).

## Kebutuhan

- PHP 8.3 atau lebih baru dengan ekstensi `pdo_sqlite` atau `pdo_mysql`
- Composer 2

## Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # lewati bila memakai MySQL
php artisan migrate
php artisan storage:link            # agar berkas tanda tangan bisa diakses lewat /storage
php artisan api:token saya@example.com
php artisan serve                   # http://localhost:8000
```

Data contoh untuk pengembangan lokal: `php artisan db:seed`.

Di server, arahkan document root ke `public/`, biarkan `APP_DEBUG=false`, dan jangan izinkan
PHP dijalankan dari dalam `public/storage`.

### Variabel lingkungan

| Variabel | Kegunaan | Bawaan |
|-|-|-|
| `APP_KEY` | Kunci aplikasi (`php artisan key:generate`) | kosong |
| `APP_DEBUG` | Detail galat di respons; jangan aktifkan di server | `false` |
| `APP_URL` | URL publik aplikasi | `http://localhost` |
| `DB_CONNECTION` | `sqlite` atau `mysql`; MySQL juga butuh `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `sqlite` |
| `CACHE_STORE` | Dipakai pembatas laju permintaan | `file` |

## Autentikasi

Semua endpoint `/api/*` memerlukan token:

```bash
curl -H "Authorization: Bearer $TOKEN" http://localhost:8000/api/invoice
```

```bash
php artisan api:token email@example.com --name=kasir --days=90   # --days=0: tanpa batas; bawaan 365
php artisan api:token:revoke email@example.com                   # cabut semua token milik email itu
```

Token hanya ditampilkan sekali. Tidak ada akun, sandi, atau token bawaan, dan tidak ada login.
Semua token mempunyai akses penuh ke semua data: API ini dibuat untuk satu organisasi.

## Endpoint

| Metode | Jalur | Keterangan |
|-|-|-|
| GET, POST | `/api/invoice` | Daftar; buat invoice beserta baris dan termin |
| GET, PUT, PATCH, DELETE | `/api/invoice/{id}` | Detail; ubah; hapus (soft delete) |
| GET, POST | `/api/invoice_status` | Rekap per invoice; catat status |
| GET | `/api/invoice_status/{idInvoice}` | Rekap satu invoice |
| PUT, PATCH, DELETE | `/api/invoice_status/{idStatus}` | Ubah atau hapus catatan |
| GET, POST | `/api/work_services` | Daftar; tambah baris pekerjaan |
| GET | `/api/work_services/{nomorInvoice}` | Baris pertama milik nomor invoice itu |
| PUT, PATCH, DELETE | `/api/work_services/{id}` | Ubah atau hapus baris |
| GET, POST | `/api/payment_services` | Daftar; tambah termin |
| GET | `/api/payment_services/{nomorInvoice}` | Termin pertama milik nomor invoice itu |
| PUT, PATCH, DELETE | `/api/payment_services/{id}` | Ubah atau hapus termin |

Aturan data:

- Nominal dalam rupiah berupa bilangan bulat. `total` baris pekerjaan dihitung server dari `amount * unit_price`.
- `invoice_number` unik dan tidak bisa dipakai ulang setelah invoice dihapus.
- Tanggal berformat `YYYY-MM-DD`; `expire_date` tidak boleh sebelum `date`.
- `signature` opsional: berkas PNG atau JPG maksimal 2 MB (`multipart/form-data`). Untuk mengganti lewat
  unggahan, kirim `POST` dengan field `_method=PUT`.
- Daftar dipaginasi: `?page=` dan `?per_page=` (bawaan 50, maksimal 100). Badan respons tetap larik polos;
  jumlah data ada di header `X-Total-Count` dan tautan halaman di header `Link`.
- Batas 60 permintaan per menit per pemilik token.
- `total_paid` dan `total_unpaid` adalah jumlah semua catatan status; MySQL mengirimnya sebagai teks.

Contoh membuat invoice:

```bash
curl -X POST http://localhost:8000/api/invoice \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"customer":"PT Contoh","address":"Jl. Contoh 1","invoice_number":"INV-001",
       "date":"2026-01-05","expire_date":"2026-02-05",
       "description":["Desain"],"amount":[2],"unit":["hari"],"unit_price":[750000],
       "payment":["DP"],"due_date":["2026-01-10"],"invoice_portion":[50],"payment_amount":[750000]}'
```

## Meningkatkan dari versi Laravel 8

Versi ini mengubah kontrak. Sebelum memasang:

1. Cadangkan database dan folder `storage/`.
2. Sesuaikan `.env`: `APP_DEBUG=false`. `CACHE_DRIVER` lama masih dibaca.
3. `composer install --no-dev`, lalu `php artisan migrate`. Bila sudah ada `invoice_number` ganda,
   migrasi berhenti dan menyebutkannya; perbaiki datanya lalu ulangi. Migrasi tidak mengubah isi data.
4. Buat token untuk setiap klien dan kirim header `Authorization`.
5. Periksa `storage/app/public/images/signature` dan hapus berkas yang bukan gambar tanda tangan.

Perubahan yang terlihat oleh klien:

| Sebelumnya | Sekarang |
|-|-|
| Tanpa autentikasi | 401 tanpa token |
| Daftar mengirim semua data | 50 per halaman |
| Data tidak ada: 500 atau 200 kosong; hapus data tidak ada: 200 | 404 `{"message":"Resource not found."}` |
| Data salah: 500 atau tersimpan dengan nilai kosong/nol | 422 dengan daftar galat |
| `total` diambil dari klien | Dihitung server |
| `PUT` sebagian mengosongkan field lain | `PUT` wajib lengkap; pakai `PATCH` untuk sebagian |
| `last_status` berisi semua kombinasi yang pernah ada | Hanya catatan terbaru per invoice |
| `GET .../create` dan `.../edit` (kosong) | 404 |
| `GET /api/work_services`, `/api/payment_services` kosong | Daftar berpaginasi |
| Halaman `/` bawaan Laravel | JSON singkat |
| `/request-docs` dan `/sanctum/csrf-cookie` | Dihapus; lihat `docs/openapi.yaml` |

## Pengujian

```bash
php vendor/bin/phpunit      # memakai SQLite di memori
php vendor/bin/pint --test  # gaya kode
```

Untuk menguji di MySQL, atur `DB_CONNECTION=mysql` beserta `DB_*` ke database **khusus uji** (tes menghapus
seluruh isinya).

## Susunan kode

```
routes/api.php              rute, semuanya di balik auth:sanctum
routes/console.php          perintah api:token
app/Http/Requests/          validasi per resource dan paginasi
app/Http/Controllers/       satu controller per resource
app/Models/                 Invoices beserta relasi WorkServices, PaymentServices, InvoiceStatus
database/migrations/        skema lama ditambah migrasi 2026 (indeks, BIGINT, nomor unik)
bootstrap/app.php           routing, middleware, bentuk galat JSON
```

Catatan lain: [audit keamanan](docs/SECURITY_AUDIT.md), [riset pembanding](docs/RESEARCH.md).
