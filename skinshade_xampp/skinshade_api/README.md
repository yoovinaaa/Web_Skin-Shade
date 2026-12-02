# Skin&Shade API (PHP + MySQL, untuk XAMPP)

Backend untuk website `web_skinshade`: daftar, masuk, analisis kulit, dan riwayat analisis.
Logika skor dan teks hasil sama persis dengan `script.js` di websitemu.

## Cara memasang di XAMPP

1. **Nyalakan Apache dan MySQL** di XAMPP Control Panel (klik Start di keduanya).
2. **Salin folder `skinshade_api`** ke `htdocs`
   (Windows: `C:\xampp\htdocs\skinshade_api`, Mac: `/Applications/XAMPP/htdocs/skinshade_api`).
3. **Buat database**: buka http://localhost/phpmyadmin, klik tab **Import**, pilih file `database.sql`, klik **Import**.
   Akan terbentuk database `skinshade` dengan tabel `users`, `analyses`, `rate_limits`.
4. **Cek**: buka http://localhost/skinshade_api/health.php
   Harus tampil `"database":"terhubung"`.
5. **Jalankan website**: pakai folder `web_skinshade_connected` dengan Live Server (port 5501), atau salin ke `htdocs` lalu buka `http://localhost/web_skinshade_connected/`.
   Alamat API diatur di baris pertama `api.js` (`API_BASE`), default `http://localhost/skinshade_api`.

Selesai. Coba daftar akun, isi kuesioner, lalu lihat datanya di phpMyAdmin (database `skinshade`, tabel `users` dan `analyses`).

## Kalau ada masalah

- **health.php menampilkan "Database tidak terhubung"**: pastikan MySQL menyala dan `database.sql` sudah di-import. Kalau MySQL-mu pakai password, ubah `DB_PASS` di `config.php`.
- **Muncul "Tidak dapat terhubung ke server" di website**: pastikan Apache menyala dan alamat di `API_BASE` benar (kalau port Apache bukan 80, mis. 8080, tulis `http://localhost:8080/skinshade_api`).
- **Error CORS di console browser**: tambahkan alamat website-mu (mis. `http://localhost:5502`) ke `ALLOWED_ORIGINS` di `config.php`.
- **Login berhasil tapi langsung dianggap keluar**: biasanya header `Authorization` dibuang Apache. File `.htaccess` sudah menanganinya, jadi pastikan file itu ikut tersalin (file berawalan titik kadang tersembunyi) dan `AllowOverride All` aktif (default XAMPP sudah begitu).

## Endpoint

| Method | File | Auth | Body |
|---|---|---|---|
| GET | `health.php` | - | - |
| POST | `register.php` | - | `name`, `email`, `password`, `confirm_password` |
| POST | `login.php` | - | `email`, `password` |
| GET | `me.php` | Bearer | - |
| POST | `analysis.php` | opsional | `answers`: array 10 item |
| GET | `history.php` | Bearer | - |

Sukses: `{"ok": true, ...}`. Gagal: `{"ok": false, "error": "pesan", "field": "nama_field"}`.
Token dikirim lewat header `Authorization: Bearer <token>`.

`answers` berisi 10 item, tiap item adalah indeks opsi yang dipilih (0–4, persis yang disimpan `script.js`) atau nama jenisnya:
`0 normal, 1 berminyak, 2 kering, 3 kombinasi, 4 sensitif`. Jenis kulit = skor terbanyak; kalau seri, yang lebih awal di urutan itu menang.
Kalau request membawa token, hasil disimpan ke riwayat akun.

## Sebelum dipakai online

- Ganti `SECRET_KEY` di `config.php` dengan string acak baru (ini yang menandatangani token login).
- Pakai hosting yang mendukung PHP dan MySQL, import `database.sql`, isi `DB_DSN`, `DB_USER`, `DB_PASS` di `config.php`.
- Ubah `ALLOWED_ORIGINS` ke alamat website-mu, dan `API_BASE` di `api.js` ke alamat API.
- Kalau website di GitHub Pages (HTTPS), API juga harus HTTPS, kalau tidak browser akan memblokirnya.

## Keamanan yang sudah ada

Password di-hash (bcrypt), semua query memakai prepared statement, token berkedaluwarsa (72 jam) dan ditandatangani, CORS hanya untuk origin yang diizinkan, batas percobaan daftar/login per IP, dan file internal (`config.php`, `lib.php`, `.sql`) diblokir lewat `.htaccess`.
Token disimpan di `localStorage` browser, jadi jangan menyisipkan HTML dari input pengguna ke halaman.
