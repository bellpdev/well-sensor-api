# Arsitektur dan keputusan pengembangan

```text
CSV (storage/app/*.csv atau storage/WELL_A.csv)
                |
       dataset:import [VALIDATE + DB TRANSACTION]
                |
     raw_well_datasets (unique well+type+sequence)
                |
     sensor:simulate [per well+mode cursor]
                |
   SensorSimulationService [DB transaction]
                |
     realtime_sensor_logs (indeks well+id, well+recorded_at)
                |
       SensorController (REST + polling)
                |
        Nuxt 3 dashboard / chart
```

## Keterbatasan yang disengaja

1. **Tidak ada WebSocket/SSE**. Polling `GET /stream?after_id=<id>` cocok untuk prototipe/small scale. Untuk ribuan klien, gunakan queue + broadcast gateway atau SSE, sambil mempertahankan REST history.
2. **Cursor persisten bukan distributed scheduling**. Transaksi dan `lockForUpdate` mencegah konflik dalam DB yang mendukung row locks untuk cursor yang sudah terbentuk. Jalankan satu `sensor:simulate` worker per `well+mode`; mencegah instance ganda secara lintas host memerlukan distributed lock / leader election. Di SQLite, lock row tidak setara dengan MySQL.
3. **Tabel `activity_predictions` dan `casing_predictions` bukan model AI aktif**. Belum ada API inference/pipeline ML; jangan menampilkan klaim akurasi prediksi tanpa pelatihan dan pengukuran terpisah.
4. **Retensi data belum otomatis**. Log yang tumbuh lama perlu partisi/arsip/purge job berdasarkan kebutuhan audit.
5. **Tidak ada sistem role/permission**. Semua pengguna Sanctum yang terautentikasi dapat melakukan mutasi API. Production membutuhkan authorization policy/roles dan audit trail tindakan operator.
6. **Data publik default untuk backward compatibility**. Set `SENSOR_PUBLIC_READS=false` sebelum mengakses data operasional internal di production.

## Desain data

- Company `hasMany` Well.
- Well `belongsTo` Company; `hasMany` RawWellDataset, RealtimeSensorLog, SensorSimulationCursor.
- RawWellDataset menyimpan input CSV (per tipe aktivitas + sequence).
- SensorSimulationCursor menyimpan `next_sequence`, unik per `well_id` & `activity_type`.
- RealtimeSensorLog menyimpan data pengamatan yang dilepas simulator, dengan waktu `recorded_at` saat emisi.
- `hklda` adalah alias API/import untuk `hookload` khusus casing trip, bukan kolom database terpisah.

## Prioritas langkah berikutnya

**P1 (production hardening)**: audit log perubahan, roles/permissions (operator/viewer/admin), pembatasan akses data per company, secrets manager, monitoring, backup, dan retention policy sensor.

**P2 (realtime skala besar)**: Redis queue, Horizon/supervisor, event broadcast melalui Laravel Reverb/WebSocket atau SSE, cache ringkasan dashboard dan strategi backpressure.

**P3 (analitik & AI)**: service ingestion sensor nyata (bukan simulator), data quality checks, anomaly alerts, agregasi interval waktu, serta service inference terpisah dengan versi model dan telemetry confidence.

## Catatan upgrade dari arsip awal

- Migrasi lama menciptakan `wells` sebelum `companies`; migrasi prasyarat baru membuat `companies` lebih awal. Migrasi lama perusahaan dilewati jika tabel sudah ada. Ini mempertahankan kompatibilitas dengan database yang telah terlanjur bermigrasi.
- Migrasi baru membuat tabel auth hanya jika belum ada. `down()` migrasi kompatibilitas sengaja tidak menghapus data autentikasi lama. Gunakan backup dan `migrate:fresh` hanya di DB uji ketika ingin reset total.
- `Company` sebelumnya belum mendefinisikan `wells` maupun `fillable`, sehingga endpoint company rusak. Kini sudah tersedia.
- Import lama menghapus data **sebelum** transaksi. Import baru menghapus dan menulis dalam satu transaksi agar dataset lama aman saat parsing gagal; bila sukses, cursor direset ke awal.
- Simulator lama menyimpan pointer hanya di memori; versi ini menyimpannya di DB, mendukung `--once` dan `--ticks`.
- Delete pada company/well kini HTTP 409 saat punya dependent records. Perilaku ini menghindari kehilangan data historis tak disengaja.
- Frontend lama yang mengirim POST tanpa token perlu menambahkan auth. GET sensor tetap publik secara default.
