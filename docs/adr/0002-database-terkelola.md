# 0002 · Memilih PostgreSQL 17 Terkelola Serverless (Neon) sebagai Basis Data Utama

**Status:** Diusulkan · **Tanggal:** 2026-12-06  
**Penyusun:** Jessica Mutiara Indah Sari Kasea (`25161562005` · Anggota 4)  
**Rujukan:** [docs/kebutuhan.md](../kebutuhan.md) · [docs/keputusan.md](../keputusan.md)

## Konteks

Portal Berita Kampus (Kasus 10, **PTS / PSE Lingkup Privat**) menyimpan data terstruktur pada PostgreSQL 17 (`users`, `artikel_berita`, `berkas`, `jobs`, `notifikasi`) sementara berkas foto (`~300 KB/foto`, `~1,04–3,13 GB/tahun`) dipisah ke object storage S3:
- **Beban & Koneksi:** Operasi terdiri atas **95%–98%** baca (`GET`) dan **2%–5%** tulis (`POST`/`PATCH`/`DELETE`), dengan lonjakan *viral burst* **`50–100 RPS`** (`10.000` pengguna/hari; baku P9 `20–200 RPS`). Tanpa *connection pooling* dan cache rute `publik`, beberapa replika aplikasi (`2–6` replika) akan cepat menghabiskan batas koneksi PostgreSQL dan memicu error `502`/`503`.
- **Pertumbuhan Data 1 Tahun (+ Backup):** Berdasarkan hitungan operasional [docs/kebutuhan.md](../kebutuhan.md#L139-L158), penambahan baris DB (`~5 KB/artikel` + indeks & overhead `2,5×`) hanya **`~50–70 MB/tahun`** (`~3.650` artikel) pada `1.000` pengguna/hari dan **`~140–180 MB/tahun`** (`~10.950` artikel) pada `10.000` pengguna/hari. Dengan rumus kapasitas disk baku P9 B.3 (termasuk cadangan pertumbuhan umum & **backup `2×`**), total kebutuhan disk 1 tahun adalah **`~12,2 GB`** (`1.000` pengguna) hingga **`~120,2 GB`** (`10.000` pengguna).
- **Tim & Regulasi:** Dikelola oleh **5 mahasiswa**. Tabel `users` menyimpan data pribadi umum penulis/redaksi sehingga menurut **C.1 (UU PDP 27/2022 + PP 33/2026 & PP 71/2019 Pasal 21)** wajib memakai enkripsi *in-transit* (`?sslmode=require`), isolasi akses, dan perjanjian pemrosesan data (DPA) yang jelas.

## Keputusan

Tim memilih **PostgreSQL 17 terkelola serverless melalui Neon** (`aws-ap-southeast-1` Singapore) dengan endpoint *connection pooler* (`?sslmode=require`) untuk produksi dan praktikum cloud, melengkapi paket **Alternatif 1** (skor tertinggi **`4,40`**). Strategi ini menampung pertumbuhan DB aktual (`50–180 MB/tahun`) di tier gratis saat fase awal (`$0`), menyediakan backup/PITR otomatis tanpa administrasi VM manual, serta kompatibel penuh dengan kontrak `DATABASE_URL` starter Laravel 13.

## Alternatif yang Ditolak

| Alternatif | Skor Matriks (C.4) | Alasan Ditolak |
|---|---:|---|
| **Self-hosted PostgreSQL 17 di IaaS VM** *(bagian dari Alt 2)* | **3,40** *(K4: 3/5)* | Tim kecil 5 orang harus mengelola sendiri konfigurasi backup harian, *point-in-time recovery*, patching keamanan, *connection pooler* (PgBouncer), dan failover; rawan gagal saat lonjakan 50–100 RPS. |
| **Managed DB Selalu-Nyala 24/7** *(Cloud SQL / Amazon RDS pada Alt 3 & Alt 4)* | **3,75** (Alt 3) · **3,25** (Alt 4) *(K4: 4/5)* | Tidak menyediakan tier gratis permanen dan mengenakan biaya tetap sejak hari pertama (`~$15–$60/bln` untuk 1k user hingga `~$65–$130/bln` untuk 10k user), kurang efisien untuk volume DB awal `50–180 MB/tahun` dan trafik dasar `~0,06 RPS`. |
| **Database tanpa enkripsi TLS atau tanpa kejelasan DPA/Region** | **`GUGUR` (C.1)** | Melanggar syarat mutlak keamanan pemrosesan data pribadi `users` (UU PDP + PP 33/2026) sehingga langsung digugurkan sebelum penilaian matriks. |

## Konsekuensi

- **`(+)` Tahan *viral burst* & aman secara regulasi:** *Connection pooling* bawaan Neon mencegah kelelahan koneksi saat aplikasi melakukan *scale-out*, sedangkan `?sslmode=require` memenuhi kewajiban enkripsi *in-transit* C.1.
- **`(+)` Efisiensi biaya & operasional:** Volume DB `50–180 MB/tahun` masuk dalam kuota gratis Neon saat pengembangan (`$0`) dan terkelola otomatis (backup/PITR, tanpa patching OS) untuk skala produksi (`~$5–$19/bln` di 1k user, `~$39–$78/bln` di 10k user).
- **`(-)` *Cold start* & batas kuota tier gratis:** Jika compute Neon berstatus *auto-suspend* pada tier gratis saat trafik malam sepi (`~0,06 RPS`), hit pertama ke rute dinamis mengalami jeda bangun singkat (sehingga perlu *keep-alive* `/health` atau paket *always-on* di produksi).
- **`(-)` Ketergantungan fitur & *exit plan*:** Fitur *branching* dan string pooler Neon bersifat spesifik vendor. Risiko *lock-in* dimitigasi karena skema tetap PostgreSQL 17 standar via `DATABASE_URL` dan migrasi Laravel; jika biaya melewati batas atau butuh region Jakarta, tim dapat melakukan `pg_dump` dan `pg_restore` ke **Cloud SQL (`asia-southeast2`)**, **Amazon RDS (`ap-southeast-3`)**, atau **DigitalOcean Managed PostgreSQL (`SGP1`)**.
