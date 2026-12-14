# test-coding-sgi

## Tes Code Review (45 menit)

Sebuah Pull Request hasil generate AI, **feat: API invoice**, akan di-merge ke production.
Anda adalah reviewer-nya.

Buka tab **Pull requests**, review satu file di PR tersebut, lalu untuk setiap masalah yang Anda temukan tulis:

1. **Lokasi**: nama method / baris.
2. **Skenario gagal**: input atau kondisi konkret, dan apa akibatnya.
3. **Tingkat keparahan**: blocker / penting / minor.
4. **Perbaikan**: potongan kode, bukan hanya saran umum.

Urutkan dari yang paling parah. Lebih baik sedikit temuan yang tepat daripada daftar panjang yang spekulatif.

> Kirim jawaban sebagai dokumen ke pewawancara. **Jangan berkomentar di PR**, karena komentar terlihat oleh kandidat lain.

## Konteks aplikasi

- Laravel 12, REST API, autentikasi Sanctum, MySQL.
- `config/app.php`: `timezone = UTC`.
- Semua pengguna ada di Indonesia. Tanggal bisnis (laporan, jatuh tempo) mengikuti **WIB (Asia/Jakarta)**.
- Nilai uang disimpan sebagai **rupiah bulat** (integer). PPN 11%.
- Seorang sales **hanya boleh melihat dan mengubah invoice miliknya sendiri**.
- Data customer adalah master data yang dipakai bersama semua sales.
- Setiap invoice baru **harus** sampai ke sistem akuntansi. `synced_at` menandai pengiriman yang berhasil. URL-nya di `config('services.accounting.url')`.

### Skema

| Tabel | Kolom |
|---|---|
| `customers` | `id`, `name` |
| `invoices` | `id`, `user_id`, `customer_id`, `due_date`, `notes`, `subtotal`, `tax`, `total`, `synced_at`, `created_at`, `updated_at` |
| `invoice_items` | `id`, `invoice_id` (FK, cascade on delete), `description`, `qty`, `price`, `created_at`, `updated_at` |

Model `Invoice` punya relasi `customer()` (belongsTo) dan `items()` (hasMany), cast `due_date => date`, `synced_at => datetime`.
