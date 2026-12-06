# Kopipiro — Coffee & More

Aplikasi web pemesanan coffee shop untuk tugas individual Week 9–10. Dibuat menggunakan PHP native, MySQL/MariaDB, HTML dan CSS responsif, tanpa framework atau Composer.

## Cara menjalankan (Windows/XAMPP)

1. Install XAMPP dengan PHP 8.1+ jika belum ada. Ekstrak folder `kopipiro` ke `C:\xampp\htdocs\kopipiro` (atau folder htdocs instalasi Anda).
2. Buka XAMPP Control Panel, klik Start pada Apache dan MySQL.
3. Buka `http://localhost/phpmyadmin`, pilih tab Import, pilih `database.sql` di folder proyek, klik Import/Go. File ini membuat database `kopipiro` beserta tabel dan data contoh.
4. Buka `http://localhost/kopipiro/`. Jika menggunakan port Apache lain, sesuaikan URL.
5. Bila pengaturan MySQL berbeda, ubah `config.php`. Folder `uploads` harus dapat ditulis oleh PHP. Jika tidak ada setelah clone, buat folder tersebut.

## Akun demo (lokal saja)

Password semua akun: `Kopi12345!`

| Role | Email | Hak akses |
| --- | --- | --- |
| Owner | owner@kopipiro.test | Kelola produk, semua order, grafik, ekspor XLSX |
| Kasir 1 | kasir1@kopipiro.test | Lihat dan ubah status order yang ditugaskan kepadanya |
| Kasir 2 | kasir2@kopipiro.test | Lihat dan ubah status order yang ditugaskan kepadanya |
| Customer | customer@kopipiro.test | Pesan dengan diskon 10% |
| Guest | Tidak perlu login | Pesan dengan harga normal |

Registrasi publik hanya menghasilkan role customer. Jangan menggunakan password demo atau konfigurasi root tanpa password di server publik. Repository dapat dibuat publik; aplikasi demo tetap dijalankan secara lokal.

## Fitur dan aturan bisnis

- Katalog produk dengan pencarian, filter kopi/non-kopi/makanan, deskripsi, rating, harga dan gambar.
- Owner dapat menambah, mengedit, menonaktifkan/mengaktifkan produk dan mengunggah JPG/PNG/WEBP (maksimal 3 MB).
- Keranjang mendukung beberapa produk, kuantitas 1–99 per item, penghapusan dan checkout.
- Diskon 10% diterapkan pada seluruh subtotal untuk customer yang login (asumsi studi kasus); tamu membayar harga normal. Harga dan diskon dihitung ulang di server, bukan menerima nilai dari browser. Pecahan rupiah dibulatkan ke bawah.
- Pesanan otomatis ditugaskan ke kasir dengan jumlah order aktif paling sedikit; jika sama, pilih ID terkecil. Kasir hanya dapat membaca dan mengubah order miliknya. Status: Menunggu → Diproses → Selesai; order aktif dapat dibatalkan.
- Owner melihat semua order, grafik pendapatan order selesai selama tujuh hari berdasarkan tanggal pemesanan dan unduhan Excel `.xlsx` berisi semua order.
- Pembayaran diasumsikan dilakukan langsung di kasir (tidak ada payment gateway). Rating diisi oleh owner, bukan sistem ulasan customer. Gambar awal adalah ilustrasi lokal.

## Struktur database

```mermaid
erDiagram
    USERS ||--o{ ORDERS : cashier
    USERS o|--o{ ORDERS : customer
    ORDERS ||--|{ ORDER_ITEMS : contains
    PRODUCTS ||--o{ ORDER_ITEMS : referenced
```

`users`: identitas, email unik, hash password, role. `products`: katalog. `orders`: customer_id (NULL untuk tamu), cashier_id, nama, subtotal, diskon, total, status dan waktu. `order_items`: detail produk, nama dan harga saat dipesan, kuantitas. Harga transaksi disimpan agar perubahan harga katalog tidak mengubah transaksi lama.

## Struktur file

- `index.php`: halaman menu, autentikasi, checkout, owner dan kasir.
- `bootstrap.php`: koneksi PDO, session, fungsi validasi, keranjang, CSRF dan upload.
- `actions.php`: logika POST (register, login, logout, cart, order, produk, status).
- `export.php`: ekspor Excel XLSX tanpa dependensi eksternal.
- `config.php`: pengaturan database lokal.
- `database.sql`: skema dan data awal.
- `assets/`: CSS dan ilustrasi produk SVG lokal.
- `uploads/`: gambar unggahan owner (diabaikan Git).

## Alur aplikasi

Customer membuka katalog → menambahkan produk ke keranjang → checkout → server menghitung diskon sesuai session → transaksi database menyimpan order dan order_items → kasir yang ditugaskan memproses order → owner memantau transaksi, chart dan mengunduh Excel.

## Skenario pengujian manual

1. Guest: tambahkan 2 Kopi Susu Aren (Rp25.000/item) dan 1 Butter Toast (Rp18.000). Subtotal Rp68.000, diskon Rp0, total Rp68.000. Isi nama dan pesan.
2. Register atau masuk sebagai customer demo. Ulangi keranjang tersebut: subtotal Rp68.000, diskon Rp6.800, total Rp61.200. Buat pesanan.
3. Masuk Kasir 1 dan Kasir 2 di browser berbeda. Verifikasi bahwa masing-masing hanya melihat order yang ditugaskan (dengan dua order aktif dari database baru, masing-masing memperoleh satu). Coba buka `?page=products` atau `export.php` sebagai kasir: seharusnya 403.
4. Sebagai kasir, ubah order milik sendiri menjadi Diproses lalu Selesai. Pastikan owner melihat status terbaru dan grafik pendapatan.
5. Masuk owner. Tambahkan produk, unggah gambar valid, edit harga, nonaktifkan. Pastikan produk tampil/hilang sesuai status. Unduh Excel, buka di Microsoft Excel atau aplikasi spreadsheet.
6. Uji email duplikat, password salah, file bukan gambar, keranjang kosong, dan akses dashboard tanpa login.

## Upload GitHub (public)

Buat repository baru bernama `kopipiro` dengan visibility Public; jangan centang pembuatan README jika memakai perintah di bawah. Buka terminal di folder proyek:

```bash
git init
git add .
git commit -m "Initial Kopipiro case study project"
git branch -M main
git remote add origin https://github.com/USERNAME/kopipiro.git
git push -u origin main
```

Ganti `USERNAME` dengan username GitHub sendiri. Jika Git belum terpasang, install Git for Windows atau unggah file lewat GitHub → Add file → Upload files. Kirim URL `https://github.com/USERNAME/kopipiro` ke Classroom ITS, bukan URL localhost. Jangan unggah kredensial database nyata.
