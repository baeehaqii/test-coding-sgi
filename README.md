# test-coding-sgi

## Pendahuluan

Halo, terima kasih sudah meluangkan waktu untuk mengikuti proses seleksi ini.

Di tes ini Anda tidak diminta membuat aplikasi dari nol. Dalam pekerjaan sehari-hari, programmer juga banyak membaca dan memeriksa kode yang sudah ada, termasuk kode yang dibuat dengan bantuan AI. Bagian itulah yang ingin kami lihat.

## Tujuan

Kami ingin mengetahui cara Anda memeriksa kode sebelum dipakai di production: apa yang Anda perhatikan, bagaimana Anda menilai dampaknya, dan bagaimana Anda memperbaikinya.

## Konteks

Tim sales membutuhkan API untuk mengelola invoice. Kodenya dibuat dengan bantuan AI dan sudah diajukan sebagai Pull Request berjudul "feat: API invoice". Sebelum di-merge, Pull Request tersebut perlu direview, dan Anda yang diminta melakukannya.

Beberapa hal tentang aplikasinya:

- Dibuat dengan Laravel 12 sebagai REST API, memakai Sanctum dan MySQL.
- `timezone` di `config/app.php` diset `UTC`. Semua pengguna berada di Indonesia, jadi laporan dan jatuh tempo mengikuti WIB.
- Nilai uang disimpan dalam rupiah tanpa desimal, dengan PPN 11%.
- Seorang sales hanya boleh melihat dan mengubah invoice miliknya sendiri.
- Data customer dipakai bersama oleh semua sales.
- Setiap invoice baru harus terkirim ke sistem akuntansi (alamatnya di `config('services.accounting.url')`). Kolom `synced_at` diisi kalau pengiriman berhasil.

Daftar route-nya, semua berada di dalam middleware `auth:sanctum`:

| Method | URL | Method di controller |
|---|---|---|
| GET | `/invoices/daily-summary` | `dailySummary` |
| GET | `/invoices` | `index` |
| POST | `/invoices` | `store` |
| GET | `/invoices/{invoice}` | `show` |
| PUT | `/invoices/{invoice}` | `update` |
| DELETE | `/invoices/{invoice}` | `destroy` |

Struktur tabelnya seperti ini:

| Tabel | Kolom |
|---|---|
| `customers` | `id`, `name` |
| `invoices` | `id`, `user_id`, `customer_id`, `due_date`, `notes`, `subtotal`, `tax`, `total`, `synced_at`, `created_at`, `updated_at` |
| `invoice_items` | `id`, `invoice_id` (foreign key, cascade on delete), `description`, `qty`, `price`, `created_at`, `updated_at` |

Model `Invoice` memiliki relasi `customer()` dan `items()`. Kolom `due_date` di-cast ke `date`, `synced_at` ke `datetime`.

## Tugas

Buka tab Pull requests, lalu review file yang ada di PR tersebut. Waktu pengerjaan 45 menit.

Selama mengerjakan, Anda **tidak boleh menggunakan AI** dalam bentuk apa pun, termasuk ChatGPT, Claude, Gemini, GitHub Copilot, dan fitur AI di editor. Kami ingin menilai pemahaman Anda sendiri.

Untuk setiap masalah yang Anda temukan, tuliskan:

- letaknya (nama method atau nomor baris),
- kapan masalah itu muncul dan apa akibatnya,
- seberapa serius (blocker, penting, atau minor),
- cara memperbaikinya, disertai contoh kode.

Urutkan dari yang paling serius. Temuannya tidak harus banyak, yang penting alasannya jelas.

Kirim jawaban dalam bentuk dokumen kepada pewawancara. Mohon tidak berkomentar langsung di Pull Request, karena komentarnya bisa terlihat oleh kandidat lain.

## Tahap wawancara

Pada sesi wawancara, Anda akan diminta memperbaiki salah satu masalah di kode tersebut secara langsung sambil menjelaskan alasannya. Larangan memakai AI tetap berlaku.

Selamat mengerjakan.
