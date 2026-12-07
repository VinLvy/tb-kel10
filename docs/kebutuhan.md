# Analisis Kebutuhan — Portal Berita Kampus (Kasus 10)

> **Kelompok:** 10 (`tb-kel10`)  
> **Kasus 10:** Portal Berita Kampus *(artikel dan foto; sesekali satu berita dibaca puluhan ribu orang)*  
> **Basis Aplikasi:** Laravel 13 (PHP 8.4) + PostgreSQL 17 (`hannyprastya/tb-laravel`)  
> **Penyusun Bagian 1–3:** Davin Putra Fibrian (`25161562074`) · *Branch `davin/kebutuhan-awal` (termasuk penyelarasan format P9 B.1–B.3)*  
> **Penyusun Bagian 4–5:** Ahmad Elifia Ashari (`25161562070`) · *Akan dilengkapi pada branch `a1/kebutuhan`*

---

## 1. Latar Belakang, Aktor & Baseline Starter

### 1.1 Latar Belakang Masalah
Unit kegiatan pers mahasiswa dan tim humas kampus membutuhkan portal berita terpusat untuk mempublikasikan artikel kegiatan, pengumuman akademik, prestasi mahasiswa, serta dokumentasi foto liputan. Tantangan utama sistem berita kampus bukan kompleksitas transaksi harian, melainkan **karakteristik beban baca yang sangat timpang dan mendadak (*read-heavy & bursty*)**:

1. **Lonjakan trafik sesaat (*viral spike*):** Pada kondisi normal, portal hanya diakses ratusan hingga seribu pembaca per hari. Namun saat terbit berita penting atau viral (misalnya jadwal KRS/wisuda, pengumuman beasiswa, atau kejadian mendadak di kampus) dan tautannya dibagikan melalui grup pesan/media sosial, puluhan ribu pembaca dapat membuka halaman artikel dan foto yang sama dalam hitungan menit.
2. **Ketahanan koneksi database:** Jika setiap permintaan pembaca langsung melakukan query ke PostgreSQL tanpa pemisahan rute baca-saja dan *caching*, jumlah koneksi database serta worker Apache (`MaxRequestWorkers`) akan cepat jenuh dan menyebabkan error `502`/`503`.
3. **Penyimpanan media bersifat persisten:** Foto berita tidak boleh disimpan di *filesystem* lokal container karena container pada layanan cloud modern (Render maupun pod Kubernetes) bersifat sementara (*ephemeral*). Foto harus ditempatkan di *object storage* kompatibel S3.

### 1.2 Aktor & Pola Penggunaan
| Aktor | Peran Utama | Kebutuhan Akses |
|---|---|---|
| **Pembaca Publik** | Membaca daftar berita terbaru, membuka detail artikel, melihat foto liputan, dan mengakses feed JSON publik. | Tanpa login (`GET` baca-saja pada grup `publik` dan `api`). |
| **Penulis / Redaksi Kampus** | Masuk ke sistem, menulis/mengedit/menghapus berita, serta mengunggah foto sampul atau lampiran berita. | Wajib login + sesi + token CSRF (grup `web` + `auth` Laravel Breeze). |
| **Administrator / Tim Operasional** | Memantau kesehatan aplikasi (`/health`, `/healthz`), metrik/alert observabilitas, serta menjalankan pemulihan dan *backup*. | Akses endpoint observabilitas/healthcheck dan platform deploy. |

### 1.3 Baseline Starter (`tb-laravel`)
Pengukuran baseline dilakukan pada stack starter Docker Compose standar ([docker-compose.yml](../docker-compose.yml)) yang menjalankan 5 service (`app`, `worker`, `scheduler`, `db`, `floci`) dengan pengaturan bawaan (`WORKERS=4`, `memory_limit=256M`, `opcache.enable=1` di [web/docker/php.ini](../web/docker/php.ini)), diukur pada `2026-12-04 21:20 WIB` melalui Docker Desktop lokal (alokasi memori host `7.612 GiB`).

#### Pemakaian Resource Container (`docker stats --no-stream` dalam kondisi idle)
| Container | Service | CPU % | Mem Usage / Limit | Mem % | Net I/O | Block I/O | PIDS |
|---|---|---|---|---|---|---|---|
| `tb-kel10-app-1` | Apache + PHP 8.4 | `3.29%` | `54.61 MiB / 7.612 GiB` | `0.70%` | `15.1 kB / 22.3 kB` | `41.7 MB / 471 kB` | `2` |
| `tb-kel10-worker-1` | `php artisan queue:work` | `0.00%` | `32.74 MiB / 7.612 GiB` | `0.42%` | `19.7 kB / 23.6 kB` | `0 B / 463 kB` | `1` |
| `tb-kel10-scheduler-1` | `php artisan schedule:work` | `0.11%` | `30.11 MiB / 7.612 GiB` | `0.39%` | `1.04 kB / 126 B` | `0 B / 463 kB` | `1` |
| `tb-kel10-db-1` | `postgres:17-alpine` | `0.26%` | `57.66 MiB / 7.612 GiB` | `0.74%` | `48.1 kB / 33.4 kB` | `39.7 MB / 53.5 MB` | `7` |
| `tb-kel10-floci-1` | `floci:2.4.0` (S3 & SQS lokal) | `2.29%` | `26.77 MiB / 7.612 GiB` | `0.34%` | `3.81 kB / 1.03 kB` | `0 B / 12.3 kB` | `51` |

Total konsumsi RAM kelima container starter saat *idle* adalah sekitar **`201,89 MiB`** (komponen `app` sendiri hanya memakai `54,61 MiB`, jauh di bawah batas `384 MiB` pada konfigurasi awal Kubernetes).

### 1.4 Lima Pertanyaan Workload (P9 B.1)
1. **Jenis workload:** **Web** (utama: pembacaan daftar/detail berita, API JSON publik, serta panel login redaksi) dan **Batch / Asinkron** (worker antrean `php artisan queue:work` serta penjadwal `php artisan schedule:work` untuk rekap harian).
2. **Pola beban:** **Lonjakan (*bursty* / viral spike)** — stabil rendah pada kondisi harian (~500 pembaca/hari), namun melonjak tajam dan singkat ketika satu berita penting/viral dibagikan serentak.
3. **Waktu puncak & rasio puncak ÷ beban biasa:** Puncak reguler terjadi pada jam aktif kampus (`07.30–16.30 WIB`), sedangkan puncak ekstrem terjadi 10–60 menit setelah berita penting terbit (mis. pengumuman KRS, wisuda, atau beasiswa). Dengan rata-rata harian `~0,06–0,58 RPS` dan *burst* viral `~20–100 RPS`, rasio **puncak ÷ beban biasa ≈ 35× sampai >100×**.
4. **Sumber daya yang paling dulu habis:** **CPU (worker PHP/Apache) dan koneksi database PostgreSQL** pada permintaan baca dinamis, disusul **bandwidth jaringan keluar (*egress*)** jika foto berita belum di-cache. Pada setelan bawaan `WORKERS=4`, lonjakan permintaan tanpa cache akan mengantrekan worker (`MaxRequestWorkers`) lebih dulu sebelum disk penuh.
5. **Strategi kapasitas:** Kombinasi **caching reverse proxy** (`Cache-Control: public, max-age=60` pada grup rute `publik`), **auto scaling** horizontal container aplikasi (`2–6` replika pada Kubernetes HPA), dan **antrean asinkron** untuk tugas penulisan/notifikasi non-kritis.

#### Waktu Respon Endpoint Starter (`curl -w "%{time_total}s"`)
| Endpoint | Grup Rute | Status HTTP | Waktu Respon (`time_total`) | Catatan |
|---|---|---|---|---|
| `GET /` | `web` (sesi + DB) | `200` | `0.065032s` (~`65,0 ms`) | Hit pertama setelah container menyala (inisialisasi sesi & worker) |
| `GET /tamu` | `publik` (baca-saja) | `200` | `0.016408s` (~`16,4 ms`) | Tanpa sesi & cookie |
| `GET /api/tamu` | `api` (JSON) | `200` | `0.014573s` (~`14,6 ms`) | Payload JSON daftar buku tamu |
| `GET /health` | `sehat` (cek DB) | `200` | `0.013149s` (~`13,1 ms`) | Mengembalikan `{"status":"ok","db":"ok"}` |
| `GET /healthz` | `sehat` (liveness) | `200` | `0.005956s` (~`6,0 ms`) | Tanpa query DB |

---

## 2. Pola Beban & Asumsi Ukuran Request, Database, dan Storage

### 2.1 Pola Beban Trafik
1. **Rasio Baca vs Tulis:** Sekitar **95%–98%** permintaan merupakan operasi baca (`GET` daftar berita, detail artikel, API JSON, dan pengambilan foto), sedangkan **2%–5%** merupakan operasi tulis (`POST`/`PATCH`/`DELETE` artikel dan unggah foto oleh penulis login).
2. **Distribusi Harian:** Trafik reguler memuncak pada jam aktif kampus (07.30–16.30 WIB), lalu menurun pada malam hari.
3. **Lonjakan Viral (Kasus 10):** Saat satu berita utama dibagikan serentak, **30%–40% trafik harian dapat masuk dalam jendela 10 menit** ke 1–2 URL berita yang sama. Karena halaman daftar dan baca berita berada di grup `publik` (tanpa cookie sesi/CSRF, memakai header `Cache-Control: max-age=60, public`), reverse proxy Nginx ([deploy/compose/nginx.conf](../deploy/compose/nginx.conf)) atau cache HTTP dapat menyerap lonjakan tersebut tanpa meneruskan seluruh hit ke PHP dan PostgreSQL.

### 2.2 Asumsi Ukuran Request & Response
Mengacu pada konfigurasi starter ([web/docker/php.ini](../web/docker/php.ini), [BerkasController.php](../web/app/Http/Controllers/BerkasController.php), dan [web/KASUS.md](../web/KASUS.md)):

| Jenis Permintaan | Grup Rute | Perkiraan Ukuran Request | Perkiraan Ukuran Response | Keterangan |
|---|---|---|---|---|
| `GET /health` & `/healthz` | `sehat` | `~0,3 KB` | `< 0,5 KB` | Payload JSON status kesehatan aplikasi & DB |
| `GET /berita` (daftar berita) | `publik` | `~0,5 KB` | `~15–25 KB` (HTML) | Maks. 20 berita terbaru; aset CSS/JS di-cache browser |
| `GET /berita/{slug}` (baca berita) | `publik` | `~0,5 KB` | `~20–30 KB` (HTML) | Teks artikel ~1.000–1.500 kata + metadata foto |
| `GET /api/berita` (JSON publik) | `api` | `~0,4 KB` | `~5–8 KB` (JSON) | Ringkasan maks. 20 berita terbaru untuk k6/klien |
| `POST /berita` (tulis + foto) | `web` + `auth` | `~4 KB` – `2 MB` | `~1 KB` (302 redirect) | Batas unggahan aplikasi `max:2048` (`2 MB`, `jpg/jpeg/png/pdf`) |
| Unduhan foto berita (`s3`) | `signed` / `s3` | `~0,5 KB` | `~300 KB` (rata-rata) | Foto terkompresi ~200–400 KB; batas keras `2 MB` |

### 2.3 Asumsi Ukuran Baris Database (PostgreSQL 17)
Estimasi per baris berikut sudah memperhitungkan *tuple header* PostgreSQL (~24 byte) dan margin indeks B-tree:

| Tabel | Perkiraan Ukuran / Baris | Fungsi dalam Kasus 10 |
|---|---|---|
| `users` | `~0,5 KB` | Akun penulis/redaksi (Breeze) |
| `artikel_berita` *(rencana modul Kasus 10)* | `~5 KB` (`4–6 KB`) | Judul, slug, ringkasan, isi teks artikel, path foto `s3`, status terbit, timestamp |
| `berkas` *(metadata lampiran)* | `~0,5 KB` | Metadata file (`user_id`, `nama_tampil`, `path`, `mime`, `ukuran`) |
| `jobs` & `notifikasi` | `~0,75 KB` | Antrean job asinkron & log notifikasi idempoten |

### 2.4 Parameter Asumsi Kapasitas (Rumus P9 B.2)
Untuk menghitung kebutuhan server secara standar (`1.000` dan `10.000` pengguna) sesuai rumus P9 B.2–B.3, berikut asumsi baseline yang dipakai:

| Asumsi | Nilai | Sumber / Alasan |
|---|---|---|
| Pengguna bersamaan saat puncak | `10%` | Asumsi standar beban jam sibuk kampus; skenario lonjakan viral ekstrem (`40%` dalam 10 menit) dianalisis terpisah di Subbagian 3.3 |
| Jeda antar request | `5 detik` | Rata-rata pembaca membuka daftar lalu mengeklik detail artikel/foto setiap ~5 detik |
| Waktu CPU per request | `50 ms` (`0,05 dtk`) | **Asumsi** (P9 B.2) — pengukuran pada Subbagian 1.3 masih kondisi *idle* dan `curl` tunggal (`16,4 ms` pada `/tamu`), belum memakai beban `ab`/k6 penuh |
| RAM aplikasi saat dibebani | `350 MB` | **Asumsi** berdasar baseline *idle* `app` (`54,61 MiB`) ditambah 4 worker Apache + PHP aktif (`WORKERS=4`) dan `opcache.memory_consumption=128 MB` ([php.ini](../web/docker/php.ini)) |
| RAM OS per mesin | `500 MB` | Nilai standar overhead sistem operasi container/host (P9 B.3) |
| Ukuran satu halaman | `25 KB` (HTML) / `325 KB` (+1 foto) | Rata-rata payload HTML/API dari Tabel 2.2 (`~25 KB`), atau `~325 KB` bila 1 foto sampul (`300 KB`) ikut dimuat tanpa cache |
| Data per pengguna per bulan | `0,5 MB` | Akumulasi proporsional artikel, foto liputan, metadata DB, dan log notifikasi/audit per pengguna aktif; data awal diasumsikan `100 MB` (`0,1 GB`) |
| Headroom | `30%` | Cadangan menghadapi *micro-burst* agar utilisasi puncak tetap di kisaran ~70–77% (P9 B.3) |

---

## 3. Estimasi Kapasitas (1.000 vs 10.000 Pengguna)

### 3.1 Tabel Kebutuhan Baku (Rumus P9 B.3)
| Kebutuhan | 1.000 Pengguna | 10.000 Pengguna | Catatan Arsitektur Kasus 10 |
|---|---|---|---|
| **Bersamaan saat puncak** | `100` pengguna | `1.000` pengguna | `10%` dari total pengguna |
| **Request per detik (RPS)** | `20 RPS` | `200 RPS` | `Bersamaan ÷ 5 detik` |
| **vCPU (+ headroom 30%)** | `2 vCPU` (1 mesin) | `4 × 4 vCPU` (`16 vCPU` total) | Dapat ditekan drastis jika rute `publik` di-cache Nginx |
| **RAM (+ OS + headroom 30%)** | `2 GB` (1 mesin) | `4 × 2 GB` (`8 GB` total) | Dibulatkan ke ukuran standar `1, 2, 4, 8 GB` per mesin |
| **Disk 1 tahun (+ backup 2×)** | `~12,2 GB` (`~13 GB`) | `~120,2 GB` (`~121 GB`) | Mayoritas pertumbuhan berada di object storage foto (S3) |
| **Bandwidth puncak (HTML app)** | `4 Mbps` | `40 Mbps` | Bila foto `300 KB` belum ter-cache CDN/browser: `52 Mbps` / `520 Mbps` |

**Langkah hitungan runtut (P9 B.3):**
- **Skenario 1.000 pengguna:**
  1. `Bersamaan` = `1.000 × 10%` = **`100` pengguna**
  2. `RPS` = `100 ÷ 5 detik` = **`20 RPS`**
  3. `vCPU kerja` = `20 × 0,05 detik` = `1,0 vCPU` → `+ headroom 30%` = `1,0 × 1,3` = `1,3` → dibulatkan ke **`2 vCPU`**
  4. `RAM` = `(350 MB + 500 MB) × 1,3` = `850 × 1,3` = `1.105 MB` (`~1,11 GB`) → dibulatkan ke **`2 GB`** (1 mesin)
  5. `Disk 1 tahun` = `0,1 GB + (1.000 × 0,5 MB × 12)` = `6,1 GB` → `+ backup (×2)` = **`12,2 GB`**
  6. `Bandwidth puncak` = `20 × 25 KB × 8` = `4.000 Kbps` = **`4 Mbps`** (atau `20 × 325 KB × 8 = 52 Mbps` jika foto tanpa cache)
- **Skenario 10.000 pengguna:**
  1. `Bersamaan` = `10.000 × 10%` = **`1.000` pengguna**
  2. `RPS` = `1.000 ÷ 5 detik` = **`200 RPS`**
  3. `vCPU kerja` = `200 × 0,05 detik` = `10,0 vCPU` → `+ headroom 30%` = `10,0 × 1,3` = `13,0` → dibagi ke **`4 × 4 vCPU`**
  4. `RAM` = `(350 MB + 500 MB) × 1,3` per mesin = `1.105 MB` → dibulatkan ke **`2 GB` per mesin** (`4 × 2 GB`)
  5. `Disk 1 tahun` = `0,1 GB + (10.000 × 0,5 MB × 12)` = `60,1 GB` → `+ backup (×2)` = **`120,2 GB`**
  6. `Bandwidth puncak` = `200 × 25 KB × 8` = `40.000 Kbps` = **`40 Mbps`** (atau `200 × 325 KB × 8 = 520 Mbps` jika foto tanpa cache)

### 3.2 Estimasi Operasional Spesifik Portal Berita Kampus
Perhitungan di bawah memakai pola akses harian Portal Berita Kampus: setiap pengunjung aktif harian membaca rata-rata **5 halaman/API berita** (`~25 KB/response` HTML/JSON) dan memuat **5 foto berita** (`~300 KB/foto`) per hari, dengan skenario viral ekstrem (40% pembaca masuk dalam 10 menit ke 1–2 URL berita yang sama).
- **Skenario 1.000 pengguna/hari (operasional normal):**
  - Total permintaan aplikasi (HTML/API): `1.000 × 5 = 5.000 req/hari` (rata-rata 24 jam ≈ `0,06 RPS`).
  - Beban puncak jam sibuk (asumsi 30% trafik masuk dalam 15 menit = `1.500 req / 900 s`): **`~1,7 RPS`** (dengan *micro-burst* saat rilis berita **`~3–5 RPS`**).
  - Bandwidth HTML/API: `5.000 × 25 KB ≈ 122 MB/hari` (**`~3,6 GB/bulan`**).
  - Bandwidth foto S3 (sebelum cache browser): `5.000 × 300 KB ≈ 1,43 GB/hari`.
  - Produksi berita baru: `~10 artikel/hari` = `3.650 artikel/tahun` → data artikel `3.650 × 5 KB ≈ 18,25 MB/tahun`; termasuk tabel pendukung, indeks, dan overhead PostgreSQL (`~2,5×`) ≈ **`~50–70 MB/tahun`**.
  - Penyimpanan foto S3 (1 tahun, 1 foto/artikel): `3.650 × 300 KB ≈ 1,04 GB/tahun`.

- **Skenario 10.000 pengguna/hari (skenario 1 berita viral dibaca puluhan ribu orang):**
  - Total permintaan aplikasi (HTML/API): `10.000 × 5 = 50.000 req/hari` (rata-rata 24 jam ≈ `0,58 RPS`).
  - Beban puncak saat berita viral (asumsi 40% pembaca = `4.000 pengguna` mengakses berita yang sama dalam 10 menit/`600 s`, rata-rata `3 request`/sesi = `12.000 req / 600 s`): rata-rata jendela 10 menit **`20 RPS`**, dengan *micro-burst* di 1–2 menit awal mencapai **`~50–100 RPS`** *(menjadi acuan parameter uji `k6` 50 & 100 VU pada Tahap 3)*.
  - Bandwidth HTML/API: `50.000 × 25 KB ≈ 1,19 GB/hari` (**`~35,8 GB/bulan`**).
  - Bandwidth foto S3 (sebelum cache browser/CDN): `50.000 × 300 KB ≈ 14,3 GB/hari`.
  - Produksi berita baru: `~30 artikel/hari` = `10.950 artikel/tahun` → data artikel `10.950 × 5 KB ≈ 54,75 MB/tahun`; termasuk indeks & overhead (`~2,5×`) ≈ **`~140–180 MB/tahun`**.
  - Penyimpanan foto S3 (1 tahun, 1 foto/artikel): `10.950 × 300 KB ≈ 3,13 GB/tahun`.

### 3.3 Tabel Ringkasan Operasional & Implikasi Arsitektur
| Parameter Kapasitas | 1.000 Pengguna / Hari (Normal) | 10.000 Pengguna / Hari (Viral Burst) | Implikasi Arsitektur |
|---|---|---|---|
| Permintaan aplikasi (HTML & API) | `5.000 req/hari` | `50.000 req/hari` | Rute baca dipisah ke grup `publik` (`Cache-Control public, max-age=60`) |
| Trafik rata-rata 24 jam | `~0,06 RPS` | `~0,58 RPS` | Kebutuhan dasar rendah; biaya bisa ditekan saat sepi |
| Beban puncak / *burst* | `~1,7–5 RPS` | `20 RPS` (10 mnt), *burst* `50–100 RPS` | Memerlukan reverse-proxy cache Nginx (`MISS→HIT`) & scaling replika |
| Bandwidth HTML & JSON | `~122 MB/hari` (`~3,6 GB/bln`) | `~1,19 GB/hari` (`~35,8 GB/bln`) | Cukup ringan; tetap perlu kompresi & pembatasan query `limit(20)` |
| Bandwidth foto (object storage) | `~1,43 GB/hari` | `~14,3 GB/hari` *(tanpa cache klien)* | Wajib simpan di S3/Supabase Storage + header cache, tidak lewat disk lokal container |
| Pertumbuhan DB PostgreSQL / tahun | `~50–70 MB/tahun` | `~140–180 MB/tahun` | Masih sangat aman untuk kapasitas free tier PostgreSQL terkelola (Neon) |
| Pertumbuhan Storage Foto / tahun | `~1,04 GB/tahun` | `~3,13 GB/tahun` | Perlu batas ukuran unggah maks. `2 MB` & retensi/arsip foto lama (`storage-backup`) |
| Kebutuhan Compute App | 1 container (`WORKERS=4`, ~128–384 MiB RAM) | 2–6 replika (`WORKERS=4`, HPA CPU 60% + Nginx cache) | Di 1 container tanpa cache, `WORKERS=4` akan antre pada *burst* 50–100 RPS |
| Koneksi Database | Pool kecil (`< 10` koneksi aktif) | Pooled connection (`?sslmode=require`) + cache `publik` | Tanpa cache & pooling, banyak replika dapat menghabiskan batas koneksi DB |

---

## 4. Target Layanan (Non-Fungsional)

### 4.1 Konteks Asumsi Organisasi: PTS (Lingkup Privat)
Portal Berita Kampus diasumsikan beroperasi untuk **Perguruan Tinggi Swasta (PTS)** sebagai badan hukum privat/yayasan. Dalam konteks tata kelola sistem elektronik di Indonesia, sistem dikategorikan sebagai **PSE Lingkup Privat** (mengacu pada PP 71/2019 serta prinsip pelindungan data pribadi UU PDP 27/2022 dan PP 33/2026). Implikasi terhadap target layanan non-fungsional meliputi:
1. **Klasifikasi & Perlindungan Data:** Artikel berita dan foto liputan bersifat informasi publik, sedangkan data akun redaksi (`users`), kredensial sesi, draf berita, dan log akses merupakan data pribadi/internal yang wajib dilindungi menggunakan autentikasi sesi terenkripsi (`HTTPS`/TLS), koneksi database terenkripsi (`?sslmode=require`), serta tautan unduh bertanda tangan (`signed` URL) atau bucket privat.
2. **Fleksibilitas & Efisiensi Cloud:** Karena tidak terikat aturan khusus pusat data instansi pemerintahan (PSE Lingkup Publik), sistem dapat memanfaatkan layanan cloud terkelola/publik yang efisien biaya bagi PTS (seperti Render, Neon PostgreSQL, dan Supabase Storage), dengan tetap menjaga portabilitas data melalui `pg_dump` dan standar S3 agar tidak terkunci pada satu vendor (*vendor lock-in*).

### 4.2 Matriks Target Layanan Non-Fungsional (SLO / SLA)
Seluruh target berikut ditetapkan dengan angka terukur sebagai acuan perancangan arsitektur, konfigurasi alert, serta kriteria lulus pengujian beban (`tests/k6/uji.js`) dan pemulihan:

| Kategori | Metrik Target | Nilai Target | Metode Pengukuran & Strategi Pencapaian |
|---|---|---|---|
| **Ketersediaan (*Availability*)** | **Uptime layanan bulanan** | **`99,9%`** *(maks. downtime `~43,2 menit/bulan`)* | Pemantauan HTTP(s) berkala setiap 5 menit ke `GET /health` (UptimeRobot); dukungan *zero-downtime deploy*, replika horizontal (`2–6` pod), dan *liveness probe* `/healthz`. |
| **Kinerja (*Latency*)** | **Waktu respon `p95`** | **`< 2 detik`** *(pada beban puncak hingga `100 VU` / `50–100 RPS`)* | Pemisahan rute baca-saja ke grup `publik` (`Cache-Control: public, max-age=60`), *reverse-proxy cache* Nginx (`HIT`), OPcache PHP, dan *connection pooling* PostgreSQL. *(Margin uji lokal `tests/k6/uji.js` 10 VU memakai batas lebih ketat `< 1 detik`)*. |
| **Keandalan (*Error Rate*)** | **Tingkat kegagalan HTTP `5xx`** | **`< 1%`** pada kondisi puncak | Validasi input ketat, antrean asinkron (`queue:work`) untuk tugas non-kritis, serta halaman `503` ramah + `Retry-After: 60` saat DB terputus. Alert Grafana aktif jika error rate `5xx > 5%` selama `30 detik`. |
| **Pemulihan Data (*RPO*)** | **Recovery Point Objective** | **`15 menit`** | Snapshot/PITR (*Point-in-Time Recovery*) PostgreSQL terkelola (Neon) berkala serta pencadangan objek media S3 (`storage-backup`) sehingga data artikel dan foto maksimal hanya tertinggal 15 menit saat insiden berat. |
| **Pemulihan Layanan (*RTO*)** | **Recovery Time Objective** | **`1 jam`** *(`60 menit`)* | Runbook pemulihan terstruktur: re-deploy image container (`GHCR` + `MIGRASI_SAAT_START=1`), *restore* snapshot/branch database (`pg_restore`/Neon), serta *graceful degradation* sementara selama proses pemulihan. |
| **Kapasitas & Skalabilitas** | **Daya tampung beban viral** | **Hingga `10.000` pengguna/hari & *burst* `50–100 RPS`** | Menahan lonjakan 30%–40% trafik harian dalam jendela 10 menit melalui Nginx *micro-caching* pada grup `publik` dan penskalaan `WORKERS=4` (HPA CPU `60%`). |
| **Keamanan & Integritas** | **Proteksi akses & media** | **`0` temuan kritis/secret; unggahan maks. `2 MB`** | CSRF & sesi pada grup `web` + `auth`, validasi isi berkas (`jpg/jpeg/png`, `2048 KB`), penamaan acak objek S3, serta pemeriksaan otomatis CI (`Larastan level 5`, `Semgrep`, `Trivy`). |

---

## 5. Daftar Kebutuhan Fungsional Kasus 10

Kebutuhan fungsional Portal Berita Kampus dibagi berdasarkan tiga aktor utama pada Subbagian 1.2 dan diselaraskan dengan batasan grup rute starter (`publik`, `api`, `web` + `auth`, `sehat`).

### 5.1 Pembaca Publik
*Aktor tanpa login yang mengakses konten berita secara baca-saja melalui grup rute `publik`, `api`, dan mekanisme cache HTTP.*

| ID | Aktor | Fitur | Deskripsi & Ketentuan Teknis | Prioritas |
|---|---|---|---|---|
| **KF-P01** | Pembaca Publik | Melihat daftar berita terbaru | Menampilkan maksimal 20 berita berstatus terbit terbaru (judul, ringkasan, tanggal terbit, gambar sampul) pada `GET /berita` (grup `publik`, tanpa sesi/cookie/`@csrf`, header `Cache-Control: public, max-age=60`). | **Tinggi (Must Have)** |
| **KF-P02** | Pembaca Publik | Membaca detail artikel berita | Menampilkan isi lengkap artikel berita berdasarkan *slug* unik pada `GET /berita/{slug}` (grup `publik`, baca-saja, dapat di-cache oleh Nginx saat terjadi lonjakan pembaca viral). | **Tinggi (Must Have)** |
| **KF-P03** | Pembaca Publik | Melihat foto liputan berita | Memuat foto sampul/lampiran berita dari *object storage* kompatibel S3 (Floci lokal / Supabase Storage produksi) dengan header cache yang tepat dan tanpa mengakses disk lokal container. | **Tinggi (Must Have)** |
| **KF-P04** | Pembaca Publik | Mengakses feed JSON berita publik | Menyediakan daftar ringkasan berita terbaru dalam format JSON melalui `GET /api/berita` (grup `api`, tanpa sesi/CSRF) untuk konsumsi klien maupun pengujian beban (`k6`) dan fungsional (`curl`). | **Tinggi (Must Have)** |
| **KF-P05** | Pembaca Publik | Menerima halaman error ramah saat DB mati | Menampilkan halaman HTML `503` ramah (atau JSON `503` pada rute `/api/*`) disertai header `Retry-After: 60` ketika koneksi PostgreSQL gagal/timeout, tanpa membocorkan informasi sensitif server. | **Sedang (Should Have)** |

### 5.2 Penulis / Redaksi Kampus
*Aktor internal PTS yang wajib terautentikasi melalui grup rute `web` + `auth` (Laravel Breeze) dengan sesi PostgreSQL dan token CSRF.*

| ID | Aktor | Fitur | Deskripsi & Ketentuan Teknis | Prioritas |
|---|---|---|---|---|
| **KF-R01** | Penulis / Redaksi | Login, logout & kelola akun redaksi | Masuk ke dasbor redaksi (`/login`), mengakhiri sesi (`/logout`), dan memperbarui profil pengguna (`/profile`) menggunakan autentikasi sesi terproteksi `@csrf`. | **Tinggi (Must Have)** |
| **KF-R02** | Penulis / Redaksi | Menulis & menerbitkan artikel berita | Membuat artikel baru (judul, *slug*, ringkasan, isi teks, status draf/terbit) melalui formulir `POST /berita` (`web` + `auth`) dengan validasi input berbahasa Indonesia. | **Tinggi (Must Have)** |
| **KF-R03** | Penulis / Redaksi | Mengunggah foto sampul / lampiran berita | Mengunggah gambar liputan (`jpg`/`jpeg`/`png`, batas maksimal `2 MB` / `2048 KB`, validasi isi berkas `mimes`/`mimetypes`) langsung ke disk `s3` dengan nama file acak buatan server. | **Tinggi (Must Have)** |
| **KF-R04** | Penulis / Redaksi | Mengedit & menghapus artikel berita | Memperbarui teks artikel, mengubah status publikasi (draf/terbit), mengganti foto sampul, atau menghapus berita beserta pembersihan objek foto di S3 oleh redaksi yang berwenang. | **Tinggi (Must Have)** |
| **KF-R05** | Penulis / Redaksi | Notifikasi & rekap publikasi asinkron | Menjalankan pengiriman notifikasi publikasi secara asinkron lewat worker antrean (`queue:work` / SQS) secara idempoten serta penjadwalan rekap harian (`schedule:work`) tanpa menghambat respons halaman penulis. | **Sedang (Should Have)** |

### 5.3 Administrator / Tim Operasional
*Aktor pengelola infrastruktur, pemantauan kesehatan layanan, keamanan, dan pemulihan sistem.*

| ID | Aktor | Fitur | Deskripsi & Ketentuan Teknis | Prioritas |
|---|---|---|---|---|
| **KF-A01** | Administrator | Memantau status kesehatan sistem | Memeriksa ketersediaan aplikasi dan koneksi PostgreSQL melalui `GET /health` (`{"status":"ok","db":"ok"}`) serta status hidup container melalui `GET /healthz` untuk *healthcheck* Render/K8s dan UptimeRobot. | **Tinggi (Must Have)** |
| **KF-A02** | Administrator | Memantau metrik, trace & alert SLA | Mengamati latensi `p95`, laju permintaan (RPS), trace permintaan lambat, dan notifikasi alert (error rate `5xx > 5%` selama 30 detik) melalui dashboard OpenTelemetry + Prometheus + Tempo + Grafana. | **Tinggi (Must Have)** |
| **KF-A03** | Administrator | Menjalankan backup & pemulihan (DR) | Melakukan pencadangan berkala dan uji pemulihan database PostgreSQL (`pg_dump`/`pg_restore` atau snapshot Neon) serta bucket cadangan media (`storage-backup`) sesuai target RPO `15 menit` dan RTO `1 jam`. | **Tinggi (Must Have)** |
| **KF-A04** | Administrator | Mengelola deployment, secret & kapasitas | Mengatur variabel lingkungan sensitif di luar repositori, mengaktifkan migrasi otomatis saat start (`MIGRASI_SAAT_START=1`), serta menyetel `WORKERS` Apache, cache Nginx, dan replika HPA sesuai beban kampus. | **Sedang (Should Have)** |
