# Elmedic Webpro

Project aplikasi web **Laravel 12** + **Vite 7** + **Tailwind CSS 4** untuk Tugas Besar WEBPRO.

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
5. Menginstall dependensi frontend (`npm ci`) dan menyalakan Vite dev server.

### 2. Akses Aplikasi
- **Aplikasi Laravel**: http://localhost:8000
- **phpMyAdmin**: http://localhost:8080
  - Server: `mysql`
  - Username: `elmedic` (atau `root`)
  - Password: `secret`
  - Database: `elmedic_webpro`
- **Vite Dev Server**: http://localhost:5173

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
