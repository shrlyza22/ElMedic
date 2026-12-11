# Elmedic Webpro

**elMedic** — sistem antrean dan rekam medis digital untuk Klinik Pratama TelkoMedika, Telkom University. Tugas Besar Pemrograman Web (IT-48-05, Kelompok 2).

Dibangun dengan **Laravel 12**, **MySQL 8**, **Bootstrap 5** (Blade), **Laravel Socialite** (login Google), dan **laravel-dompdf** (PDF SKS & resep).

Setup project ini sudah dilengkapi **Docker** dan **lockfile** agar seluruh anggota kelompok menggunakan versi runtime, ekstensi, database, dan library yang sama persis.

## Versi yang Dikunci

| Komponen | Versi | Sumber |
|---|---|---|
| PHP | `8.4` (`php:8.4-cli-bookworm`) | [Dockerfile](Dockerfile) |
| Composer | `2.8` | [Dockerfile](Dockerfile) |
| Node.js | `22` (`node:22-bookworm-slim`) | [compose.yaml](compose.yaml) |
| MySQL | `8.0` | [compose.yaml](compose.yaml) |
| phpMyAdmin | `5.2` | [compose.yaml](compose.yaml) |
| PHP Packages | Locked | [composer.lock](composer.lock) |
| JS Packages | Locked | [package-lock.json](package-lock.json) |

---

## Cara Menjalankan dengan Docker (Rekomendasi Tim)

### Prasyarat
- Install **Docker Desktop** (Windows / macOS) atau Docker Engine + Docker Compose (Linux).
- Pastikan Docker Desktop sudah menyala sebelum menjalankan perintah di bawah.

### 1. Clone & Jalankan Pertama Kali
```bash
git clone <url-repo-kalian>
cd elmedic-webpro
docker compose up --build
```

Saat pertama kali dijalankan, container akan otomatis:
1. Membuat `.env` dari `.env.example` (jika belum ada).
2. Menjalankan `composer install` (jika folder `vendor/` belum ada).
3. Men-generate `APP_KEY` jika masih kosong.
4. Menunggu MySQL siap lalu menjalankan `php artisan migrate --force`.
5. Menjalankan seeder kalau database masih kosong (akun demo di bawah).
6. Membuat sesi praktik 7 hari ke depan dari pola jadwal mingguan dokter.
7. Menginstall dependensi frontend (`npm ci`) dan menyalakan Vite dev server.

### 2. Akses Aplikasi
- **Aplikasi Laravel**: http://localhost:8000
- **phpMyAdmin**: http://localhost:8080
  - Server: `mysql`
  - Username: `elmedic` (atau `root`)
  - Password: `secret`
  - Database: `elmedic_webpro`
- **Vite Dev Server**: http://localhost:5173

### 3. Akun Demo (dari seeder)
Semua password: `password123`

| Peran | Email |
|---|---|
| Mahasiswa | `mahasiswa@telkomuniversity.ac.id` |
| Resepsionis | `resepsionis@telkomuniversity.ac.id` |
| Dokter Umum | `dokter@telkomuniversity.ac.id`, `dokter.sore@telkomuniversity.ac.id` |
| Dokter Gigi | `doktergigi@telkomuniversity.ac.id` |

Mahasiswa baru juga bisa mendaftar sendiri di `/register` (khusus email `telkomuniversity.ac.id`).

---

## Fitur Utama
- **Mahasiswa:** daftar akun, pesan antrean per dokter, lihat nomor & estimasi tunggu, riwayat kunjungan, unduh SKS dan resep (PDF), beri ulasan dokter.
- **Resepsionis:** kelola dokter, jadwal mingguan, sesi praktik, dan hari libur; daftarkan pasien walk-in; panggil antrean; konfirmasi atau minta revisi resep; terbitkan SKS; moderasi ulasan.
- **Dokter:** lihat antrean hari ini, periksa pasien, isi diagnosis & tindakan, buat draf resep, setujui SKS, revisi resep.

Hak akses dibatasi dengan middleware peran (`role:`) dan Policy di `app/Policies` (mahasiswa hanya bisa membuka data miliknya, dokter hanya pasiennya).

### Sesi praktik otomatis
Sesi harian dibuat dari pola jadwal mingguan. Bisa lewat tombol **Buat Sesi 7 Hari** di halaman Jadwal Dokter, atau:
```bash
docker compose exec app php artisan jadwal:buat-sesi
```
Sesi yang sudah ada, hari libur poli, dan jam yang sudah lewat dilewati. Perintah ini juga terdaftar di scheduler Laravel (setiap hari 00:05) dan dijalankan otomatis tiap container start.

### Login Google (opsional)
Buat **OAuth client ID** (tipe *Web application*) di Google Cloud Console → APIs & Services → Credentials, dengan *Authorized redirect URI* `http://localhost:8000/auth/google/callback`. Lalu isi di `.env`:
```env
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```
Jalankan `docker compose exec app php artisan config:clear`. Hanya akun Google `telkomuniversity.ac.id` yang diterima. Selama belum diisi, tombol Google menampilkan pesan bahwa fitur belum aktif.

---

## Perintah Harian untuk Tim

Menjalankan di background:
```bash
docker compose up -d
```

Melihat log:
```bash
docker compose logs -f
```

Menghentikan container (data database tetap tersimpan di volume Docker):
```bash
docker compose down
```

Menjalankan Artisan command (migrasi, seeder, tinker, test, dll.):
```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
docker compose exec app php artisan test
```
> Test memakai SQLite in-memory, jadi **tidak menghapus** data MySQL kamu. Skenario uji ada di `tests/Feature` (logika antrean, otorisasi, registrasi, CRUD, dll.).

Reset database ke data demo (**menghapus semua data lokal**):
```bash
docker compose exec app php artisan migrate:fresh --seed
```

Install package baru & kunci versinya untuk tim:
```bash
# Tambah package PHP
docker compose exec app composer require nama/package

# Tambah package JS
docker compose exec vite npm install nama-package
```
> **Penting:** Setiap habis `git pull` dan ada perubahan di `composer.lock` atau `package-lock.json`, jalankan:
> ```bash
> docker compose exec app composer install
> docker compose restart vite
> ```

---

## Jika Port Bentrok (Misal XAMPP/Laragon Aktif)
Jika port `8000`, `3306`, `5173`, atau `8080` sudah dipakai aplikasi lain di laptop kamu, cukup tambahkan variabel berikut di file `.env` lokal masing-masing (tidak perlu ubah `compose.yaml`):

```env
APP_PORT=8001
FORWARD_DB_PORT=3307
VITE_PORT=5174
PMA_PORT=8081
```
Lalu jalankan ulang `docker compose up -d`.
