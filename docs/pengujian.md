# Pengujian Portal Berita Kampus

> **Kelompok:** 10 (`tb-kel10`)  
> **Kasus 10:** Portal Berita Kampus *(artikel dan foto; sesekali satu berita dibaca puluhan ribu orang)*  
> **Penyusun Tahap 1 (Tabel 1):** Ahmad Elifia Ashari (`25161562070` · Anggota 1) · *Branch `a1/pengujian-awal`*  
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
