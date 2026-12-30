# Riset repo pembanding

Data diambil lewat GitHub API pada 30 Desember 2026: 36 repo, masing-masing dengan berkas yang benar-benar dibaca. Tidak ada kode yang disalin dari repo mana pun.

## Penomoran dan model invoice

| Repo | Lisensi | Temuan | Keputusan |
|-|-|-|-|
| [InvoiceShelf/InvoiceShelf](https://github.com/InvoiceShelf/InvoiceShelf) | AGPL-3.0 | `app/Domains/Sales/Http/Requests/InvoicesRequest.php`: nomor invoice wajib dan unik lewat `Rule::unique` (per perusahaan), item divalidasi per elemen larik. | Ide saja (AGPL): unik di validasi. |
| [crater-invoice-inc/crater](https://github.com/crater-invoice-inc/crater) | AGPL-3.0 | `app/Services/SerialNumberFormatter.php`: nomor urut diambil dari baris `sequence_number` terbesar lalu ditambah 1. | Tidak dipakai: AGPL, dan API ini menerima nomor dari klien. |
| [invoiceninja/invoiceninja](https://github.com/invoiceninja/invoiceninja) | khusus (NOASSERTION) | `app/Utils/Traits/GeneratesCounter.php`: mengulang sampai nomor belum ada, pengecekan memakai `withTrashed()`. | Ide saja: nomor invoice terhapus tidak boleh dipakai ulang. |
| [akaunting/akaunting](https://github.com/akaunting/akaunting) | khusus (NOASSERTION) | `app/Utilities/DocumentNumber.php`: awalan + angka berpadding dari tabel pengaturan. | Tidak dipakai: membuat nomor di server adalah fitur baru. |
| [haruncpi/laravel-id-generator](https://github.com/haruncpi/laravel-id-generator) | tidak terdeteksi | `src/IdGenerator.php`: ID berawalan dibuat dengan membaca tipe kolom dan nilai terakhir dari tabel. | Tidak dipakai: tanpa lisensi terdeteksi, dan tidak dibutuhkan. |
| [LaravelDaily/laravel-invoices](https://github.com/LaravelDaily/laravel-invoices) | GPL-3.0 | `src/Classes/InvoiceItem.php`: jumlah dan harga bertipe `float`. Repo sudah diarsipkan. | Tidak dipakai: GPL, dan `float` untuk uang dihindari. |

## Penanganan uang di PHP

| Repo | Lisensi | Temuan | Keputusan |
|-|-|-|-|
| [moneyphp/money](https://github.com/moneyphp/money) | MIT | `src/Money.php`: nilai disimpan sebagai string angka dalam satuan terkecil. | Ide saja: simpan bilangan bulat; hanya perkalian bulat yang dibutuhkan. |
| [brick/money](https://github.com/brick/money) | MIT | `src/Money.php`: `of()`/`ofMinor()` memakai `RoundingMode::Unnecessary` sebagai bawaan. | Ide saja: tolak pecahan daripada membulatkan diam-diam. |
| [brick/math](https://github.com/brick/math) | MIT | `src/BigDecimal.php`: kelas `final readonly` untuk desimal presisi bebas. | Tidak dipakai: batas validasi menjaga total jauh di bawah BIGINT. |
| [cknow/laravel-money](https://github.com/cknow/laravel-money) | MIT | `src/Casts/MoneyIntegerCast.php`: cast Eloquent mengembalikan integer. | Tidak dipakai: akan mengubah bentuk respons. |
| [akaunting/laravel-money](https://github.com/akaunting/laravel-money) | MIT | `src/Money.php`: nilai bertipe `int|float`. | Tidak dipakai: `float`. |
| [freshleafmedia/laravel-money-cast](https://github.com/freshleafmedia/laravel-money-cast) | MIT | `src/MoneyCast.php`: kode mata uang dan nilai digabung dalam satu kolom teks. | Tidak dipakai: tidak bisa dijumlahkan di SQL. |
| [firefly-iii/firefly-iii](https://github.com/firefly-iii/firefly-iii) | AGPL-3.0 | `app/Rules/IsValidPositiveAmount.php`: menolak kosong, bukan angka, notasi ilmiah, nol/negatif, dan nilai terlalu besar. | Ide saja (AGPL): batas atas dan bawah pada setiap nominal. |

## Validasi, Form Request, dan bentuk respons

| Repo | Lisensi | Temuan | Keputusan |
|-|-|-|-|
| [snykk/laravel-invoice-api](https://github.com/snykk/laravel-invoice-api) | tidak terdeteksi | `StoreInvoiceRequest.php`: `authorize()` mengembalikan `false` dan `rules()` kosong (stub). | Tidak dipakai: contoh yang perlu dihindari. |
| [kurdi-dev/laravel-invoice-api](https://github.com/kurdi-dev/laravel-invoice-api) | tidak terdeteksi | `BulkStoreInvoiceRequest.php`: aturan wildcard dan `authorize()` memeriksa `tokenCan`. | Ide saja: aturan wildcard untuk larik; peran token belum dibutuhkan. |
| [Muhamed-Yaser/Laravel-Invoices-API](https://github.com/Muhamed-Yaser/Laravel-Invoices-API) | tidak terdeteksi | `Api/V1/InvoiceController.php`: `index` memakai filter, tetapi mengembalikan `Invoice::all()` tanpa paginasi. | Tidak dipakai: menunjukkan mengapa daftar perlu batas. Filter di luar cakupan. |
| [AbarcaGerson/laravel-invoice-api](https://github.com/AbarcaGerson/laravel-invoice-api) | tidak terdeteksi | `InvoiceController.php` dan migrasinya: `with()` + `paginate(15)`, `decimal(12,2)`, unik `(series, number)`. | Ide saja: eager load dan indeks unik. Pembungkus `data` tidak dipakai agar kontrak tetap. |
| [singhateh/laravel-invoice-management](https://github.com/singhateh/laravel-invoice-management) | tidak terdeteksi | `InvoiceController.php`: transaksi database, tetapi subtotal dan total diambil langsung dari permintaan. | Dipakai: transaksi. Total dari klien justru tidak diterima. |
| [VahidKz/laravel-api-boilerplate](https://github.com/VahidKz/laravel-api-boilerplate) | MIT | `ApiFormRequest.php`: mengganti bentuk galat validasi dengan amplop sendiri. | Tidak dipakai: bentuk 422 bawaan Laravel cukup. |
| [amitchandrakar/laravel-restapi-boilerplate](https://github.com/amitchandrakar/laravel-restapi-boilerplate) | tidak terdeteksi | `Api/ApiFormRequest.php`: kelas dasar Form Request bersama. | Ide saja: `ApiRequest` dengan aturan bersama. |
| [solidtime-io/solidtime](https://github.com/solidtime-io/solidtime) | AGPL-3.0 | `ApiTokenStoreRequest.php` dan `ApiTokenController.php`: token dibuat lewat `createToken` dengan nama tervalidasi, ada pencabutan. | Ide saja (AGPL): perintah buat dan cabut token. |
| [spatie/laravel-data](https://github.com/spatie/laravel-data) | MIT | `src/Resolvers/DataValidationRulesResolver.php`: aturan validasi disimpulkan dari properti objek data (`inferRulesForDataProperty`). | Tidak dipakai: dependensi baru tanpa kebutuhan. |
| [spatie/laravel-query-builder](https://github.com/spatie/laravel-query-builder) | MIT | `config/query-builder.php`: parameter filter/sort yang tidak diizinkan melempar galat. | Ide saja: parameter paginasi yang salah dijawab 422. |
| [spatie/laravel-model-states](https://github.com/spatie/laravel-model-states) | MIT | `src/State.php`: transisi status diperiksa `canTransitionTo`. | Tidak dipakai: aturan transisi status invoice belum ditetapkan pemilik. |
| [spatie/eloquent-sortable](https://github.com/spatie/eloquent-sortable) | MIT | `src/SortableTrait.php`: urutan berikutnya dihitung dengan `max()+1` tanpa kunci. | Tidak dipakai: baris diurutkan menurut id. |

## Autentikasi dan kerangka Laravel

| Repo | Lisensi | Temuan | Keputusan |
|-|-|-|-|
| [laravel/sanctum](https://github.com/laravel/sanctum) | MIT | `src/Guard.php` memeriksa `expires_at` dan daftar `sanctum.guard`; `PruneExpired.php` menghapus token kedaluwarsa. | Dipakai: `guard` dikosongkan, token diberi masa berlaku, migrasi `expires_at`. |
| [laravel/laravel](https://github.com/laravel/laravel) | tidak terdeteksi | `bootstrap/app.php` (13.x): `shouldRenderJsonWhen` untuk jalur API. | Dipakai: kerangka Laravel 13. |
| [laravel/framework](https://github.com/laravel/framework) | MIT | `Foundation/Configuration/Middleware.php`: `redirectGuestsTo`, `throttleApi`. | Dipakai. |

## Dokumentasi OpenAPI

| Repo | Lisensi | Temuan | Keputusan |
|-|-|-|-|
| [rakutentech/laravel-request-docs](https://github.com/rakutentech/laravel-request-docs) | MIT | `config/request-docs.php`: `enabled` bawaan `true`, halaman `/request-docs` tanpa middleware. | Tidak dipakai lagi: diganti berkas OpenAPI statis. |
| [dedoc/scramble](https://github.com/dedoc/scramble) | MIT | `FormRequestParametersExtractor.php`: parameter diturunkan otomatis dari aturan Form Request. | Tidak dipakai: satu berkas statis cukup untuk empat resource. |
| [knuckleswtf/scribe](https://github.com/knuckleswtf/scribe) | MIT | `GetFromFormRequestBase.php`: membuat instance Form Request untuk membaca aturan. | Tidak dipakai: alasan sama. |
| [DarkaOnLine/L5-Swagger](https://github.com/DarkaOnLine/L5-Swagger) | MIT | `config/l5-swagger.php`: spesifikasi dari anotasi, disajikan lewat rute `/docs`. | Tidak dipakai: menambah rute publik dan anotasi. |
| [vyuldashev/laravel-openapi](https://github.com/vyuldashev/laravel-openapi) | MIT | `config/openapi.php`: skema keamanan dan server dideklarasikan di konfigurasi. | Ide saja: deklarasi `bearerAuth` global. |
| [hotmeteor/spectator](https://github.com/hotmeteor/spectator) | MIT | `src/Middleware.php`: mencocokkan permintaan/respons tes dengan spesifikasi. | Ide saja: validasi kontrak bisa ditambahkan kemudian. |
| [kirschbaum-development/laravel-openapi-validator](https://github.com/kirschbaum-development/laravel-openapi-validator) | MIT | `src/OpenApiValidatorServiceProvider.php`: konfigurasi lokasi spesifikasi untuk tes. | Tidak dipakai. |
| [thephpleague/openapi-psr7-validator](https://github.com/thephpleague/openapi-psr7-validator) | MIT | `src/PSR7/ResponseValidator.php`: memvalidasi header dan badan respons terhadap skema. | Ide saja: dipakai sekali untuk memeriksa berkas OpenAPI bila dibutuhkan. |

## Ringkasan keputusan

- Uang tetap bilangan bulat rupiah; kolom dilebarkan ke BIGINT, tanpa pustaka uang.
- Nomor invoice dari klien, unik di validasi dan di database, tidak dipakai ulang setelah dihapus.
- Form Request bawaan Laravel; bentuk respons lama dipertahankan tanpa API Resource agar kontrak tidak berubah.
- Sanctum untuk token mesin-ke-mesin, dengan masa berlaku dan pencabutan.
- OpenAPI ditulis tangan di `docs/openapi.yaml`.
