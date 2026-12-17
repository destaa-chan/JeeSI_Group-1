# JeeSI (Job Seeker SI)

## Deskripsi
JeeSI adalah aplikasi berbasis web yang membantu perusahaan mencari dan merekrut calon pekerja dari data alumni. Alumni dapat mengelola profil dan portofolio serta melamar lowongan, sedangkan Admin memverifikasi lowongan sebelum dipublikasikan.

## Fitur Utama
| Peran | Fitur |
|---|---|
| Alumni | Login, kelola profil, unggah portofolio, lihat dan lamar lowongan, pantau lamaran |
| Perusahaan | Login, kelola profil, kelola lowongan, tinjau lamaran dan ubah statusnya |
| Admin | Login, menyetujui atau menolak lowongan |

## Anggota Tim
| Nama | NIM | Peran |
|---|---|---|
| Adelia Isra Ekaputri | 10241004 | Front-end Developer |
| Desta Rifqi Aunur Rahman | 10241020 | Front-end Developer |
| Devina Dian Saputri | 10241022 | Back-end Developer |
| Laudya Aprilia Khoirum | 10241038 | Back-end Developer |

## Teknologi
- PHP 8.4.1 atau lebih baru dan Laravel 12
- Blade, CSS, Tailwind CSS, dan Vite
- SQLite (bawaan) atau MySQL
- PHPUnit
- Git dan GitHub

## Struktur Proyek
```
JeeSI_Group-1/
├── app/            # Controller, Model, Middleware, dan Request
├── config/         # Konfigurasi aplikasi
├── database/       # Migration, factory, dan seeder
├── docs/
│   ├── SDD/        # Dokumen desain perangkat lunak
│   └── STD/        # Dokumen uji perangkat lunak
├── public/         # Titik masuk aplikasi web
├── resources/      # View Blade, CSS, dan JavaScript
├── routes/         # Definisi route
├── tests/          # Pengujian PHPUnit
├── .env.example    # Contoh konfigurasi lokal
└── README.md
```

## Persiapan
Pastikan Git, PHP 8.4.1 atau lebih baru, Composer, serta Node.js dan NPM sudah terpasang.

1. Clone repository.
   ```bash
   git clone https://github.com/destaa-chan/JeeSI_Group-1.git
   cd JeeSI_Group-1
   ```
2. Pasang dependensi.
   ```bash
   composer install
   npm install
   ```
3. Salin `.env.example` menjadi `.env`, lalu buat application key.
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Siapkan database. Secara bawaan proyek memakai SQLite. Untuk MySQL, buat database kosong lalu sesuaikan variabel `DB_*` di `.env`.
   ```bash
   php artisan migrate --seed
   ```
   Jika diminta membuat file SQLite, pilih `yes`.
5. Buat tautan penyimpanan agar berkas portofolio dapat dibuka.
   ```bash
   php artisan storage:link
   ```
6. Build aset dan jalankan server.
   ```bash
   npm run build
   php artisan serve
   ```
7. Buka http://127.0.0.1:8000.

## Akun Uji
Tersedia setelah seeder dijalankan. Hanya untuk pengembangan lokal.

| Peran | Username | Email | Password |
|---|---|---|---|
| Admin | `admin` | `admin@gmail.com` | `password` |
| Perusahaan | `perusahaan` | `perusahaan@gmail.com` | `password` |
| Alumni | `mahasiswa` | `mahasiswa@gmail.com` | `password` |

## Pengujian
```bash
php artisan test --filter=JeeSIWhiteBoxTest
```

## Struktur Dokumentasi
- `docs/SDD`: dokumen desain perangkat lunak
- `docs/STD`: dokumen pengujian perangkat lunak

## Alur Kolaborasi
1. Ambil perubahan terbaru: `git pull`
2. Kerjakan tugas pada branch masing-masing.
3. Periksa perubahan, lalu stage dan commit dengan pesan yang jelas.
4. Push branch dan buat Pull Request ke `main`.

## Project Progress
Fitur autentikasi, profil dan portofolio alumni, lowongan, verifikasi admin, serta lamaran telah tersedia. Pengembangan dilakukan secara kolaboratif menggunakan Git dan GitHub.

## Catatan
- Jangan commit file `.env` atau kredensial asli.
- Petunjuk instalasi dan penggunaan diperbarui sesuai perkembangan proyek.