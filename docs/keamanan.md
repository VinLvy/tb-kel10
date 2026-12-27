# Evaluasi keamanan · Kelompok 10 · 2026-12-27 (P12)

> **Repo:** `VinLvy/tb-kel10` · **Aplikasi:** Portal Berita Kampus (Laravel)  
> **Deployment Production:** `https://tb-kel10-production.up.railway.app` (Railway, EU West, healthcheck `/health` Passing — pengganti Render karena kendala verifikasi kartu)  
> **Alat:** Trivy `0.76.0`, Composer `2.11.2`, PHPStan/Larastan level 5, Semgrep `1.182.1`, Dependabot  
> **Anggota Kelompok 10:** Davin Putra Fibrian (`25161562074`), Jessica Mutiara Indah Sari Kasea (`25161562005`), Irene Patrisia Putri A.P (`25161562040`), Ahmad Elifia Ashari (`25161562070`), Zulfa Ulin Nuha (`25161562015`)  
> **Catatan Keamanan:** Dokumen ini tidak memuat nilai rahasia (`APP_KEY`, `DATABASE_URL`, token, kredensial, email, maupun alamat IP).

---

## 1. Ringkasan

Evaluasi keamanan Praktikum 12 dilakukan terhadap image aplikasi Laravel `tb-app:25161562074`, konfigurasi lokal Docker Compose, repository GitHub `VinLvy/tb-kel10`, infrastruktur Terraform di `infra/`, serta deployment production di Railway (`https://tb-kel10-production.up.railway.app`). Hasil pemeriksaan menunjukkan hardening utama telah berjalan baik: `DocumentRoot /var/www/html/public` mencegah unduhan berkas luar aplikasi (`404`/`403`), proses berjalan sebagai `www-data` (non-root), header server tidak membocorkan nomor versi, port database `5432/tcp` tidak terbuka ke host, dan HTTPS dipaksa (`301`). Scan image menghasilkan `0 CVE CRITICAL` dan `63 CVE HIGH` ber-perbaikan pada base image lama; pembaruan digest base image kemudian diterapkan lewat **PR #38** (`keamanan/digest`), sedangkan temuan advisory medium `league/commonmark` dari `composer audit` telah diperbaiki lewat **PR #37** (`fix/composer-commonmark`). Skor kepatuhan konfigurasi kelompok mencapai **19 dari 20 butir (95%)**, melampaui target minimal 90% (18 butir), dengan satu butir tersisa (`AWS-0089`/`AWS-0132` pada scan mentah `infra/storage-file`) yang ditangani sebagai risiko diterima di lingkungan lab.

---

## 2. Temuan (Tabel 7)

| ID | Gejala | Bukti | Penyebab · Dampak | Tingkat | Status Tindak Lanjut |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **T-01** | Image `tb-app:25161562074` memiliki **63 CVE HIGH** ber-perbaikan (`0 CRITICAL`, `composer-vendor: 0`) | Trivy `0.76.0` (B.2, `--ignore-unfixed`: 63 HIGH, 0 CRITICAL); digest awal `php:8.4-apache` (`3550aedd1c7b`) tertinggal dari digest terbaru (`1811802e779f`). SBOM: 298 library (`apache2 2.4.72-1~deb13u1`, `libpq5 17.12-0+deb13u1`, `open-telemetry/sdk 1.19.0`, `laravel/framework v13.48.0`) | Paket OS Debian di base image lama (terbanyak Kerberos: `libgssapi-krb5-2`, `libk5crypto3`, `libkrb5-3`) belum diperbarui · potensi celah runtime level HIGH | **Sedang (K2 × D2 = 4)** | Diperbarui via **PR #38** (`keamanan/digest`, merge `635643a`) ke `sha256:1811802e779f...`; diukur ulang di P13 |
| **T-02** | Bucket S3 IaC `infra/storage-file/main.tf` belum mengaktifkan logging (`AWS-0089`, LOW) dan enkripsi CMK/SSE-KMS (`AWS-0132`, HIGH) | Lab D.1 `trivy config` tanpa ignorefile: 2 temuan (`AWS-0089` LOW, `AWS-0132` HIGH). Dengan `.trivyignore.yaml` dan filter CI `--severity HIGH,CRITICAL`: 0 temuan | Konfigurasi bucket lab/Floci tanpa data pribadi produksi · bila dipakai di AWS produksi tanpa peninjauan ulang berisiko pada audit log dan enkripsi | **Sedang (K1 × D3 = 3)** | Risiko diterima sementara untuk lab (Bagian 6 & `.trivyignore.yaml` untuk `AWS-0132`) |
| **T-03** | Password `latihan` dan kunci dummy `test` tertulis di `docker-compose.yml` serta `.github/workflows/ci.yml` | `trivy-secret.yaml` (`allow-rules: password-latihan-lab`); scan D.2 baseline bersih & uji `uji-token.txt` (`ghp_...`) terdeteksi 1 CRITICAL (`github-pat`, dimasking) lalu dihapus; scan D.3: 0 temuan | Konfigurasi database & Floci lokal/CI · berbahaya bila nilai `latihan` dipakai ulang pada layanan production | **Rendah (K2 × D1 = 2)** | Risiko diterima (khusus lab lokal; production memakai password acak Railway) |
| **T-04** | Dependensi `league/commonmark` memiliki 1 security advisory tingkat **medium** | Lab C.1 `composer audit --locked` (`EXIT=1`, `PKSA-pfdn-kcbw-n4m7`, affected `>=2.6.0,<2.11.1`, dilaporkan `2026-12-22`). Uji C.2 `phpmailer/phpmailer:6.4.1` ditolak Composer & dikembalikan (`git restore`) | Lockfile `web/composer.lock` belum memuat versi terbaru setelah advisory terbit · potensi *memory exhaustion* pada pemrosesan Markdown | **Sedang (K2 × D2 = 4)** | **Selesai diperbaiki** via **PR #37** (`fix/composer-commonmark`, merge `ff2a9c2`) bersama pembaruan `nesbot/carbon` |

*(Catatan: `T-01` dan `T-02` contoh modul PHP polos — yaitu berkas `/vendor` terunduh publik, header versi Apache/PHP, dan proses `root` — **tidak terjadi** pada repo ini karena `web/Dockerfile` sudah memakai `DocumentRoot /var/www/html/public`, `USER www-data`, `expose_php = Off`, dan `ServerTokens Prod`.)*

---

## 3. Temuan per Tingkat (Tabel 8)

| Sumber | CRITICAL | HIGH | MEDIUM | LOW | Tingkat Gabungan (Tinggi / Sedang / Rendah) |
| :--- | :---: | :---: | :---: | :---: | :--- |
| Trivy image (B.2) | 0 | 63 | — | — | Sedang (`T-01`) |
| `trivy config` (D.1, tanpa ignorefile) | 0 | 1 (`AWS-0132`) | 0 | 1 (`AWS-0089`) | Sedang (`T-02`) |
| Secret (D.2–D.3) | 0 | 0 *(diizinkan `allow-rules`)* | 0 | 0 | Rendah (`T-03`) |
| `composer audit`, Larastan, Semgrep (C) | 0 | 0 | 1 (`league/commonmark`) | 0 | Sedang (`T-04`) |
| Checklist (A, butir gagal) | — | — | — | — | 1 butir gagal (butir `20`) |
| Kriteria kinerja P11 belum tercapai (Tabel 7 P11) | — | — | — | — | `Availability 30 hari ≥ 99,5%` *(non-CVE; dibawa ke prioritas P13)* |

---

## 4. Skor Kepatuhan (Tabel 2 — 20 Butir)

- **Lulus:** butir `1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19` = **19 dari 20**
- **Skor:** `19 ÷ 20 = 0,95` = **95,0%**
- **Target:** `0,90 × 20` = minimal **18 butir lulus** (**Tercapai**)
- **Butir gagal:** **`20`** (`trivy config` mentah pada `infra/storage-file/main.tf` menemukan `AWS-0089` LOW dan `AWS-0132` HIGH; pada CI `AWS-0089` tidak terblokir karena filter `--severity HIGH,CRITICAL`, dan `AWS-0132` diterima via `.trivyignore.yaml`).

---

## 5. Target vs Hasil (Tabel 9)

| Metrik | Target | Hasil | Selisih | Status | Sumber |
| :--- | :--- | :--- | :--- | :--- | :--- |
| CVE CRITICAL di image | `0` | `0` | `0` | **Tercapai** | Trivy `0.76.0` (B.2) |
| CVE HIGH di image | ada rencana | `63` (semua ada perbaikan) | perlu update & ukur ulang | **Dalam rencana** (PR #38) | Trivy `0.76.0` (B.2) |
| Kepatuhan konfigurasi | `≥ 90%` (`≥ 18/20`) | `95,0%` (`19/20`) | `+5,0 poin` | **Tercapai** | Tabel 2 |
| Port DB terbuka ke internet | `0` | `0` (`5432/tcp` internal) | `0` | **Tercapai** | Butir `11` (`docker compose ps db`) |
| Akun dengan MFA | `100%` | `100%` (semua anggota aktif 2FA) | `0` | **Tercapai** | Butir `16–17` |
| Secret di repo | `0` | `0` (`latihan` diterima via `allow-rules`) | `0` | **Tercapai dengan catatan** | `trivy fs` (D.2–D.3) |
| Dependensi rentan | `0` | `1` saat Lab C.1 → `0` setelah PR #37 | `0` (pasca merge) | **Tercapai** (PR #37) | `composer audit --locked` & CI |
| Waktu perbaikan | CRITICAL `≤ 3 hari`, HIGH `≤ 14 hari` | `T-04`: `2026-12-22 → 2026-12-26` (4 hari); `T-01` digest: PR #38 `2026-12-26` | sesuai target | **Tercapai** | Advisory & riwayat PR repo |
| Availability 30 hari *(rujukan P11 Tabel 7)* | `≥ 99,5%` | Belum diukur 30 hari *(P11 terkendala Render; kini aktif di Railway `/health` Passing)* | perlu monitor uptime | **Belum** *(masuk Tabel 11 P13)* | P11 Tabel 7 & status Railway |

---

## 6. Risiko yang Diterima

| Temuan | Keputusan | Alternatif yang Ditolak | Akibat yang Diterima & Waktu Tinjau Ulang |
| :--- | :--- | :--- | :--- |
| **T-02 (`AWS-0089`, LOW)** | **Terima risiko** (logging bucket S3 dinonaktifkan di `infra/storage-file/main.tf`) | Membuat bucket log terpisah untuk emulator Floci lokal | Tidak ada log akses objek pada lingkungan lab tanpa data pribadi; tidak memblokir CI karena filter `--severity HIGH,CRITICAL`. Ditinjau ulang bila pindah ke AWS produksi. |
| **T-02 (`AWS-0132`, HIGH)** | **Terima risiko** via `.trivyignore.yaml` (SSE-S3 bawaan cukup untuk lab Floci) | Menggunakan *customer managed key* (AWS KMS) | Biaya & kompleksitas KMS dihindari pada lab; tidak ada data pribadi produksi di bucket Floci. Ditinjau ulang saat migrasi ke AWS sungguhan. |
| **T-03 (`latihan` / `test`)** | **Terima risiko** via `allow-rules: password-latihan-lab` di `trivy-secret.yaml` | Menghapus seluruh konfigurasi compose default lab atau mengganti paksa setiap start lokal | Password `latihan` tetap berada di `docker-compose.yml` & CI sekali pakai; port DB tidak diekspos ke host dan production memakai password acak Railway. Ditinjau ulang bila ada perubahan mekanisme env lab di P13. |

---

## 7. Prioritas untuk P13 (Tabel 11)

| No | ID Temuan / P11 | Kuadran | Jenis Optimasi P13 | Rencana Perbaikan | Ukuran Sebelum (alat · angka) | Target | NIM |
| :-: | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `T-01` | Kerjakan dulu | `hardening` | Ukur ulang image setelah merge PR #38 (`php:8.4-apache@sha256:1811802e779f...`) dan pantau update digest via Dependabot | Trivy `0.76.0` · `63 HIGH`, `0 CRITICAL` | Penurunan CVE HIGH ber-perbaikan (`0 CRITICAL`) | `25161562074` (Davin) |
| 2 | `P11 B / F.2` | Kerjakan dulu | `worker/scale` | Naikkan `WORKERS` Apache prefork ke **4–8 worker** (±36–72 MB RAM, atau ±45–81 MB + induk) sesuai rekomendasi P11 F.2 no. 1 | P11 k6 `20 VU`: 1 worker `p95 = 2.330 ms` (`9,18 req/s`); 4 worker `443,22 ms` (`17,20 req/s`); P10 `100 VU` (`WORKERS=4`): `p95 = 862,20 ms` | `p95 ≤ 500 ms` @20 VU & turun di bawah `862 ms` @100 VU | `25161562005` (Jessica) |
| 3 | `T-04` | Kerjakan dulu | `hardening` | Verifikasi lanjutan `composer audit --locked` & pemantauan Dependabot rutin (cooldown 7 hari) | `composer audit` awal · `1` advisory medium (`league/commonmark`) | `0` advisory pada CI & `composer audit` lokal | `25161562040` (Irene) |
| 4 | `P11 Tabel 7` | Kerjakan dulu | `load balancer` | Aktifkan monitor uptime eksternal (mis. UptimeRobot) pada `/health` Railway untuk mengejar target `Availability 30 hari ≥ 99,5%` & siapkan kesiapan skala/replica | P11 Tabel 7 · `Availability 30 hari`: Belum diuji (kendala kartu Render) | `Availability ≥ 99,5%` terukur pada Railway `/health` | `25161562015` (Zulfa) |
| 5 | `T-02` & `P11` | Kalau sempat | `rightsizing biaya` | Evaluasi tuning OPcache/RAM Railway (EU West, 1 replica) untuk `4–8 worker` (±45–81 MB) & kesiapan desain bucket S3 produksi | Railway 1 replica · `AWS-0089` & `AWS-0132` diterima di lab Floci | Stabil, hemat biaya, & siap migrasi produksi | `25161562070` (Ahmad) |

---

## Lampiran Ringkas Bukti PR & CI (P12)

- **PR #37 (Merged):** `fix/composer-commonmark` — perbaikan `league/commonmark` & `nesbot/carbon` (`web/composer.lock`, merge `ff2a9c2`).
- **PR #38 (Merged):** `keamanan/digest` — pembaruan digest `php:8.4-apache` di `web/Dockerfile` & `web/Dockerfile.otel` (`635643a`).
- **Branch uji gagal (`uji/base-lama`):** diuji dengan `FROM php:8.4.12-apache` untuk membuktikan `Scan image, gagal bila CRITICAL` merah; **ditutup tanpa merge**.
- **Konfigurasi sudah ada di `main`:** `.github/workflows/ci.yml`, `.github/dependabot.yml`, `trivy-secret.yaml`, `.trivyignore.yaml`.
