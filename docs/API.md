# Referensi Sensor API

Base URL lokal: `http://127.0.0.1:8000/api`. Tambahkan header `Accept: application/json` untuk selalu menerima respons validasi berbentuk JSON. Semua operasi tulis memerlukan `Authorization: Bearer <token>` (kecuali `SENSOR_PROTECT_WRITES=false`). Bila `SENSOR_PUBLIC_READS=false`, endpoint GET juga perlu Bearer token, kecuali `/health`.

## Auth dan kesehatan

| HTTP | Path | Keterangan |
|---|---|---|
| `POST` | `/auth/login` | Body `email`, `password`, `device_name` opsional. Hasil `data.token`. Rate limit 5/min. |
| `POST` | `/auth/logout` | Revoke token pemanggil. |
| `GET` | `/user` | Pengguna token saat ini. |
| `GET` | `/health` | Liveness HTTP API, tidak mengetes DB. |
| `GET` | `/dashboard/overview` | Jumlah companies, wells, active/inactive, logs, latest_recorded_at. |

## Company dan Well

| HTTP | Path | Keterangan |
|---|---|---|
| `GET` | `/companies` | Filter `search`; `per_page` (1–100) opsional untuk pagination. |
| `POST` | `/companies` | `name` (wajib), `code` (unik). |
| `GET` | `/companies/{company}` | Detail dan daftar wells. |
| `PUT/PATCH` | `/companies/{company}` | Partial update dengan validasi keunikan. |
| `DELETE` | `/companies/{company}` | HTTP 409 bila masih punya wells. |
| `GET` | `/wells` | Filter `company_id`, `status`, `search`, `per_page`. |
| `POST` | `/wells` | `company_id`, `name`, `well_code`; `status` dan `section` opsional. |
| `GET` | `/wells/{well}` | Detail & company. |
| `PUT/PATCH` | `/wells/{well}` | Partial update; `section` didukung. |
| `DELETE` | `/wells/{well}` | HTTP 409 bila punya log/dataset. |

**Kompatibilitas pagination**: tanpa `per_page`, `data` adalah array seperti sebelumnya. Dengan `per_page`, `data` adalah paginator Laravel yang mengandung `data`, `total`, `current_page`, `last_page`, dll.

## Sensor

Semua path sensor di bawah prefix `/wells/{wellId}/sensor`.

| HTTP | Path | Parameter dan arti |
|---|---|---|
| `GET` | `/latest` | Record terbaru (`recorded_at DESC`, `id DESC`), HTTP 404 bila well ada tetapi kosong. |
| `GET` | `/logs?limit=100` | N log terbaru dengan urutan data output lama -> baru. Limit 1–500. |
| `GET` | `/stream?after_id=0&limit=100` | Polling data `id > after_id`, urut ID naik; limit 1–500. |
| `GET` | `/history?start_date=2026-10-01&end_date=2026-10-13&per_page=100` | Histori paginasi; tambahan `date`, `activity_type=drilling/casing_trip`; `per_page` 1–200. |
| `GET` | `/summary?metric=md` | `count`, `min`, `max`, `avg`, dan `latest`; filter tanggal/aktivitas sama seperti history. |
| `GET` | `/export?activity_type=casing_trip` | Unduh CSV terfilter; streaming chunk, maksimum `SENSOR_MAX_EXPORT_ROWS` (default 100000). |

Metric yang diperbolehkan: `blockpos`, `bitdepth`, `md`, `hookload`, `mudflowin`, `rop`, `rpm`, `torqa`, `stppress`, `woba`, `speeddown`, `speedup`.

Contoh respons `GET /wells/1/sensor/stream?after_id=123&limit=2`:

```json
{
  "status": "success",
  "total": 2,
  "next_cursor": 125,
  "has_more": true,
  "data": [
    { "id": 124, "well_id": 1, "md": 345.5, "activity_type": "drilling" },
    { "id": 125, "well_id": 1, "md": 346.2, "activity_type": "drilling" }
  ]
}
```

Baris di atas disingkat; payload sesungguhnya tetap menyertakan metadata company/well, sensor lainnya, `hklda` alias untuk `hookload`, dan timestamps. `next_cursor` tetap sama dengan `after_id` saat polling kosong. Jangan menggunakan timestamp sebagai cursor incremental karena beberapa record bisa memiliki timestamp identik.

### Contoh Nuxt 3 polling

```ts
const config = useRuntimeConfig()
const wellId = 1
let afterId = 0

async function pollSensor() {
  const result = await $fetch<{
    next_cursor: number
    has_more: boolean
    data: Array<{ id: number; md: number; recorded_at: string }>
  }>(`/api/wells/${wellId}/sensor/stream`, {
    baseURL: config.public.apiBase,
    query: { after_id: afterId, limit: 100 }
  })

  // Proses data di sini (append ke chart, deduplicate by id).
  afterId = result.next_cursor
  return result.has_more
}
```

Gunakan lifecycle Vue/Nuxt untuk memanggil `pollSensor` setiap beberapa detik, dengan `clearInterval` saat unmount, dan tangani error jaringan/backoff. Untuk produksi, gunakan endpoint privat + autentikasi sesuai arsitektur keamanan aplikasi.

## Respons error

- `401`: token tidak ada/tidak valid.
- `404`: resource tidak ada (atau latest log kosong).
- `409`: penghapusan berisiko menghapus data terikat.
- `422`: validasi parameter/body gagal; Laravel mengembalikan `message` dan `errors`.
- `429`: rate limit dilampaui.

Endpoint `stream` adalah HTTP biasa. Tidak ada koneksi streaming persist atau broadcast dalam implementasi saat ini.
