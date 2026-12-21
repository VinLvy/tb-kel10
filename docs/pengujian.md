# Pengujian Portal Berita Kampus

> **Kelompok:** 10 (`tb-kel10`)  
> **Kasus 10:** Portal Berita Kampus *(artikel dan foto; sesekali satu berita dibaca puluhan ribu orang)*  
> **Penyusun Tahap 1 (Tabel 1):** Ahmad Elifia Ashari (`25161562070` · Anggota 1) · *Branch `a1/pengujian-awal`*  
> **Penyusun Lanjutan (Tabel L, 2–6 & G.2):** Davin Putra Fibrian (`25161562074` · Lead), Irene (`25161562040`), Zulfa (`25161562015`), Jessica (`25161562005`) · *Branch `davin/lengkapi-pengujian`*  
> **Dokumen Acuan (P9):** [docs/kebutuhan.md](kebutuhan.md) · [docs/keputusan.md](keputusan.md) · [docs/arsitektur.md](arsitektur.md)

> **Catatan Lingkungan Pengujian:** Pengujian pada bagian **D** (uji fungsional & kasus negatif), **E** (uji beban `k6`), dan **F.3** (uji pulih/MTTR) dilakukan pada lingkungan lokal **`http://localhost:8080`** karena **Render Free terblokir verifikasi kartu**.

---

## Tabel 1 — Pemetaan Kebutuhan P9 ke Skenario Uji dan Kriteria Lulus

Tabel berikut menetapkan kriteria lulus terukur sebelum pengujian dijalankan, diturunkan dari target layanan dan kebutuhan fungsional pada [docs/kebutuhan.md](kebutuhan.md), keputusan arsitektur cloud pada [docs/keputusan.md](keputusan.md), serta desain container pada [docs/arsitektur.md](arsitektur.md).

| Kebutuhan P9 | Skenario Uji | Kriteria Lulus |
|---|---|---|
| **Kebutuhan Fungsional & Keamanan Input** (`KF-P01`–`KF-P05`, `KF-R01`–`KF-R05`, `KF-A01`, sesi/CSRF, S3, worker, & halaman `503` ramah pada [docs/kebutuhan.md](kebutuhan.md#L187-L221)) | **Bagian D (`http://localhost:8080`):** Menjalankan uji fungsional otomatis [tests/fungsional.sh](../tests/fungsional.sh) (`F-01` s.d. `F-20`) serta uji `curl` endpoint `/health`, `/healthz`, `/`, `/tamu`, `/api/tamu`, `/berkas`, dan kasus negatif (input array `nama[]=x`, payload kosong, dan `POST` tanpa token CSRF). | Seluruh kasus uji fungsional (`F-01`–`F-20`) berstatus **Lulus**; rute baca publik tanpa cookie `Set-Cookie`, header server tanpa bocoran versi, input salah/kasus negatif ditolak dengan `422`/`419` (bukan `500`), dan saat DB mati/macet mengembalikan `503` ramah + `Retry-After: 60`. |
| **Kinerja / Latensi** (Target respon cepat saat kondisi normal maupun lonjakan viral pada [docs/kebutuhan.md](kebutuhan.md#L178)) | **Bagian E (`http://localhost:8080`):** Menjalankan *smoke test* `1 VU` (`30 detik`) serta uji beban bertahap `25 → 50 → 100 VU` (`1 menit` per tingkat) menggunakan [tests/k6/uji.js](../tests/k6/uji.js) pada rute baca publik. | **`p95 < 1 detik`** (`http_req_duration p(95) < 1000 ms`) pada beban hingga `100 VU` dan seluruh *threshold* `k6` terpenuhi. |
| **Keandalan / Error Rate** (Tingkat kegagalan rendah saat trafik ramai pada [docs/kebutuhan.md](kebutuhan.md#L179)) | **Bagian E (`http://localhost:8080`):** Mengukur rasio kegagalan permintaan HTTP selama *smoke test* `1 VU` dan uji beban bertahap `25 → 50 → 100 VU` dengan [tests/k6/uji.js](../tests/k6/uji.js). | **`error rate < 1%`** (`http_req_failed rate < 0,01`) dan seluruh `check` status HTTP `200` lulus. |
| **Ketersediaan / Uptime** (Endpoint `/health` siap dipantau layanan pemantauan eksternal pada [docs/kebutuhan.md](kebutuhan.md#L177) & [docs/arsitektur.md](arsitektur.md#L13-L31)) | **Bagian F.1–F.2:** Pemantauan ketersediaan HTTP(s) berkala terhadap endpoint `/health` (interval 5 menit) dengan notifikasi peringatan aktif saat layanan gagal merespons `200`. | **`uptime >= 99%`** (`cek berhasil ÷ total cek >= 99%`) dan respons `/health` normal `200` (`{"status":"ok","db":"ok"}`). |
| **Pemulihan Layanan / MTTR** (Ketahanan terhadap gangguan database & pemulihan layanan pada [docs/kebutuhan.md](kebutuhan.md#L181) & [docs/keputusan.md](keputusan.md#L57)) | **Bagian F.3 (`http://localhost:8080`):** Simulasi gangguan database mati selama ±20 detik sebanyak **3 kali** (`docker compose stop db` lalu `start db`) sambil memantau `/health` tiap 2 detik via [tests/pantau.sh](../tests/pantau.sh), serta pemantauan kestabilan saat *re-deploy*. | **`waktu pulih < 5 menit`** (rata-rata MTTR `< 300 detik` sejak `start db` hingga `/health` kembali `200`); selama DB mati aplikasi memberi `503` (bukan hang/`500`) dan `/healthz` tetap `200`. |

---

## Tabel L — Satu Image, Dua Lingkungan (Bagian C.3)

| Aspek | Dev (`codespace/laptop, compose`) | Production *(Rancangan Render + Neon)* |
|---|---|---|
| **Image** | `tb-web:dev`, dari [web/Dockerfile](../web/Dockerfile) | `ghcr.io/vinlvy/tb-kel10:b7913f7` yang lolos `Test` di CI *(paket GHCR Public sudah dibuat di B.5)* |
| **Database** | `postgres:17-alpine`, host `db` | **Neon** PostgreSQL 17, host `...-pooler...`, TLS `?sslmode=require` *(project `tb-kel10` sudah dibuat di C.1)* |
| **`DATABASE_URL` disimpan di** | [docker-compose.yml](../docker-compose.yml#L22) *(password latihan lokal)* | *Rancangan: Render → Environment (rahasia); belum terpasang karena C.2 Render Free tertahan verifikasi kartu kredit/debit* |
| **Port** | `8080` | *Diisi otomatis oleh Render melalui variabel `$PORT`; belum aktif karena kendala C.2* |
| **Data tersimpan di** | Volume Docker `dbdata` *(dan `kunci`)* | *Neon PostgreSQL (cloud terkelola, persisten di luar container); uji re-deploy C.6 belum dijalankan karena kendala C.2* |

---

## Bagian D — Hasil Uji Fungsional & Temuan F-04 (`http://localhost:8080`)

Pengujian dijalankan terhadap stack Docker Compose lokal (`http://localhost:8080`) oleh Irene Patrisia Putri A.P (`25161562040`) menggunakan perintah `curl`, log aplikasi (`docker compose logs app`), dan skrip otomatis [tests/fungsional.sh](../tests/fungsional.sh).

### Tabel 2 — Hasil Uji Fungsional

| ID | Langkah | Diharapkan | Aktual (`http://localhost:8080`) | Status |
|---|---|---|---|---|
| **F-01** | Buka halaman utama (`/`) | `200`, judul tampil | `200`, halaman utama buku tamu tampil (`F-03` di skrip) | **Lulus** |
| **F-02** | Simpan nama `"Ani"` (`POST /tamu` & `/api/tamu`) | `302`, `"Ani"` muncul di daftar | `302 -> http://localhost:8080/` (`F-05`) & `POST /api/tamu` id `2` → notifikasi worker `true` (`F-15`); `"Ani"` tampil di web | **Lulus** |
| **F-03** | Simpan nama kosong (`curl`) | Ditolak (`400` / `422`) | `422` pada `/tamu` (`F-06`) & `422` pada `/api/tamu` (`F-17`), ditolak validasi Laravel | **Lulus** |
| **F-04** | Kirim `nama[]=x` (`curl`) | Ditolak (`400` / `422`) | `422` pada `POST /api/tamu` (uji `F-17b` pada PR #25) & `419` pada `/tamu` tanpa CSRF; di Laravel starter sudah ditolak aturan `'string'` (bukan `500 TypeError`) | **Lulus** |
| **F-05** | Buka `/tidak-ada` | `404` | `404` (`F-16`) | **Lulus** |
| **F-06** | `/health` saat DB normal | `200`, `db ok` | `200`, `{"status":"ok","db":"ok"}` (`F-01`) | **Lulus** |
| **F-07** | `/health` saat DB mati (lokal) | `503`, tanpa detail rahasia | `503`, `{"status":"error","db":"gagal"}` (`F-18`); `/` tampil `503` ramah + `Retry-After: 60` (`F-18b`); `/healthz` tetap `200` (`F-18c`); uji DB macet `pause db` juga `503` dalam `3 s` (`F-19`–`F-20`) | **Lulus** |
| **F-08** | Uji kontrak starter tambahan (`tests/fungsional.sh`) | Header aman, publik tanpa cookie, auth & S3 Floci valid | `F-04` (`Server` tanpa versi, tanpa `X-Powered-By`), `F-07` (`419` tanpa CSRF), `F-08` (`/tamu` 0 cookie, `Cache-Control: max-age=60, public`), `F-09`–`F-11b` (auth), `F-12`–`F-14` (S3 Floci & tolak PHP berkedok `.png`) | **Lulus** |

### Catatan Temuan F-04 (`nama[]=x`)
Pada starter Laravel (`BukuTamuController.php` dan `Api/TamuController.php`), validasi input sudah menerapkan aturan `'string'` sehingga kiriman array `nama[]=x` langsung ditolak dengan kode `422` (tidak menimbulkan `PHP Fatal error` / `500` pada log `docker compose logs app`). Untuk memastikan kasus negatif ini selalu diuji otomatis di CI maupun lokal, ditambahkan cek eksplisit **`F-17b`** ke [tests/fungsional.sh](../tests/fungsional.sh#L117-L118) melalui PR #25 (`a2/uji-f04`).

---

## Bagian E — Hasil Load Test `k6` (`http://app:8080/tamu`)

Uji beban dijalankan menggunakan `grafana/k6:1.8.2` dan [tests/k6/uji.js](../tests/k6/uji.js) (diselaraskan melalui PR #26 `a3/k6-threshold`) hanya terhadap jaringan compose lokal (`http://app:8080/tamu`):
- `25 VU`, `50 VU`, dan `100 VU` (`1 menit` per tingkat) oleh Zulfa Ulin Nuha (`25161562015`).
- *Smoke test* `1 VU` (`30 detik`) oleh Davin Putra Fibrian (`25161562074`).

### Tabel 3 — Hasil Load Test `k6`

| VU | Rata-rata (ms) | p95 (ms) | Throughput (req/s) | Cek Kewajaran `VU ÷ (1 + avg_s)` | Error Rate (%) | THRESHOLDS |
|---|---:|---:|---:|---:|---:|---|
| **1 (smoke, 30s)** | `14,76` | `22,21` | `0,98` | `1 ÷ 1,015 = 0,99` | `0,00%` (`0/30`) | **✓ Lulus** |
| **25 (1m)** | `48,89` | `77,37` | `23,58` | `25 ÷ 1,049 = 23,83` | `0,00%` (`0/1439`) | **✓ Lulus** |
| **50 (1m)** | `50,47` | `87,57` | `47,15` | `50 ÷ 1,050 = 47,60` | `0,00%` (`0/2877`) | **✓ Lulus** |
| **100 (1m)** | `389,58` | `862,20` | `71,13` | `100 ÷ 1,390 = 71,96` | `0,00%` (`0/4348`) | **✓ Lulus** |

### Grafik `p95` vs `VU` & Analisis Titik Lutut

![Grafik p95 vs VU](screenshot/grafik-p95-vs-vu.png)

- **Titik lutut (*knee point*)** mulai tampak jelas pada rentang **`50 → 100 VU`**:
  - Dari `1 → 25 → 50 VU`, *throughput* naik hampir linier (`0,98 → 23,58 → 47,15 req/s`) dan latensi `p95` tetap rendah (`22,21 → 77,37 → 87,57 ms`).
  - Saat beban dinaikkan ke `100 VU`, *throughput* hanya bertambah ~1,5× (`47,15 → 71,13 req/s`, mulai melandai), sedangkan latensi rata-rata melonjak **7,7×** (`50,47 → 389,58 ms`) dan `p95` melonjak hampir **10×** (`87,57 → 862,20 ms`, dengan `max = 1,43 s`).
- Meski seluruh *threshold* `k6` (`p(95) < 1000 ms`, `rate < 0,01`, `checks > 0,99`) masih **Lulus**, grafik menunjukkan bahwa di atas `50 VU` worker Apache bawaan (`WORKERS=4`) tanpa *reverse-proxy cache* mulai mengalami antrean permintaan.

---

## Bagian F — Availability & Reliability

### Tabel 4 — Hasil Availability (Uptime) dan Reliability (MTTR)

| Pengukuran | Hasil | Bukti / Keterangan |
|---|---|---|
| **Lama monitor (jam) & total cek (F.1)** | `Belum diuji` | Render Free (C.2) tertahan verifikasi kartu kredit/debit sehingga tidak ada URL publik permanen untuk UptimeRobot; bukti kendala sudah di-screenshot dan dilaporkan ke PJ Matkul. |
| **Cek berhasil / gagal → uptime (%) (F.2)** | `Belum diuji` | Mengikuti kendala C.2 di atas (tidak menggunakan angka fiktif maupun URL sementara yang tidur tiap 15 menit). |
| **Waktu pulih uji 1 / 2 / 3 (detik) (F.3 lokal)** | **`23` / `21` / `22` detik** | **Uji 1** *(Jessica)*: `503` mulai `16:14:24` → `200` pertama `16:14:47` (`23 detik`).<br>**Uji 2** *(Davin)*: `stop db` `10:51:06` → `start db` `10:51:26` → `200` pertama `10:51:27` (`21 detik`).<br>**Uji 3** *(Davin)*: `stop db` `10:51:36` → `start db` `10:51:57` → `200` pertama `10:51:58` (`22 detik`). |
| **MTTR rata-rata (detik)** | **`22 detik`** | `(23 + 21 + 22) ÷ 3 = 22 detik` *(±20 detik adalah durasi `db` sengaja dihentikan; pemulihan aktual setelah `start db` hanya 1–3 detik)*. |
| **Deploy Render: kode selain 200 (F.3 Render)** | `Belum diuji` | Terblokir verifikasi kartu kredit/debit Render Free pada C.2. |

---

## Bagian G — Target vs Hasil, Usulan SLO & Diskusi Kelompok

### Tabel 5 — Target vs Hasil (G.1)

| Kriteria | Target (Tabel 1) | Hasil P10 | Status | Catatan |
|---|---|---|---|---|
| **Kebutuhan Fungsional & Keamanan Input** | Seluruh `F-01`–`F-20` + `F-17b` lulus | Semua lulus (`200`/`302`/`404`/`419`/`422`/`503`) | **Lulus** | Diuji pada compose lokal `http://localhost:8080` sesuai petunjuk modul hal. 8. |
| **Kinerja / Latensi `p95` (`100 VU`)** | `p95 < 1 detik` (`< 1000 ms`) | `p95 = 862,20 ms` (`100 VU`) | **Lulus** | Titik lutut terlihat di rentang `50–100 VU` (`87,57 → 862,20 ms`). |
| **Keandalan / Error Rate (`1–100 VU`)** | `error rate < 1%` | `0,00%` (`0` gagal dari `8.694` req) | **Lulus** | Seluruh `check` HTTP `200` terpenuhi `100%`. |
| **Ketersediaan / Uptime (`/health`)** | `uptime >= 99%` | `Belum diuji` | **Belum** | Deploy Render Free (C.2) tertahan verifikasi kartu kredit/debit; telah dilaporkan ke PJ Matkul. |
| **Pemulihan Layanan / MTTR** | `waktu pulih < 5 menit` (`< 300 s`) | `MTTR = 22 detik` (`23 / 21 / 22 s`) | **Lulus** | Terverifikasi 3× `stop/start db` lokal; rolling deploy Render belum dapat diuji karena kendala C.2. |

### Tabel 6 — Usulan SLO Awal (Bahan P11)

| Yang Diukur (SLI) | Hasil P10 | Usulan SLO Awal |
|---|---|---|
| **Uptime `/health` per bulan** | Belum terukur *(kendala C.2 Render)* | **`99,5%`** *(target awal operasional; menuju target produksi `99,9%` di `docs/kebutuhan.md`)* |
| **`p95` halaman publik (`/tamu`) pada `100 VU`** | `862,20 ms` *(lokal tanpa Nginx cache)* | **`< 1.000 ms`** *(dengan target perbaikan `< 500 ms` setelah optimasi cache Nginx & `WORKERS` di P11)* |
| **Error rate saat load test (`100 VU`)** | `0,00%` | **`< 1%`** |

### G.2 — Jawaban Diskusi Kelompok

1. **Dari B.6: apa yang terjadi pada langkah Push dan Deploy saat Test merah, dan mengapa itu melindungi pengguna?**  
   Pada PR #22 (`uji/health-rusak`, run `48972527803`), rute `/health` sengaja diubah menjadi `/sehat` sehingga langkah `Test` gagal di GitHub Actions (`exit code 22` / `404`). Akibatnya langkah `Push ke GHCR` dan `Deploy ke Render` tidak dijalankan sama sekali, dan ruleset `lindungi-main` mengunci tombol merge. Mekanisme ini melindungi pengguna karena *image* container yang rusak tidak pernah masuk ke registry produksi maupun menggantikan layanan yang sedang berjalan.

2. **Mengapa pipeline memakai tag hash commit + `imgURL`, bukan `latest`? Bagaimana rollback bila versi baru ternyata rusak?**  
   Di [.github/workflows/ci.yml](../.github/workflows/ci.yml#L67-L108), setiap build diberi tag 7 karakter hash commit (`ghcr.io/vinlvy/tb-kel10:b7913f7`) dan dikirim lewat `--data-urlencode "imgURL=$IMAGE"` sehingga tag bersifat *immutable* (tidak menimpa versi lama seperti `latest`) dan Render dipaksa menjalankan tepat *image* yang baru lolos `Test`. Bila versi baru bermasalah setelah rilis, tim cukup melakukan *rollback* dengan memicu deploy ulang tag commit sehat sebelumnya (via *Deploy Hook* / `imgURL` tag lama atau `git revert` PR bermasalah di `main`).

3. **OIDC tanpa kunci (slide 14–15): apa yang disimpan di GitHub Secrets dan apa yang tidak lagi perlu disimpan? Mengapa klaim `sub` membuat repo lain ditolak?**  
   Dengan OIDC (`permissions: id-token: write`), pipeline **tidak lagi menyimpan *access key* atau kredensial statis jangka panjang** di GitHub Secrets; yang perlu disimpan cukup pengenal non-rahasia (seperti nama *role*/provider IAM tujuan atau ID proyek/layanan). Klaim `sub` pada repo yang dibuat setelah 15 Juli 2026 (termasuk `tb-kel10`) berformat `repo:VinLvy@ID/tb-kel10@ID:ref:refs/heads/main`, sehingga aturan kepercayaan IAM di cloud akan otomatis menolak token dari repositori atau branch lain.

4. **Dengan angka Tabel 3, jelaskan mengapa `p95` lebih tepat sebagai target daripada rata-rata.**  
   Pada pengujian `100 VU`, nilai rata-rata (`avg`) hanya **`389,58 ms`** (terlihat masih sangat jauh di bawah `1.000 ms`), padahal nilai **`p95`** sudah melonjak ke **`862,20 ms`** (hampir menyentuh batas `1.000 ms`, dengan `max = 1,43 s`). Pada `1 VU` pun, `avg` hanya `14,76 ms` namun `max` mencapai `52,59 ms`. Rata-rata menyembunyikan lonjakan permintaan lambat (*tail latency*) yang dialami sebagian pengguna saat antrean penuh, sedangkan `p95` langsung menangkap gejala titik lutut di rentang `50–100 VU`.

5. **`/health` memeriksa database vs `/healthz`: apa yang terjadi pada service bila Neon mati 2 menit? Untung-ruginya dibanding `/healthz`?**  
   Berdasarkan uji `F-18` dan `F-18c` di lokal, saat database berhenti merespons selama 2 menit, `GET /health` langsung mengembalikan **`503 Service Unavailable`** (`{"status":"error","db":"gagal"}`) sedangkan `GET /healthz` tetap **`200 OK`**. Pada Render / *load balancer*, kegagalan `/health` mencegah trafik atau deploy baru dialihkan ke instance yang gagal terhubung ke Neon. Namun untung-ruginya: jika `/health` dipakai sebagai *liveness probe* di Kubernetes, matinya DB eksternal selama 2 menit bisa memicu pod app ikut di-*restart* berulang kali padahal proses app sehat—oleh karena itu `/healthz` (tanpa DB) dipakai untuk *liveness*, dan `/health` (cek DB) untuk *readiness* / *uptime monitor*.

6. **Kriteria mana yang belum lulus, dan apa dugaan penyebabnya? *(Dibuktikan dengan trace di P11)***  
   Kriteria yang berstatus **`Belum`** pada Tabel 5 adalah **Ketersediaan / Uptime (`>= 99%`)**, bukan karena aplikasi gagal merespons `/health`, melainkan karena langkah **C.2 (Render Free)** tidak dapat diselesaikan akibat persyaratan verifikasi kartu kredit/debit. Selain itu, pada aspek kinerja lokal `100 VU`—meskipun `p95 = 862,20 ms` masih lulus batas `< 1.000 ms`—terjadi lonjakan latensi hampir 10× dari `50 VU` (`87,57 ms`); dugaan penyebabnya adalah kejenuhan `WORKERS=4` Apache dan query PostgreSQL berulang tanpa *reverse-proxy cache* pada rute `/tamu`, yang akan diinvestigasi menggunakan *trace* OpenTelemetry + Grafana Tempo pada P11.
