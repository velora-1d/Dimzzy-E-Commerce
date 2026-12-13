<p align="center">
  <img src="docs/assets/velora-logo.jpg" alt="Velora ID" width="180" />
</p>

[Bahasa Indonesia](README.md) | [English](README.en.md)

# Velora E-Commerce

## Ringkasan

Toko daring dengan katalog, keranjang, kupon, dan integrasi pembayaran QRIS.

Velora ID, Your Digital Solution Partner. Bandung, Indonesia.

## Fitur

- Katalog, detail produk, keranjang, dan checkout

- Mini-game Ping Pong/Snake dan kupon berbasis skor

- Pengelolaan kupon, masa berlaku, dan batas penggunaan

- Pesanan, panel admin, dan integrasi YoGateway

## Tampilan aplikasi

Screenshot berikut berasal dari aplikasi berjalan dengan data demo lokal atau konten contoh bawaan repo. Gambar ini tidak membuktikan integrasi pembayaran, pesan, AI, atau layanan produksi telah diuji.

### Dashboard / beranda

![Velora E-Commerce: Dashboard / beranda](docs/assets/overview.png)

### Fitur utama

![Velora E-Commerce: Fitur utama](docs/assets/feature-main.png)

### Hasil / pengelolaan data

![Velora E-Commerce: Hasil / pengelolaan data](docs/assets/feature-result.png)

[Catatan verifikasi](docs/VERIFICATION.md) · [Sumber aset](docs/ASSET-SOURCES.md)

## Tech stack

![Velora E-Commerce: stack](docs/assets/stack-diagram.png)

| Komponen | Versi/rentang manifest |
|---|---|
| `tailwindcss` | `^4.0.0` |
| `vite` | `^7.0.7` |
| `php` | `^8.2` |
| `laravel/framework` | `^12.0` |

## Persyaratan sistem

Gunakan Node.js dan package manager yang kompatibel dengan package.json serta lockfile. Lingkungan preview lokal memakai Node.js 26.15.0; kegagalan dependency tetap dicatat, bukan dianggap jaminan kompatibilitas.

- PHP ^8.2; Composer 2; driver PDO sesuai database. Aktifkan ekstensi yang diperlukan composer.lock. Host preview memakai PHP 8.5.13.

- Database development/testing terpisah dan penyimpanan lokal; konfigurasi layanan eksternal hanya untuk fitur yang dipakai.

## Instalasi

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

## Environment

Tinjau seluruh .env.example sebelum menjalankan aplikasi. Jangan simpan kredensial di Git dan gunakan database pengujian khusus. Pengaturan utama mencakup:

- `APP_KEY`

- `APP_URL`

- `DB_CONNECTION`

- `DB_HOST`

- `DB_PORT`

- `DB_DATABASE`

- `DB_USERNAME`

- `DB_PASSWORD`

- `YOGATEWAY_API_KEY`

- `YOGATEWAY_BASE_URL`

Pengaturan storage, pesan, pembayaran, dan AI opsional tersedia pada template. Aktifkan hanya integrasi yang dibutuhkan deployment.

## Setup database

Siapkan database kosong yang terpisah. Tinjau migrasi, schema, dan seeder sebelum menjalankannya; buat baseline/backup agar perubahan demo dapat dipulihkan.

```bash
php artisan migrate
```

Buat pengguna demo melalui alur pendaftaran/seeder/provisioning yang tersedia dan periksa perannya. Jangan memakai data produksi untuk screenshot atau menjalankan reset/fresh seeder pada database produksi berisi data.

## Menjalankan aplikasi

```bash
php artisan serve
# Di terminal lain
npm run dev
```

Gunakan alamat lokal yang dicetak server development. Login dengan akun yang dibuat di lingkungan uji untuk membuka halaman yang dilindungi.

## Testing dan verifikasi

```bash
php artisan test
npm run build
```

Perintah di atas adalah pemeriksaan yang tersedia, bukan klaim bahwa semuanya lulus. Gunakan database pengujian terisolasi. Hasil preview aktual, blocker runtime, dan pemeriksaan yang dijalankan pada sesi ini dicatat dalam dokumen verifikasi.

## Deployment

Bangun aset frontend, arahkan web server ke public/, lalu atur HTTPS, APP_ENV=production, APP_DEBUG=false, application key unik, database, storage, dan worker bila diperlukan. Terapkan migrasi yang sudah ditinjau melalui prosedur rilis dengan backup.

## Troubleshooting

- Driver database tidak ditemukan: cocokkan ekstensi/driver dengan konfigurasi koneksi dan lingkungan testing.

- Tabel/kolom tidak ditemukan: periksa kesesuaian migrasi dengan schema aktif pada database demo kosong.

- Login tampil tetapi dashboard gagal: periksa akun, peran, sesi, konfigurasi tenant, dan akses database.

- Gambar atau CSS tidak termuat: periksa build, public/storage, sumber aset, dan konektivitas CDN.

## Lisensi dan atribusi

[COMMERCIAL-LICENSE.md](COMMERCIAL-LICENSE.md) memuat ketentuan komersial draft dengan status PENDING OWNER APPROVAL. Pertahankan lisensi open-source yang berlaku dan atribusi dalam [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).

Kredit penulis/kontributor yang dipertahankan dari README sebelumnya: Mahinu Tsmann Awawi.

Nama produk dan logo pihak ketiga tetap milik pemegangnya. Harga komersial dan persetujuan marketing masih tertunda; dokumentasi ini bukan sertifikasi hukum atau keamanan.

## Dukungan

Velora ID, Bandung, Indonesia.

- Website: https://ve-lora.my.id

- GitHub: https://github.com/velora-1d

- WhatsApp: https://wa.me/6285117776596

- Email: velora648@gmail.com
