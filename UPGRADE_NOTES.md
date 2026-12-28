# Ringkasan Perubahan dari Versi Awal

| Area | Sebelum | Sesudah |
|---|---|---|
| Model Company | Relasi `wells` dan `fillable` tidak ada | Diperbaiki agar CRUD berjalan |
| DB migration | FK well menuju tabel yang baru dibuat belakangan | Migration prerequisite untuk companies |
| Authentication | CRUD bisa ditulis tanpa login | Sanctum login/logout, token, pembuatan user CLI |
| Sensor stream | Tanpa validasi limit/cursor | Cursor `next_cursor`, `has_more`, validasi, deterministik |
| History | Parameter tanggal tanpa validasi | Filter tanggal/aktivitas + pagination terkontrol |
| Analytics | Tidak tersedia | Summary min/max/avg, overview dashboard |
| Export | Belum ada | CSV chunked dengan limit |
| Simulator | Pointer hilang saat restart | Cursor persisten per well+aktivitas |
| CLI simulator | Selalu `while(true)` | `--once`, `--ticks`, `--well`, interval pecahan |
| CSV | Delete sebelum transaksi, numeric invalid diterima sebagai 0 | Atomic replace, error jelas, rollback, cek header dan numerik |
| Delete | Cascade berisiko kehilangan histori | HTTP 409 jika masih ada dependent data |
| Tests | Contoh Laravel | Feature test API, auth, cursor, import rollback |
| Docs | README template | Panduan instalasi, kontrak API, contoh Nuxt, arsitektur |

**Catatan penting**: Tidak ada klaim bahwa sistem ini sudah memiliki push realtime WebSocket, RBAC multi-tenant, scheduler terdistribusi atau AI prediction. Itu merupakan pengembangan tahap berikutnya dan ditulis terpisah di `docs/ARCHITECTURE.md`. API baca tetap publik secara default untuk kompatibilitas; set `SENSOR_PUBLIC_READS=false` di produksi.

**Validasi sebelum rilis**: seluruh file PHP telah dicek sintaks dan `php artisan route:list` berhasil memuat rute. Tes database harus dijalankan di lingkungan yang menyediakan ekstensi PHP `PDO SQLite`, `mbstring`, `dom`, dan `xmlwriter`; lingkungan pemeriksaan ZIP tidak menyediakannya sehingga tidak boleh dianggap lulus tes integrasi otomatis.
