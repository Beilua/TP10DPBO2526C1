# Guitar Loan — Sistem Rental Gitar

## Janji

Saya Nabila Attaya Putri Cahyadi dengan NIM 2508355 mengerjakan Tugas Praktikum 10 pada Mata Kuliah Desain dan Pemrograman Berorientasi Objek (DPBO) untuk keberkahan-Nya maka saya tidak melakukan kecurangan seperti yang telah dispesifikasikan. Aamiin

## Deskripsi Proyek

Guitar Loan adalah aplikasi web PHP Native untuk mengelola persewaan gitar. Aplikasi mencatat data tipe gitar, stok gitar, pelanggan, dan transaksi peminjaman, termasuk pengembalian gitar serta perhitungan biaya sewa.

Proyek ini dibuat untuk memenuhi Tugas Praktikum 10 mata kuliah Desain dan Pemrograman Berorientasi Objek (DPBO) dengan menerapkan arsitektur **MVVM (Model–View–ViewModel)** dan **data binding** pada View berbasis HTML murni.

## Arsitektur MVVM

| Lapisan | Tanggung jawab | Lokasi |
|---|---|---|
| **Model** | Struktur data, validasi domain, dan query CRUD ke database melalui PDO | `project/Models/` |
| **View** | Template HTML murni berisi placeholder `{{...}}`, tanpa tag `<?php ... ?>` | `project/Views/` |
| **ViewModel** | Mengambil data dari Model, memformat, mengamankan, dan mengikatkannya ke View | `project/ViewModels/` |
| **Entry point** | Router yang membaca `entity`/`action`, membuat Model dan ViewModel, lalu merender halaman | `project/index.php` |

Data binding dilakukan oleh `ViewModel::bind()` (`project/ViewModels/ViewModel.php:29-51`):

1. Template dibaca dengan `file_get_contents()`.
2. Setiap nilai di-escape dengan `htmlspecialchars()`.
3. Placeholder `{{nama}}` diganti dengan `str_replace()`.
4. Fragmen HTML (baris tabel, field form, tombol aksi) disisipkan sebagai binding terpisah.

View tidak memiliki akses langsung ke database. `index.php` juga menangani CSRF token, flash notice, dan redirect setelah POST.

## Desain Basis Data

Database `db_guitar_loan_mvvm` memiliki 4 tabel dan 3 relasi Primary Key–Foreign Key:

1. **`guitar_types`** — tipe gitar.
   - `id` (PK), `name` (UNIQUE), `description`.
2. **`guitars`** — data gitar.
   - `id` (PK), `type_id` (FK → `guitar_types.id`), `name`, `brand`, `condition_status`, `daily_rate`, `stock`, `available_stock`, `image_path`.
3. **`customers`** — data pelanggan.
   - `id` (PK), `name`, `email` (UNIQUE), `phone`, `address`.
4. **`loans`** — transaksi peminjaman.
   - `id` (PK), `guitar_id` (FK → `guitars.id`), `customer_id` (FK → `customers.id`), `loan_date`, `due_date`, `return_date`, `total_cost`.

Relasi:

- `guitars.type_id` → `guitar_types.id` (Many-to-One).
- `loans.guitar_id` → `guitars.id` (Many-to-One).
- `loans.customer_id` → `customers.id` (Many-to-One).

`available_stock` berkurang saat pinjaman dibuat dan bertambah saat gitar dikembalikan atau pinjaman dihapus. Perubahan stok dijalankan di dalam transaksi database.

## Struktur Folder

```text
TP10DPBO2526C1/
├── project/
│   ├── assets/
│   │   ├── guitars/              # 11 foto gitar bawaan
│   │   ├── uploads/              # foto hasil upload (gitignored)
│   │   ├── .gitignore
│   │   ├── logo.png
│   │   └── style.css
│   ├── config/
│   │   └── db.php
│   ├── database/
│   │   └── rental.sql
│   ├── Models/
│   │   ├── Model.php
│   │   ├── GuitarType.php
│   │   ├── Guitar.php
│   │   ├── Customer.php
│   │   └── Loan.php
│   ├── ViewModels/
│   │   ├── ViewModel.php
│   │   ├── EntityViewModel.php
│   │   ├── GuitarTypeViewModel.php
│   │   ├── GuitarViewModel.php
│   │   ├── CustomerViewModel.php
│   │   ├── LoanViewModel.php
│   │   └── DashboardViewModel.php
│   ├── Views/
│   │   ├── layout.html
│   │   ├── notice.html
│   │   ├── empty.html
│   │   ├── list.html
│   │   ├── form.html
│   │   ├── actions.html
│   │   ├── option.html
│   │   ├── image-preview.html
│   │   ├── guitar-image.html
│   │   ├── no-photo.html
│   │   ├── return-action.html
│   │   ├── dashboard.html
│   │   ├── dashboard-table.html
│   │   ├── dashboard-row.html
│   │   ├── types-table.html
│   │   ├── types-row.html
│   │   ├── types-fields.html
│   │   ├── guitars-table.html
│   │   ├── guitars-row.html
│   │   ├── guitars-fields.html
│   │   ├── customers-table.html
│   │   ├── customers-row.html
│   │   ├── customers-fields.html
│   │   ├── loans-table.html
│   │   ├── loans-row.html
│   │   └── loans-fields.html
│   └── index.php
├── dokumentasi/
│   └── recording.mp4
└── README.md
```

## Fitur Utama

- **Dashboard:** ringkasan jumlah model gitar, unit tersedia, pelanggan, pinjaman aktif, overdue, pengembalian selesai, dan 5 transaksi terbaru.
- **CRUD Tipe Gitar:** tambah, lihat, ubah, dan hapus tipe gitar.
- **CRUD Gitar:** kelola model, merek, tipe, kondisi, tarif harian, stok, dan foto (JPG/PNG/WEBP/GIF maksimal 5 MB).
- **CRUD Pelanggan:** kelola nama, email unik, telepon, dan alamat.
- **CRUD Peminjaman:** pilih gitar dan pelanggan, tentukan tanggal pinjam/jatuh tempo/kembali, serta hitung biaya otomatis dari tarif harian jika dikosongkan.
- **Pengembalian:** tombol Return mengisi tanggal kembali dengan tanggal hari ini dan mengembalikan stok gitar.
- **Status pinjaman:** `Active`, `Overdue`, dan `Returned` dihitung dari tanggal.
- **Keamanan:** prepared statement PDO, escape `htmlspecialchars()` pada semua binding, dan CSRF token pada setiap form.

## Method Program

### Model

| Class | Method | Fungsi |
|---|---|---|
| `Model` | `__construct(PDO $db)` | Menyimpan koneksi database. |
| `Model` | `all(): array` | Kontrak daftar record (abstract). |
| `Model` | `find(int $id): array` | Kontrak cari record (abstract). |
| `Model` | `save(array $data, ?int $id): void` | Kontrak simpan record (abstract). |
| `Model` | `delete(int $id): void` | Kontrak hapus record (abstract). |
| `Model` | `run(string $sql, array $parameters): PDOStatement` | Menyiapkan, mengikat, dan menjalankan query; menerjemahkan error database. |
| `Model` | `one(string $sql, array $parameters): array` | Mengambil satu record atau melempar `DomainException`. |
| `Model` | `change(string $sql, array $parameters): void` | Menjalankan perubahan dan memastikan ada baris terpengaruh. |
| `Model` | `required(string $value, string $label, int $maxLength): string` | Validasi teks wajib dan panjang maksimum. |
| `Model` | `integer(string $value, string $label, int $minimum): int` | Validasi bilangan bulat dengan batas minimum. |
| `Model` | `money(string $value, string $label): string` | Validasi nominal uang. |
| `Model` | `transaction(callable $operation): void` | Menjalankan operasi dalam transaksi dengan rollback saat gagal. |
| `GuitarType` | `all()`, `find()`, `save()`, `delete()` | CRUD tabel `guitar_types`. |
| `Guitar` | `all()` | Daftar gitar beserta nama tipe. |
| `Guitar` | `find(int $id)` | Cari gitar berdasarkan ID. |
| `Guitar` | `save(array $data, ?int $id, array $upload)` | Simpan gitar, stok, dan foto. |
| `Guitar` | `delete(int $id)` | Hapus gitar beserta file fotonya. |
| `Guitar` | `uploadImage(array $upload): ?string` | Validasi dan simpan file foto ke `assets/uploads/`. |
| `Guitar` | `removeUpload(?string $path)` | Hapus file foto yang dikelola aplikasi. |
| `Customer` | `all()`, `find()`, `save()`, `delete()` | CRUD pelanggan; `all()` menghitung pinjaman terbuka. |
| `Loan` | `all()` | Daftar pinjaman beserta nama gitar, pelanggan, dan status. |
| `Loan` | `find(int $id)` | Cari pinjaman berdasarkan ID. |
| `Loan` | `save(array $data, ?int $id)` | Simpan pinjaman dan sesuaikan stok. |
| `Loan` | `returnLoan(int $id)` | Tandai pinjaman kembali dan pulihkan stok. |
| `Loan` | `delete(int $id)` | Hapus pinjaman dan pulihkan stok bila masih terbuka. |
| `Loan` | `lockedLoan(int $id)` | Ambil pinjaman dengan `SELECT ... FOR UPDATE`. |
| `Loan` | `changeReservation(?int $release, ?int $reserve)` | Ubah `available_stock` gitar. |
| `Loan` | `date(string $value, string $label)` | Validasi format dan keabsahan tanggal. |

### ViewModel

| Class | Method | Fungsi |
|---|---|---|
| `ViewModel` | `page(string $entity, string $title, string $content, ?array $notice): string` | Merender layout lengkap dengan navigasi dan notice. |
| `ViewModel` | `bind(string $view, array $values, array $fragments): string` | Data binding `file_get_contents()` + `str_replace()` + `htmlspecialchars()`. |
| `ViewModel` | `currency(string\|int\|float $amount): string` | Format nominal menjadi Rupiah. |
| `ViewModel` | `loanRow(array $loan, string $view, array $fragments): string` | Merender baris pinjaman dengan warna status. |
| `EntityViewModel` | `__construct(Model $model, string $token)` | Menyimpan Model dan CSRF token. |
| `EntityViewModel` | `listPage(): string` | Merender tabel daftar record atau empty state. |
| `EntityViewModel` | `formPage(?int $id): string` | Merender form tambah/edit. |
| `EntityViewModel` | `submit(string $action, ?int $id, array $data, array $files): string` | Meneruskan aksi create/update/delete. |
| `EntityViewModel` | `saveRecord(array $data, ?int $id, array $files, string $verb): string` | Simpan record dan buat pesan sukses. |
| `EntityViewModel` | `deleteRecord(int $id): string` | Hapus record dan buat pesan sukses. |
| `EntityViewModel` | `actions(int $id, string $extra): string` | Merender tombol Edit/Delete. |
| `EntityViewModel` | `options(array $labels, int\|string\|null $selected): string` | Merender opsi `<select>`. |
| `EntityViewModel` | `row(array $record): string` | Render baris tabel (abstract). |
| `EntityViewModel` | `fields(array $record): string` | Render field form (abstract). |
| `GuitarTypeViewModel` | `row()`, `fields()` | Render baris dan form tipe gitar. |
| `GuitarViewModel` | `__construct(Guitar $guitars, GuitarType $types, string $token)` | Menyimpan Model gitar dan tipe. |
| `GuitarViewModel` | `row(array $record)` | Render baris gitar dengan foto dan status stok. |
| `GuitarViewModel` | `fields(array $record)` | Render form gitar dengan opsi tipe, kondisi, dan preview foto. |
| `GuitarViewModel` | `saveRecord(...)` | Simpan gitar beserta upload foto. |
| `GuitarViewModel` | `image(array $record): string` | Validasi path foto lalu render `<img>`. |
| `CustomerViewModel` | `row()`, `fields()` | Render baris dan form pelanggan. |
| `LoanViewModel` | `__construct(Loan $loans, Guitar $guitars, Customer $customers, string $token)` | Menyimpan Model pinjaman dan relasinya. |
| `LoanViewModel` | `submit(...)` | Menangani aksi Return selain create/update/delete. |
| `LoanViewModel` | `row(array $record)` | Render baris pinjaman dan tombol Return bila memenuhi syarat. |
| `LoanViewModel` | `fields(array $record)` | Render form pinjaman dengan opsi gitar dan pelanggan. |
| `DashboardViewModel` | `__construct(Guitar $guitars, Customer $customers, Loan $loans)` | Menyimpan Model untuk ringkasan. |
| `DashboardViewModel` | `render(): string` | Render statistik dan 5 transaksi terbaru. |

### Entry point dan konfigurasi

| Bagian | Fungsi |
|---|---|
| `connectDatabase(): PDO` (`config/db.php`) | Membuat koneksi PDO MySQL ke `db_guitar_loan_mvvm` dengan mode exception. |
| `index.php` | Memuat class, memulai session, memvalidasi `entity`, membuat Model/ViewModel, menangani POST, dan merender halaman. |

## Alur Program

1. Browser membuka `index.php` dengan parameter opsional `entity` dan `action`.
2. `index.php` memuat konfigurasi database, seluruh Model, dan seluruh ViewModel.
3. Session dimulai dan CSRF token dibuat sekali per session.
4. Parameter `entity` divalidasi; nilai di luar `dashboard`, `guitars`, `types`, `customers`, dan `loans` menghasilkan halaman 404.
5. `connectDatabase()` membuat koneksi PDO, lalu Model dan ViewModel yang sesuai dibuat.
6. Jika request adalah **POST**:
   - CSRF token diperiksa dengan `hash_equals()`.
   - Aksi `create`, `update`, `delete`, atau `return` dijalankan melalui ViewModel.
   - Hasil atau pesan error disimpan sebagai flash notice di session.
   - Browser diarahkan kembali dengan status `303`.
7. Jika request adalah **GET**:
   - `DashboardViewModel` merender dashboard.
   - `action=add` merender form kosong.
   - `action=edit` memuat record lalu merender form terisi.
   - Selain itu, ViewModel merender tabel daftar record.
8. ViewModel membaca template `.html`, meng-escape data, mengganti placeholder `{{...}}`, lalu `ViewModel::page()` membungkus konten dengan layout dan notice.
9. HTML akhir dikirim ke browser.

## Error Handling

| Bagian | Kondisi tidak valid | Penanganan |
|---|---|---|
| `index.php` | `entity` tidak dikenal | HTTP 404 dan pesan "Page not found." |
| `index.php` | CSRF token tidak cocok | "Your form expired. Open it again and retry." |
| `index.php` | Aksi tidak dikenal | "Unknown action." |
| `index.php` | ID record tidak valid | "Record not found." |
| `Model::run()` | Duplikat nilai unik (error 1062) | "That name or email is already registered." |
| `Model::run()` | Record masih dipakai (error 1451) | "This record is still used by another record and cannot be deleted." |
| `Model::run()` | Foreign key tidak ditemukan (error 1452) | "A selected record no longer exists." |
| `Model::one()` / `change()` | Record tidak ditemukan | "Record not found." |
| `Model::required()` | Teks kosong atau melebihi batas | "{Label} is required and can contain up to {n} characters." |
| `Model::integer()` | Bukan bilangan bulat atau di bawah minimum | "{Label} must be a whole number of at least {n}." |
| `Model::money()` | Format nominal tidak valid | "{Label} must be between 0 and 9,999,999,999.99." |
| `Customer::save()` | Email tidak valid | "A valid email address is required." |
| `Guitar::save()` | Kondisi gitar tidak dikenal | "Choose a valid guitar condition." |
| `Guitar::save()` | Stok baru lebih kecil dari unit yang sedang dipinjam | "Stock cannot be lower than the {n} currently rented unit(s)." |
| `Guitar::uploadImage()` | Upload gagal atau lebih dari 5 MB | "Upload failed. Select an image no larger than 5 MB." |
| `Guitar::uploadImage()` | MIME bukan JPG/PNG/WEBP/GIF | "Select a JPG, PNG, WEBP, or GIF image." |
| `Guitar::uploadImage()` | Folder upload gagal dibuat | "The image upload directory could not be created." |
| `Guitar::uploadImage()` | File gagal dipindahkan | "The image could not be saved." |
| `Loan::date()` | Tanggal tidak valid | "{Label} must be a valid date." |
| `Loan::save()` | Tanggal jatuh tempo/kembali sebelum tanggal pinjam | "The due date and return date must be on or after the loan date." |
| `Loan::returnLoan()` | Pinjaman belum dimulai atau sudah kembali | "Only a started loan that is still open can be returned today." |
| `Loan::changeReservation()` | Stok gitar tidak tersedia | "The selected guitar has no available stock." |
| `index.php` | Koneksi database gagal | HTTP 503 dan "Database unavailable. Start MySQL and check the connection and database/rental.sql import." |

## Dokumentasi


https://github.com/user-attachments/assets/a98931e9-b4f2-489b-8fc9-606d06ff4fd5


