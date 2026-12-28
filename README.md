# Sensor Realtime Simulator — Laravel 10 API

Backend simulasi data sensor drilling dan casing-trip untuk dashboard (misalnya Nuxt 3 / Nuxt UI). Aplikasi ini menyalin baris dari CSV yang telah diimport menjadi `realtime_sensor_logs` secara berkala, lalu frontend membaca data memakai **HTTP polling berbasis cursor**. Ini **bukan WebSocket/SSE**.

## Fitur

- CRUD perusahaan (companies) dan sumur (wells) dengan request validation, filter, pencarian, serta pagination opsional.
- Auth Sanctum untuk API mutasi; akun dibuat melalui CLI, bukan public registration.
- Sensor endpoint legacy tetap ada: `latest`, `logs`, `stream`, `history`.
- Endpoint tambahan `summary`, `export` CSV, `dashboard/overview`, dan `health`.
- CSV importer atomik: validasi header/numerik dan rollback jika gagal; bisa membaca `hookload` atau `hklda`.
- Simulator `drilling`/`casing_trip` dengan posisi dataset yang persisten (database cursor), pilihan well, dan opsi sekali jalan / sejumlah putaran.
- Migrasi kompatibilitas untuk company FK, tabel pengguna, token Sanctum, indeks dan cursor.
- Feature test (`tests/Feature`) dan contoh GitHub Actions CI.

## Persyaratan

PHP **8.1+**, Composer, ekstensi PHP `mbstring`, `openssl`, `pdo_mysql` (atau `pdo_sqlite` untuk SQLite), `dom`, `xml`, `xmlwriter`, dan database MySQL/MariaDB atau SQLite. Kode mengikuti dependency Laravel 10 dari arsip asli; **tidak otomatis melakukan major upgrade framework**.

## Menjalankan di lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` untuk DB MySQL, misalnya `DB_DATABASE=sensor_realtime_simulator`, `DB_USERNAME`, dan `DB_PASSWORD`, lalu buat database tersebut terlebih dahulu. Bila memakai SQLite, set `DB_CONNECTION=sqlite`, hapus/abaikan `DB_HOST` dan `DB_PORT`, buat file `database/database.sqlite`, serta gunakan ekstensi `pdo_sqlite`.

```bash
php artisan migrate
php artisan db:seed
php artisan user:create admin@example.com --name="Admin Sensor"
php artisan serve
```

CLI `user:create` meminta password secara tersembunyi (minimal 12 karakter). Akun demo **tidak di-seed otomatis** agar tidak ada kredensial default.

**Mengimpor CSV asli dari arsip:** file contoh `storage/WELL_A.csv` menggunakan `hklda`, sehingga cocok sebagai casing trip:

```bash
php artisan dataset:import WELL-001 WELL_A.csv --type=casing_trip
php artisan sensor:simulate --mode=casing_trip --well=WELL-001 --interval=2
```

Contoh untuk pengujian otomatis satu putaran:

```bash
php artisan sensor:simulate --mode=casing_trip --well=WELL-001 --once
php artisan sensor:simulate --mode=casing_trip --ticks=10 --interval=0.5
```

Jika memiliki CSV drilling lain, tempatkan di `storage/app/drilling.csv` dan jalankan `php artisan dataset:import WELL-001 drilling.csv --type=drilling`.

## Contoh API

```bash
# Endpoint publik (secara default untuk kompatibilitas):
curl http://127.0.0.1:8000/api/health
curl http://127.0.0.1:8000/api/wells
curl 'http://127.0.0.1:8000/api/wells/1/sensor/stream?after_id=0&limit=100'
curl 'http://127.0.0.1:8000/api/wells/1/sensor/summary?metric=md'

# Login (email pengguna dibuat dengan CLI):
curl -X POST http://127.0.0.1:8000/api/auth/login \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"admin@example.com","password":"ISI_PASSWORD_ANDA"}'

# Simpan data; gunakan data.token yang dikembalikan login:
curl -X POST http://127.0.0.1:8000/api/companies \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer ISI_TOKEN_ANDA' \
  -d '{"name":"Example Energy","code":"EEX-01"}'
```

**Catatan untuk frontend Nuxt:** untuk membaca stream, simpan nilai `next_cursor` dari response dan kirim sebagai `after_id` pada polling berikutnya. Jika `has_more=true`, lakukan polling berikutnya tanpa menunggu penuh untuk menghabiskan backlog. `stream` mengurutkan berdasarkan ID agar tidak melewatkan data saat timestamp sama. Batasi polling sesuai API rate limit (`60` request/menit per user/IP secara default).

Untuk Nuxt UI atau web frontend, akses token lebih aman dikelola melalui sesi httpOnly/BFF bila digunakan di production; jangan menanam token admin dalam source code, `.env` publik frontend, atau repositori.

Rincian endpoint dan contoh respons: **[docs/API.md](docs/API.md)**. Desain sistem, kompatibilitas dan roadmap: **[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)**.

## Testing

```bash
php artisan test
# atau
./vendor/bin/phpunit
```

`phpunit.xml` telah dikonfigurasi menggunakan **SQLite in-memory**. Install ekstensi `pdo_sqlite`, `mbstring`, `dom`, dan `xmlwriter` lebih dulu. Test mencakup company/well, auth, sensor stream dan statistik, validation, simulasi cursor serta rollback import.

## Keamanan dan migrasi proyek lama

- **Backup database produksi** sebelum `php artisan migrate`.
- Default `SENSOR_PROTECT_WRITES=true` menjaga POST/PATCH/PUT/DELETE. Jika backend lama mengakses CRUD tanpa token, sekarang harus login terlebih dahulu; `SENSOR_PROTECT_WRITES=false` hanya untuk demo lokal.
- Default `SENSOR_PUBLIC_READS=true` mempertahankan GET API agar tidak memutus frontend yang sudah ada. **Untuk produksi data internal, ubah menjadi `SENSOR_PUBLIC_READS=false`** sehingga GET sensor, daftar wells, company, dan dashboard membutuhkan Sanctum.
- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` unik, `CORS_ALLOWED_ORIGINS` spesifik, HTTPS dan hak database least privilege.
- ZIP rilis ini sengaja **tidak** membawa `.env` asli, database SQLite sebelumnya, session, cache, log runtime, atau direktori `vendor`. Jalankan `composer install` di komputer tujuan.
- Migrasi indeks unique baru mengasumsikan tidak ada duplicate `(well_id, activity_type, sequence_number)` di `raw_well_datasets`. Bersihkan duplikat lebih dulu jika database lama sudah mengandung duplikat.
- Company/well yang punya data terikat kini tidak dapat dihapus melalui API (HTTP 409), demi mencegah *cascade delete* tanpa sengaja.
- Aplikasi belum menyediakan job retensi log, event bus, monitoring terpusat, WebSocket, atau inferensi machine learning aktif. Tabel prediksi tetap ada untuk pengembangan berikutnya.

## Susunan utama

```text
app/
  Console/Commands/      # CSV import, simulator, pembuatan akun
  Http/Controllers/Api/   # CRUD, sensor API, auth, overview
  Http/Requests/          # validasi payload company/well
  Models/                 # relasi Eloquent dan casts
  Services/               # transaksi simulator dengan cursor persisten
config/sensor.php         # pengaturan keamanan dan ekspor
routes/api.php            # kontrak endpoint API
database/migrations/      # skema, indeks, dan autentikasi
tests/Feature/            # tes integrasi HTTP, auth, data
storage/WELL_A.csv        # dataset casing trip contoh dari arsip asli
docs/                    # spesifikasi API dan rencana arsitektur
```
# well-sensor-api
