# Eksperimen Optimasi & Ketahanan Layanan · Kelompok 10

> **Repo:** `VinLvy/tb-kel10` · **Kasus 10:** Portal Berita Kampus *(artikel dan foto; sesekali satu berita dibaca puluhan ribu orang)*  
> **Penyusun:** Irene Patrisia Putri A.P (`25161562040` · GitHub `@irenepatrisiastudent-web`) · **Branch:** `uas/optimasi`  
> **Dokumen Acuan:** [docs/pengujian.md](pengujian.md) · [docs/keamanan.md](keamanan.md) · [deploy/compose/lb.yml](../deploy/compose/lb.yml) · [deploy/compose/nginx.conf](../deploy/compose/nginx.conf) · [web/routes/kasus.php](../web/routes/kasus.php)  
> **Catatan Lingkungan:** Seluruh eksperimen aktif dijalankan pada **Docker Compose lokal** (`http://localhost:8080` dan jaringan internal `tb-kel10_default` `http://nginx:80`). Pengujian **tidak** menembak URL produksi Railway. Tidak ada kredensial, *token*, *password* produksi, atau rahasia yang dicantumkan dalam dokumen ini.

---

## 1. Ringkasan Eksekutif

Laporan ini mendokumentasikan hasil pengukuran nyata **Sebelum vs Sesudah** dari dua kelompok optimasi pada aplikasi Portal Berita Kampus (`tb-kel10`):

1. **Eksperimen A — Load Balancer + Cache Nginx (2 replika `app`):**  
   Penambahan reverse proxy `nginx:1.30-alpine` (`least_conn` + `proxy_cache` TTL `60 detik`) di depan 2 replika Laravel/Apache memangkas latensi `p95` pada uji beban `k6` `100 VU` dari **`862,20 ms`** (baseline P10 `/tamu` tanpa cache) menjadi **`2,65 ms`** (`/tamu`, turun **99,69%**) dan **`3,56 ms`** (`/berita`, turun **99,59%**), dengan **`error rate 0,00%`**. Uji penghentian satu replika (`tb-kel10-app-2`) membuktikan layanan tetap mengembalikan **`200 OK`**, baik untuk rute publik ber-cache maupun rute ber-sesi (`/login`) melalui *failover* otomatis ke replika sehat.
2. **Eksperimen B — Rekap Optimasi P11 & P12:**  
   Penyesuaian worker Apache (`1 → 4 worker`, data riil P11 `20 VU`) menurunkan `p95` dari **`2.250–2.330 ms`** menjadi **`438–443 ms`**, perbaikan dependensi (**PR #37** & **PR #44**) menghilangkan seluruh advisory (`0` advisory via `composer audit --locked`), dan pembaruan digest base image `php:8.4-apache` (**PR #38**) yang diverifikasi ulang dengan `aquasec/trivy:0.76.0` pada `ghcr.io/vinlvy/tb-kel10:1e34682` memangkas kerentanan ber-perbaikan dari **`63 HIGH, 0 CRITICAL`** menjadi **`0 HIGH, 0 CRITICAL` (−100%)**.

---

## 2. Eksperimen A — Load Balancer & Cache Nginx (2 Replika `app`)

### 2.1 Konfigurasi Pengujian

- **Stack:** `docker-compose.yml` + [deploy/compose/lb.yml](../deploy/compose/lb.yml) dengan skala 2 replika aplikasi (`--scale app=2`).
- **Image Aplikasi:** `tb-web:dev` dari [web/Dockerfile](../web/Dockerfile) (`php:8.4-apache@sha256:1811802e779f...`, `WORKERS=4`, `USER www-data`, OPcache aktif dengan `validate_timestamps = 0`).
- **Load Balancer / Cache:** `nginx:1.30-alpine` menggunakan [deploy/compose/nginx.conf](../deploy/compose/nginx.conf):
  - Algoritma upstream `least_conn` dengan `max_fails=3 fail_timeout=10s`.
  - Zona cache `web:10m` (`max_size=100m`, `inactive=10m`).
  - Header pelacakan `X-Server $upstream_addr` dan `X-Cache-Status $upstream_cache_status`.
  - Aturan keamanan cache: hanya menyimpan respons `GET/HEAD` dengan `Cache-Control: public` tanpa `Set-Cookie`, dan melewati cache (`BYPASS`) apabila request membawa cookie sesi (`tb_sesi` / `remember_web_*`) atau header `Authorization`.
- **Replika `app` pada Jaringan `tb-kel10_default`:**
  - `tb-kel10-app-1` → `172.18.0.4:8080`
  - `tb-kel10-app-2` → `172.18.0.5:8080`
- **Data Uji:** `php artisan db:seed --class=KasusSeeder --force` (`234 ms DONE`) menghasilkan **`4` artikel berita berstatus `terbit`** (diverifikasi melalui `GET http://localhost:8080/api/berita` → `"total":4`).

### 2.2 Bukti Cache Nginx & Distribusi 2 Replika (`curl.exe -sI`)

Pengujian header membuktikan pemisahan tegas antara rute grup `publik` ([web/routes/kasus.php](../web/routes/kasus.php#L29-L37) & [web/routes/publik.php](../web/routes/publik.php#L9)) dengan rute ber-sesi grup `web` ([web/routes/web.php](../web/routes/web.php#L15)):

| Rute / Skenario | Permintaan | Status HTTP | `Cache-Control` | `Set-Cookie` | `X-Server` | `X-Cache-Status` | Keterangan |
| :--- | :---: | :---: | :--- | :---: | :--- | :---: | :--- |
| `/berita` (publik) | 1 | `200 OK` | `max-age=60, public` | `0` | `172.18.0.5:8080` | **`MISS`** | Mengambil dari `app-2`, lalu disimpan di cache Nginx |
| `/berita` (publik) | 2 | `200 OK` | `max-age=60, public` | `0` | *(tidak dikirim — dari cache)* | **`HIT`** | Dijawab langsung oleh Nginx tanpa menyentuh Laravel/DB |
| `/tamu` (publik) | 1 | `200 OK` | `max-age=60, public` | `0` | `172.18.0.4:8080` | **`MISS`** | Mengambil dari `app-1`, lalu disimpan di cache Nginx |
| `/tamu` (publik) | 2 | `200 OK` | `max-age=60, public` | `0` | *(tidak dikirim — dari cache)* | **`HIT`** | Dijawab langsung oleh Nginx tanpa menyentuh Laravel/DB |
| `/` (ber-sesi) | 1 | `200 OK` | `no-cache, private` | `2` (`XSRF-TOKEN`, `tb_sesi`) | `172.18.0.5:8080` | **`MISS`** | Tidak di-cache karena `private` & membawa `Set-Cookie` |
| `/` (ber-sesi) | 2 | `200 OK` | `no-cache, private` | `2` (`XSRF-TOKEN`, `tb_sesi`) | `172.18.0.4:8080` | **`MISS`** | Tetap tidak di-cache dan dilayani replika berbeda |
| `/login` (ber-sesi) | 1–6 | `200 OK` | `no-cache, private` | `2` (`XSRF-TOKEN`, `tb_sesi`) | Bergantian: `.5`, `.4`, `.5`, `.4`, `.5`, `.4` | **`MISS`** | Beban terbagi merata (`least_conn`) ke kedua replika |
| `/berita` + `Cookie: tb_sesi=uji` | 1 | `200 OK` | `max-age=60, public` | `0` | `172.18.0.5:8080` | **`BYPASS`** | Permintaan ber-sesi melewati cache agar data pengguna tidak bocor |

Seluruh respons juga menjaga hardening header: `Server: nginx` (tanpa versi), `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, dan `Referrer-Policy: strict-origin-when-cross-origin`.

### 2.3 Hasil Uji Beban `k6` (`100 VU`, `1 Menit`) — Sebelum vs Sesudah

Uji beban dijalankan menggunakan `grafana/k6:1.8.2` dan [tests/k6/uji.js](../tests/k6/uji.js) (`sleep(1)`, *threshold*: `p(95) < 1000 ms`, `error < 1%`, `checks > 99%`). Pengukuran dilakukan pada dua rute publik (`/tamu` untuk perbandingan *apples-to-apples* dengan baseline P10 di [docs/pengujian.md](pengujian.md#L74), serta `/berita` untuk halaman utama Kasus 10):

| Metrik (`100 VU`, `1m`) | Sebelum — P10 Baseline (`/tamu`, `app:8080`, 1 replika, tanpa cache) | Sesudah — `/tamu` (`nginx:80`, 2 replika + cache `60s`) | Sesudah — `/berita` (`nginx:80`, 2 replika + cache `60s`) | Perubahan (`/tamu` vs Baseline) | Perubahan (`/berita` vs Baseline) |
| :--- | ---: | ---: | ---: | :---: | :---: |
| **Latensi rata-rata (`avg`)** | `389,58 ms` | **`2,81 ms`** | **`13,23 ms`** | **−99,28%** (`138,6×` lebih cepat) | **−96,60%** (`29,4×` lebih cepat) |
| **Latensi median (`med`)** | — | `1,12 ms` | `1,07 ms` | — | — |
| **Latensi `p90`** | — | `1,99 ms` | `2,02 ms` | — | — |
| **Latensi `p95`** | `862,20 ms` | **`2,65 ms`** | **`3,56 ms`** | **−99,69%** (`325,4×` lebih rendah) | **−99,59%** (`242,2×` lebih rendah) |
| **Latensi `min` / `max`** | — / `1,43 s` | `161,44 µs` / `230,18 ms` | `118,59 µs` / `1,41 s` | `max` turun **83,9%** | `max` setara (`1,41 s`) saat TTL habis |
| **Throughput (`req/s`)** | `71,13 req/s` | **`99,35 req/s`** | **`97,75 req/s`** | **+39,7%** | **+37,4%** |
| **Total Permintaan (`1m`)** | `4.348` req | `6.000` req | `5.955` req | `+1.652` req | `+1.607` req |
| **Error Rate (`http_req_failed`)** | `0,00%` (`0/4.348`) | **`0,00%`** (`0/6.000`) | **`0,00%`** (`0/5.955`) | Tetap `0,00%` | Tetap `0,00%` |
| **Checks (`status 200`)** | `100,00%` | `100,00%` | `100,00%` | Tetap `100%` | Tetap `100%` |
| **Data Diterima** | — | `92 MB` (`1,5 MB/s`) | `135 MB` (`2,2 MB/s`) | — | — |
| **Status Thresholds `k6`** | **Lulus** *(dekat batas `1 s`)* | **Lulus** *(margin sangat lebar)* | **Lulus** *(margin sangat lebar)* | — | — |

> **Catatan Pembacaan Angka:**  
> - Pada `/tamu` ber-cache, `avg` (`2,81 ms`) sedikit lebih tinggi dari `p95` (`2,65 ms`) karena mayoritas permintaan dilayani dari cache dalam ~`1 ms`, sedangkan sedikit permintaan saat cache `MISS` / pembaruan TTL menarik rata-rata naik (`max = 230,18 ms`).  
> - Pada `/berita` ber-cache, *throughput* mendekati batas teoritis skrip `k6` dengan `sleep(1)` (`100 ÷ 1,013 ≈ 98,7 req/s`). Nilai `avg = 13,23 ms` dan `max = 1,41 s` dipicu oleh lonjakan singkat ketika TTL `60 detik` habis—terlihat dari jeda laju iterasi pada detik ke-14 (`1.260` iterasi selesai) dan detik ke-47 (`4.555` iterasi selesai) karena beberapa permintaan serentak ikut menembus *backend* sebelum cache selesai diperbarui (*cache stampede* ringan).

### 2.4 Uji Ketahanan (*Failover*) 2 Replika

Untuk membuktikan ketahanan terhadap matinya satu instance aplikasi, container `tb-kel10-app-2` (`172.18.0.5:8080`) dihentikan sementara lalu dinyalakan kembali:

| Tahap Uji | Perintah / Rute | Respons HTTP | `X-Server` | `X-Cache-Status` | Hasil |
| :--- | :--- | :---: | :--- | :---: | :--- |
| `app-2` dihentikan | `GET /berita` | **`200 OK`** | *(cache)* | `HIT` | Halaman publik tetap tersedia dari cache Nginx |
| `app-2` dihentikan | `GET /berita` (`Cookie: tb_sesi=uji`) | **`200 OK`** | `172.18.0.4:8080` | `BYPASS` | Permintaan *bypass* dilayani sehat oleh `app-1` |
| `app-2` dihentikan | `GET /login` (Req 1) | **`200 OK`** | `172.18.0.5:8080, 172.18.0.4:8080` | `MISS` | Nginx otomatis *failover* dari `app-2` ke `app-1` tanpa error |
| `app-2` dihentikan | `GET /login` (Req 2) | **`200 OK`** | `172.18.0.4:8080` | `MISS` | Dilayani langsung oleh `app-1` |
| `app-2` dihentikan | `GET /login` (Req 3) | **`200 OK`** | `172.18.0.5:8080, 172.18.0.4:8080` | `MISS` | *Failover* transparan kembali berhasil |
| `app-2` dinyalakan lagi | `docker start tb-kel10-app-2` (+10s) | `Up (healthy)` | — | — | Kembali sehat dalam ±10 detik |
| Pasca pemulihan | `GET /login` (Req 1–4) | **`200 OK`** | `.5`, `.4`, `.5`, `.4` | `MISS` | Distribusi beban kembali merata di 2 replika |

Setelah pengujian selesai, stack dihentikan bersih menggunakan `docker compose down`.

---

## 3. Eksperimen B — Rekap Optimasi P11 & P12 (Sebelum vs Sesudah)

| Aspek Optimasi | Sumber / PR | Sebelum | Sesudah | Dampak / Status Verifikasi |
| :--- | :--- | :--- | :--- | :--- |
| **Tuning Worker Apache** (`WORKERS`, beban `20 VU`) | P11 (rujukan [docs/keamanan.md](keamanan.md#L83)) | `1 worker`: `p95 = 2.250–2.330 ms`, `9,18–9,27 req/s` | `4 worker`: `p95 = 438–443 ms`, `17,05–17,20 req/s` | `p95` turun **~80,5–81,0%**; *throughput* naik **~83,9–87,4%** |
| **Perbaikan Dependensi PHP** (`composer audit --locked`) | **PR #37** (`ff2a9c2`) & **PR #44** (`1bae816`) | `1` advisory **medium** (`league/commonmark` `2.10.13`, `PKSA-pfdn-kcbw-n4m7`) + `4` advisory baru (Des 2026) | **`0` advisory** (`league/commonmark` `2.13.2`, `egulias/email-validator` `4.0.7`, `nette/utils` `v4.1.7`) | Diverifikasi via `composer audit --locked` & `trivy` (`composer-vendor: 0`) → *No security vulnerability advisories found.* |
| **Pembaruan Digest Base Image** (`php:8.4-apache`) | **PR #38** (`keamanan/digest`, merge `635643a`) | `sha256:3550aedd1c7b...` (`63 HIGH`, `0 CRITICAL` — Trivy `0.76.0` P12) | `sha256:1811802e779f...` di [web/Dockerfile](../web/Dockerfile#L40) & [web/Dockerfile.otel](../web/Dockerfile.otel) → **`0 HIGH, 0 CRITICAL`** | **Terverifikasi** via `aquasec/trivy:0.76.0 image --severity HIGH,CRITICAL --ignore-unfixed ghcr.io/vinlvy/tb-kel10:1e34682` (`debian 13.8`, `203` paket OS: `0`, `composer-vendor`: `0`) — CVE HIGH ber-perbaikan turun **100%** |

---

## 4. Analisis Penyebab Peningkatan

1. **Eliminasi Eksekusi PHP & Kueri Database Berulang (`MISS → HIT`):**  
   Pada baseline P10, setiap permintaan ke `/tamu` menembus Apache prefork (`WORKERS=4`), *bootstrap* penuh framework Laravel, kompilasi/render Blade, dan kueri PostgreSQL secara sinkron. Dengan [CachePublik.php](../web/app/Http/Middleware/CachePublik.php#L21-L25) yang menambahkan `Cache-Control: max-age=60, public` tanpa cookie sesi, Nginx melayani hampir seluruh lonjakan permintaan langsung dari memori/disk cache (`~1 ms`) tanpa membebani CPU PHP maupun koneksi PostgreSQL.
2. **Distribusi Antrean & Kapasitas Konkurensi:**  
   Pada P11, peningkatan `1 → 4 worker` Apache memangkas antrean permintaan sinkron saat `20 VU`. Di atas `50 VU` (titik lutut P10), `4 worker` pada 1 replika kembali jenuh (`p95 = 862,20 ms` @100 VU). Kombinasi **2 replika `app` (`total 8 worker`)** dengan Nginx `least_conn` menggandakan kapasitas *backend* untuk permintaan *non-cache* (`/login`, dashboard redaksi) sekaligus melindungi ketersediaan saat salah satu replika gagal.
3. **Kepatuhan Keamanan Tanpa Mengganggu Kinerja:**  
   Pemisahan rute `publik` dan `web` memastikan halaman pribadi atau ber-CSRF (`/`, `/login`, `/berita/kelola`) tidak pernah disimpan di cache bersama (`no-cache, private` + `Set-Cookie`), dan cookie `tb_sesi` otomatis memicu `BYPASS`. Sementara itu, PR #37 dan PR #38 memperkecil risiko *vulnerability* dependensi serta *base image* Debian tanpa mengubah alur *runtime* aplikasi.

---

## 5. Trade-Off & Rekomendasi Lanjutan

| Trade-Off / Risiko | Dampak Praktis | Mitigasi / Rekomendasi |
| :--- | :--- | :--- |
| **TTL Cache `60 detik` (*eventual consistency*)** | Berita baru yang diterbitkan atau diperbarui redaksi dapat tertunda tampil di `/berita` bagi pembaca anonim paling lama **60 detik**. | Nilai `60 detik` masih sangat wajar untuk portal berita kampus. Jika nanti dibutuhkan pembaruan instan saat terbit/sunting berita, tambahkan *cache purging* berbasis endpoint internal atau kurangi TTL khusus halaman daftar. |
| **Potensi *Cache Stampede* saat TTL Kedaluwarsa** | Pada uji `/berita` `100 VU`, beberapa permintaan serentak menembus *backend* ketika cache habis sehingga `max` menyentuh `1,41 s` (meski `p95` tetap `3,56 ms`). | Tambahkan `proxy_cache_lock on;` dan `proxy_cache_use_stale updating error timeout http_500 http_502 http_503;` di [deploy/compose/nginx.conf](../deploy/compose/nginx.conf) agar hanya 1 permintaan yang memperbarui cache sementara pengunjung lain tetap mendapat salinan lama secara instan. |
| **Biaya & Kompleksitas Multi-Replika** | Menjalankan 2 replika `app` + 1 container `nginx` meningkatkan pemakaian RAM (±2× memori PHP/Apache + cache Nginx). | Di lingkungan produksi hemat biaya (seperti Railway), 1 replika dengan `WORKERS=4–8` dan cache/CDN di tepi (mis. Cloudflare) sudah cukup untuk trafik normal, sedangkan *horizontal scaling* ke ≥2 replika diaktifkan saat lonjakan viral atau target SLA ketersediaan tinggi. |
| **Dependensi Tetap pada `db` Tunggal** | Nginx cache hanya membantu rute `publik` yang sudah ada di cache; rute dinamis/tulis (`/login`, `/berita/kelola`, `/health`) tetap gagal `503` jika PostgreSQL berhenti. | Gunakan *managed database* dengan *automated backup/failover* dan pantau `/health` secara eksternal (sesuai tindak lanjut [docs/postmortem.md](postmortem.md#L115-L123)). |
| **Pemeliharaan Digest Base Image & Dependensi** | Setelah PR #38 & PR #44, scan Trivy pada `ghcr.io/vinlvy/tb-kel10:1e34682` mencapai `0 HIGH, 0 CRITICAL`, namun CVE baru dapat muncul sewaktu-waktu pada paket OS Debian maupun Composer. | Pertahankan Dependabot (`.github/dependabot.yml`) dan gerbang CI `composer audit` + `trivy-action` pada `.github/workflows/ci.yml` agar setiap pembaruan terverifikasi otomatis sebelum rilis. |
