# Roadmap Tugas Besar Cloud Computing — Kelompok 10 (`tb-kel10`)

> **Anggota:** 5 orang (izin dosen) · **Basis Aplikasi:** `hannyprastya/tb-laravel` · **Referensi Contoh:** `hannyprastya/tb-kel0`  
> **Catatan Penting:** Tidak wajib pakai role kaku — tugas cukup dibagi rata per pertemuan atau bergilir, yang penting **kelima anggota punya bukti PR, review, lab individu, dan paham seluruh sistem**.

---

## 1. Gambaran Singkat & Cara Kerja Tim (5 Orang)

- **Bobot Nilai:** Tidak ada UTS. **UAS = Tugas Besar (50% nilai akhir)**.
- **Pembagian Nilai:** Produk & IaC (**25**) + Uji & Observabilitas (**15**) + Arsitektur & Dokumen (**30**) + Presentasi & Laporan (**10**) + Tanya Jawab Individu (**20**).
- **Rumus per Orang:** `(Skor Kelompok maks. 80) × Faktor Kontribusi (0,5–1,0) + Tanya Jawab Individu (maks. 20)`.
- **Supaya Faktor Kontribusi = `1,0` untuk semua (5 orang):**
  1. **Semua 5 orang** wajib punya commit, Pull Request (PR), dan ikut review PR teman di repo `tb-kel10`.
  2. **Semua 5 orang** wajib mengerjakan lab individu (P11 OTel dan P14 Terraform) memakai NIM masing-masing.
  3. **Semua 5 orang** wajib mengisi `Lembar Individu.docx` sendiri tanpa AI (maks. 2 halaman/orang).
  4. **Semua 5 orang** harus paham alur besar aplikasi & docs, karena pertanyaan UAS diacak lintas bagian.

### Daftar Anggota Kelompok 10 (Isi Bersama)
**Kasus Dipilih:** Kasus 10 *(judul lengkap kasus menyusul)*

| No | Nama Lengkap | NIM | Username GitHub | Fokus Utama / Catatan (Boleh Bergilir) |
|----|--------------|-----|-----------------|----------------------------------------|
| 1 | Davin Putra Fibrian | 25161562074 | `@VinLvy` | *(setup repo & starter Laravel, pemilik repo)* |
| 2 | *(menyusul)* | | `@` | |
| 3 | *(menyusul)* | | `@` | |
| 4 | *(menyusul)* | | `@` | |
| 5 | *(menyusul)* | | `@` | |

---

## 2. Aturan Starter `tb-laravel` vs Contoh `tb-kel0`

1. **Pakai kode awal dari `hannyprastya/tb-laravel`** (jangan ambil kode dari `tb-kel0`, karena `tb-laravel` versi lebih baru dengan perbaikan keamanan, Docker, K8s, dan Terraform).
2. **`tb-kel0` hanya untuk melihat contoh bentuk dokumen (`docs/`) dan struktur akhir.** Jangan menyalin teks/kode kasusnya (**≥ 50% sama = plagiat, nilai 0**).
3. **Semua fitur kasus kelompok ditaruh di slot `Kasus/`** (ikuti panduan `web/KASUS.md` di starter): `routes/kasus.php`, `app/*/Kasus/`, `database/migrations/2026_12_01_*`, `resources/views/kasus/`, `tests/Feature/Kasus/`, `web/tests/kasus.sh`. Jangan edit file inti Laravel starter kecuali saat hardening P13.
4. **`docs/` di `tb-laravel` masih kosong.** Semua dokumen desain, hasil tes, dan evaluasi harus dibuat kelompok sendiri sesuai kasus yang dipilih.

---

## 3. Panduan Singkat untuk Pemula (Wajib Dibaca Semua Anggota)

### A. Cara Kerja GitHub (Agar Tidak Bentrok & Tidak Push ke `main`)
Setiap kali mau mengerjakan tugas apa pun (kode, konfigurasi, maupun file di `docs/`), ikuti 6 langkah ini dari terminal:

```bash
# 1. Pastikan posisi di main dan ambil update terbaru dari teman
git switch main
git pull origin main

# 2. Buat branch baru untuk tugasmu (contoh: docs-kebutuhan atau fitur-pendaftaran)
git switch -c nama-branch-kamu

# 3. Kerjakan tugas / edit file...

# 4. Simpan perubahan ke branch kamu
git add .
git commit -m "Jelaskan singkat apa yang dikerjakan"
git push -u origin nama-branch-kamu
```

5. Buka halaman GitHub repo `tb-kel10` → klik tombol hijau **Compare & pull request** → klik **Create pull request**.
6. Minta **1 teman lain** mengecek dan klik **Approve**, pastikan tanda centang CI (`build-test-deploy`) berwarna **hijau**, lalu klik **Merge pull request**.

### B. Cara Pakai GitHub Codespaces (Gratis, Tanpa Kartu Kredit)
- **Akun pribadi (GitHub Free) boleh dipakai** (kuota 60 jam/bulan mesin 2-core, cukup untuk 1–3 jam per pertemuan). *Student Pack opsional* jika ingin naik jadi 90 jam/bulan. **Jangan pernah memasukkan kartu kredit.**
- Atur di `github.com/settings/codespaces`: **Idle timeout = 15 menit**, **Retention period = 7 hari**.
- **Cara buka:** Buka repo `tb-kel10` di GitHub → tombol hijau **Code** → tab **Codespaces** → pilih codespace milikmu sendiri (tiap anggota buat 1 di akun masing-masing).
- **Saat codespace baru pertama kali dibuka**, jalankan sekali di terminal bawah agar jam sesuai WIB:
  ```bash
  echo 'export TZ=Asia/Jakarta' >> ~/.bashrc && source ~/.bashrc
  ```
- **Cara buka web aplikasi:** Setelah menjalankan `docker compose up ...`, klik tab **PORTS** di panel bawah → cari port **8080** → klik ikon bola dunia (**Open in Browser**).
- **Wajib sebelum menutup laptop:** jalankan `git push`, lalu buka `github.com/codespaces` → klik titik tiga `...` → **Stop codespace** (kalau cuma menutup tab browser, kuota jam terus berjalan selama 15 menit).

### C. Keamanan Dasar (Jangan Sampai Terkena Penalti / CI Merah)
- Wajib aktifkan **2FA (verifikasi 2 langkah)** di akun GitHub masing-masing (plus Render, Neon, Supabase untuk pemegang akunnya).
- **Dilarang keras** menyimpan file `.env`, `APP_KEY` produksi, access key, token, `*.tfstate`, `terraform.tfvars`, atau `*.dump` ke dalam repo GitHub.

---

## 4. Roadmap Step-by-Step (Fase 0 → Pertemuan 16)

### Fase 0 · Invite Anggota & Pasang Starter Laravel *(Posisi Saat Ini)*
**Tujuan:** Kelima anggota terhubung ke repo `tb-kel10`, starter `tb-laravel` sudah jalan di Docker/Codespaces, dan `main` terlindungi aturan PR.

1. **Invite semua anggota:** Pemilik repo `tb-kel10` masuk ke GitHub repo → **Settings → Collaborators → Add people** → undang 4 teman lainnya. Semua anggota klik **Accept invitation** di email/GitHub dan aktifkan **2FA**.
2. **Sepakati kasus & bagi tugas awal:** Pilih **1 kasus dari 10 daftar kasus Modul P8**, isi tabel anggota di Bagian 1, lalu laporkan daftar nama + kasus ke PJ Matkul sebelum P8.
3. **Pasang starter `tb-laravel` (dikerjakan 1 orang lewat branch, direview teman):**
   ```bash
   git switch -c setup/starter-laravel
   git clone --depth 1 https://github.com/hannyprastya/tb-laravel /tmp/starter
   cp -R /tmp/starter/{web,deploy,infra,observability,tests,.github} .
   cp /tmp/starter/{docker-compose.yml,trivy-secret.yaml,.trivyignore.yaml,.gitignore} .
   cp /tmp/starter/README.md README-starter.md
   rm -rf /tmp/starter
   ```
   - Buka `README-starter.md`, salin bagian pentingnya ke `README.md` (cantumkan nama kasus & 5 anggota), lalu hapus `README-starter.md`.
   - Buka `docker-compose.yml`, ubah `APP_PEMILIK` menjadi `Kelompok 10 - <Nama Kasus>`.
   - Buka semua file di `deploy/k8s/*.yaml`, ganti `nim-00000000` dengan `nim-<NIM_KETUA_ATAU_PEMILIK_KLASTER>`.
4. **Tes nyala di Codespaces (mesin 2-core):**
   ```bash
   docker compose up -d --build --wait    # tunggu beberapa menit saat build pertama
   bash tests/fungsional.sh               # cek semua hasil harus "Lulus"
   docker compose run --rm --build uji    # jalankan test PHPUnit
   ```
   *(Jika halaman di port 8080 tampil polos tanpa CSS, jalankan:)*
   ```bash
   export APP_URL=https://${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN} PAKSA_APP_URL=1
   docker compose up -d --wait
   ```
5. **Merge & kunci branch `main`:** Commit → push → buat PR ke `main` → minta teman review & tunggu CI GitHub hijau → Merge. Setelah itu masuk **Settings → Rules → Rulesets → New branch ruleset** untuk `main`: centang **Require a pull request before merging** dan **Require status checks to pass** (pilih `build-test-deploy`).
6. **Semua anggota wajib tes sendiri:** Setelah PR di-merge, 4 anggota lain buka Codespaces masing-masing dari `tb-kel10` dan coba jalankan `docker compose up -d --build --wait` agar semua paham cara menyalakannya.

---

### Pertemuan 8 · Analisis Kebutuhan, Keputusan & Desain v1 *(Kelompok)*
**Tujuan:** Menentukan berapa besar sistem yang dibutuhkan dan di cloud mana target idealnya nanti, sebelum membuat fitur kasus.

1. **Ukur baseline starter:** Jalankan aplikasi starter di Codespaces, cek pemakaian RAM/CPU (`docker stats`) dan waktu respon dasar sebagai bahan hitungan angka.
2. **Bagi dokumen ke 5 orang (buat 5 PR terpisah agar adil):**
   - **Orang 1 — `docs/kebutuhan.md` (Bagian 1–3):** Latar belakang kasus, pola beban, asumsi ukur, dan hitung tabel kapasitas **1.000 & 10.000 pengguna**.
   - **Orang 2 — `docs/kebutuhan.md` (Bagian 4–5):** Target layanan (uptime, latency, RPO/RTO) dan daftar kebutuhan fungsional kasus.
   - **Orang 3 — `docs/keputusan.md`:** Cek regulasi (UU PDP, PP 71/2019, aturan sektor), bandingkan 4 pilihan cloud (VM, Container, K8s, Serverless), buat tabel skor berbobot & uji kepekaan.
   - **Orang 4 — `docs/arsitektur.md` (v1):** Gambar diagram **C4 Konteks** + **C4 Container** pakai kode Mermaid.
   - **Orang 5 — `docs/adr/` (3 ADR awal):** Tulis `0001` (pilihan compute/starter), `0002` (database terkelola), `0003` (pilihan region).
3. Saling review dan merge semua PR ke `main`.

---

### Pertemuan 9 · Bikin Fitur Kasus + Deploy Live Pertama *(Kelompok · Tiap Anggota ≥ 1 PR)*
**Tujuan:** Fitur kasus kelompok sudah berjalan di web dan bisa diakses publik lewat internet (URL Render).

1. **Bagi pengerjaan modul kasus ke 5 PR nyata** (ikuti aturan folder `web/KASUS.md`):
   - **PR 1:** Tabel database (`database/migrations/2026_12_01_*.php`) + Model (`app/Models/Kasus/`) + `KasusSeeder.php`.
   - **PR 2:** Halaman publik & API JSON (`routes/kasus.php` grup `publik` & `api`, plus view baca-saja).
   - **PR 3:** Halaman form & proses inti login (`routes/kasus.php` grup `web`+`auth`, Controller, validasi & transaksi anti-bentrok).
   - **PR 4:** Fitur upload/unduh file kasus ke object storage `s3` (ikuti pola `BerkasController` starter).
   - **PR 5:** Pengujian otomatis modul (`tests/Feature/Kasus/*Test.php` dan `web/tests/kasus.sh`).
2. **Tes lokal:** Pastikan `bash tests/fungsional.sh` (F-01..F-20 + K-xx kasus) dan `docker compose run --rm --build uji` lulus semua.
3. **Deploy ke Cloud Gratis (tanpa kartu kredit):**
   - **Neon (Database):** Buat akun & project PostgreSQL 17 → salin connection string **pooled** (akhiran `?sslmode=require`).
   - **Supabase (Storage):** Buat akun & project → masuk menu **Storage** → buat bucket **Private** → masuk **Project Settings → Storage → S3 Connection** → salin Endpoint, Region, dan buat S3 Access Key.
   - **Render (Web Hosting):** Buat **Web Service → Deploy an existing image** pakai alamat `ghcr.io/<pemilik>/tb-kel10:<tag>` (pastikan paket GHCR di GitHub diset **Public**). Buat `APP_KEY` via `docker compose run --rm --entrypoint php app artisan key:generate --show`, lalu masukkan ke **Environment** Render bersama `APP_PEMILIK`, `APP_URL`, `DATABASE_URL`, `MIGRASI_SAAT_START=1`, `JALANKAN_WORKER=1`, dan semua variabel `AWS_*` Supabase. Atur **Health Check Path** ke `/health`.
4. **Aktifkan Auto-Deploy di GitHub:** Masukkan `RENDER_DEPLOY_HOOK` di **Settings → Secrets → Actions** dan `RENDER_ENABLED` = `true` di tab **Variables**. Catat URL live di `README.md`.

---

### Pertemuan 10 · CI/CD, Uji Fungsional, Uji Beban (k6) & Uptime *(Kelompok)*
**Tujuan:** Membuktikan aplikasi kuat menghadapi input salah, trafik ramai, dan bisa pulih saat database sempat mati.

1. **Cek Pipeline CI:** Pastikan `.github/workflows/ci.yml` berjalan hijau otomatis tiap ada PR/push ke `main`.
2. **Tulis kriteria lulus dulu** di `docs/pengujian.md` sebelum mulai menguji.
3. **Jalankan Load Test k6 (hanya di Codespaces/lokal, DILARANG menembak URL Render):**
   ```bash
   docker run --rm -i --network tb-kel10_default -e URL=http://app:8080 -e RUTE=/rute-kasus \
     grafana/k6:1.8.2 run --vus 25 --duration 1m - < tests/k6/uji.js
   ```
   Ulangi untuk `50` dan `100` VU; catat rata-rata, `p95`, throughput, dan error rate ke `docs/pengujian.md`.
4. **Pasang Uptime Monitor (≥ 24 jam):** Gunakan layanan gratis (mis. UptimeRobot) untuk mengecek `<URL_RENDER>/health` tiap 5 menit.
5. **Uji Pemulihan (MTTR):** Jalankan `bash tests/pantau.sh` di satu terminal, lalu di terminal lain hentikan DB 20 detik (`docker compose stop db`, tunggu, lalu `docker compose start db`), ulangi 3 kali dan catat waktu pulihnya.

---

### Pertemuan 11 · Observabilitas Individu (OTel), Alert & Runbook *(Individu + Kelompok)*
**Tujuan:** Tiap anggota bisa melacak kelambatan aplikasi lewat Grafana & kelompok punya prosedur tanggap gangguan.

1. **Wajib dikerjakan 5 anggota masing-masing** (di Codespaces/laptop sendiri, simpan angka & screenshot untuk `Lembar Individu.docx`):
   - Nyalakan stack OpenTelemetry + Grafana dengan NIM masing-masing:
     ```bash
     export NIM=NIM_KAMU COMPOSE_FILE=docker-compose.yml:deploy/compose/otel.yml
     docker compose up -d --build --wait
     ```
   - Buka port **3000** (Grafana) di tab PORTS.
   - Jalankan beban campuran `tests/k6/uji-otel.js` ke rute kasus / `/`, lalu bandingkan `WORKERS=1` vs `WORKERS=4` (pakai `COMPOSE_FILE=$COMPOSE_FILE:deploy/compose/workers.yml WORKERS=1 docker compose up -d --wait`). Catat angka `p95`, req/s, dan letak bottleneck di trace Tempo/Prometheus.
2. **Susun SLO & Alert (Kelompok):**
   - Hitung target SLO, error budget 30 hari, & burn rate di `docs/pengujian.md`.
   - Update `observability/alert-rules.yaml` dan `observability/slo-dashboard.json` (ganti `runbook_url` dan sesuaikan rute kasus), lalu coba matikan `db` sebentar saat k6 jalan untuk membuktikan alert berubah jadi **Firing** dan catat berapa detik waktu deteksinya.
3. **Buat dokumen panduan insiden:** Tulis `docs/runbook.md` (langkah deploy, rollback, tangani alert) dan `docs/postmortem-latihan-1.md`.

---

### Pertemuan 12 · Audit Keamanan & Rencana Perbaikan *(Kelompok)*
**Tujuan:** Memeriksa celah keamanan aplikasi, dependensi, dan konfigurasi sebelum masuk tahap optimasi.

1. **Cek 20 butir checklist keamanan** (2FA 5 anggota, ruleset `main`, `web/public/` sebagai docroot, container `www-data`, koneksi DB TLS, bucket privat, secret aman).
2. **Catat hasil semua alat scan** (bisa dilihat dari log CI atau jalankan via Docker): `composer audit`, `npm audit`, Semgrep, Larastan level 5, `trivy config`, `trivy fs --scanners secret`, dan `trivy image`.
3. **Tulis `docs/keamanan.md`:**
   - Catat temuan nyata di starter (salah satunya: header `Strict-Transport-Security` dan `Content-Security-Policy` belum dipasang di `web/docker/apache.conf`).
   - Jelaskan alasan risiko yang diterima (`.trivyignore.yaml` dan `trivy-secret.yaml`).
   - Buat **tabel 5 prioritas perbaikan** untuk dieksekusi di P13 (1 perbaikan untuk tiap anggota).

---

### Pertemuan 13 · Lab Kubernetes + 5 Optimasi Terukur + Hitung Biaya *(Kelompok)*
**Tujuan:** Membuktikan performa dan keamanan meningkat lewat angka *sebelum vs sesudah*, serta menghitung biaya cloud bulanan.

1. **Lab Kubernetes (`kind`) + HPA + Linkerd:** Jalankan manifest di `deploy/k8s/` sesuai modul P13 *(catatan: menjalankan aplikasi di K8s/mesh juga berkesempatan mendapat nilai tambah maks. +5)*.
2. **Bagi 5 eksperimen optimasi ke 5 anggota** *(prinsip: ukur dulu → ubah 1 hal → ukur lagi dengan skenario yang sama)*:
   - **Anggota 1:** Uji variasi `WORKERS` Apache (`1, 2, 4, 8`) dengan `uji-maks.js`.
   - **Anggota 2:** Uji Load Balancer Nginx + 2 replika (`COMPOSE_FILE=docker-compose.yml:deploy/compose/lb.yml docker compose up -d --build --wait --scale app=2`, ingat jalankan `docker compose restart nginx` setelah scale!) + matikan 1 replika untuk uji tahan gagal.
   - **Anggota 3:** Uji Cache Nginx pada halaman grup `publik` (cek header `X-Cache-Status` MISS→HIT, halaman login harus `BYPASS`).
   - **Anggota 4:** Tambah header keamanan `Strict-Transport-Security` dan `Content-Security-Policy` di `web/docker/apache.conf`, lalu ukur ulang k6 untuk membuktikan performa tidak turun.
   - **Anggota 5:** Rightsizing RAM/CPU container (`docker stats` → `deploy/k8s/*.yaml` & target cloud) + hitung penghematan jadwal scaling.
3. **Dokumentasi:** Tulis `docs/optimasi.md` (tabel sebelum vs sesudah + trade-off) dan `docs/biaya.md` (rincian biaya target 10.000 pengguna/bulan + perbandingan serverless).

---

### Pertemuan 14 · Antrean/Jadwal Kasus, 5 Komponen Terraform & Ansible *(Individu + Kelompok)*
**Tujuan:** Tugas lambat berjalan di belakang layar lewat antrean, dan seluruh 5 anggota punya bukti Infrastruktur sebagai Kode (Terraform).

1. **Fitur Event-Driven Kasus:** Buat Job & Jadwal di `app/Jobs/Kasus/`, `app/Console/Commands/Kasus/`, dan `routes/kasus-jadwal.php` (harus **idempoten** agar tidak mengirim ganda, punya retry/backoff, dan lolos uji dengan `QUEUE_CONNECTION=sqs` ke Floci).
2. **Wajib 1 Komponen Terraform per Anggota (Total 5 Folder di `infra/`):**
   Starter hanya memberi 2 folder (`storage-file/` dan `antrean/`), jadi tambahkan 3 komponen baru agar pas 5 orang:
   - **Orang 1:** `infra/storage-file/` *(Floci S3 — sudah ada di starter)*
   - **Orang 2:** `infra/antrean/` *(Floci SQS + DLQ — sudah ada di starter)*
   - **Orang 3:** `infra/db-dev/` *(Docker PostgreSQL lokal, provider `kreuzwerker/docker`)*
   - **Orang 4:** `infra/db-neon/` *(Neon PostgreSQL, provider `kislerdm/neon`)*
   - **Orang 5:** `infra/storage-backup/` *(bucket arsip/backup di Floci) atau `infra/jaringan/`*
   - **Alur wajib setiap folder:** `terraform init` → `validate` → `plan` → `apply` → `plan` ulang (harus *No changes*) → `trivy config` → `destroy`. **Jangan commit `*.tfstate` atau `terraform.tfvars`.**
3. **Dokumen & Lab:** Tempel contoh hasil `terraform plan` ke `README.md`, tulis `docs/komponen.md`, `docs/jaringan.md`, tambah *sequence diagram* di `docs/arsitektur.md`, buat ADR antrean, dan kerjakan lab Ansible.

---

### Pertemuan 15 · Uji Ketahanan, Gladi Gangguan & Evaluasi Akhir *(Kelompok)*
**Tujuan:** Memastikan aplikasi tahan banting, backup bisa dipulihkan, dan semua dokumen siap presentasi UAS.

1. **Uji DB mati/macet & Backup-Restore:** Pastikan `F-18..F-20` + uji kasus lulus (error 503 ramah), lalu praktikkan `pg_dump` dan `pg_restore` ke database baru untuk mengecek semua baris kembali utuh.
2. **Gladi bersih skenario gangguan (±3 menit):** Simulasikan gangguan aman (mis. matikan container / bekukan DB), tunjukkan cara tim **mendeteksi** (alert/trace/uptime) dan **memulihkan** (ikuti `docs/runbook.md`), lalu catat waktu pulihnya.
3. **Tulis dokumen final:** `docs/postmortem.md` (blameless), `docs/evaluasi.md` (SPOF, hitung ketersediaan, RPO/RTO, 6 pilar Well-Architected, biaya, trade-off), ADR strategi DR, dan diagram deployment final di `docs/arsitektur.md`.
4. **Cek kebersihan akhir bersama (5 orang):** Pastikan semua gambar diagram cocok dengan isi kode & `infra/`, semua link valid, tidak ada sisa teks percakapan AI, dan bebas plagiat (< 50%).

---

### Pertemuan 16 · Pengumpulan & Presentasi UAS *(50% Nilai Akhir)*
**Tujuan:** Demo berjalan lancar, seluruh berkas terkumpul tepat waktu, dan semua 5 anggota siap menjawab tanya-jawab acak.

1. **Berkas yang dikumpulkan ke PJ Matkul:**
   - `Kelompok10_UAS.pdf` *(maks. 15 halaman: rangkuman kebutuhan s/d pelajaran + tabel kontribusi yang disetujui kelima anggota + lampiran `Lembar Individu` tiap orang)*.
   - `Kelompok10_UAS_Slide.pdf` *(maks. 12 slide)*.
   - **URL Demo Live** (HTTPS Render — pastikan dibuka dulu 2 menit sebelum maju agar tidak sedang tidur) + **Link Repo `tb-kel10`**.
2. **Cadangan demo:** Rekam video singkat + ambil screenshot aplikasi & skenario gangguan sebagai cadangan jika internet bermasalah.
3. **Latihan Presentasi (Wajib 5 Anggota Berbicara, Total 10 Menit = ±1,5–2 Menit/Orang):**
   - Bagi giliran bicara dengan rapi: *Masalah & Kebutuhan → Arsitektur C4 & ADR → Demo Live + Skenario Gangguan (±3 menit) → Hasil Uji, SLO & Optimasi → Biaya, Trade-off & Pelajaran*.
   - Latihan saling lempar pertanyaan acak lintas bagian selama 5–10 menit sebelum hari H.

---

## 5. Checklist Cepat Sebelum Kumpul Akhir

- [ ] `README.md` lengkap (nama sistem, kasus, 5 anggota, URL demo, cara jalan, output `terraform plan`, link ke `docs/`)
- [ ] `web/` (modul `Kasus/` + test), `Dockerfile`, `docker-compose.yml`, `.github/workflows/ci.yml` (hijau di `main`)
- [ ] `infra/` berisi 5 komponen Terraform (1 per anggota) tanpa `*.tfstate` / secret
- [ ] `observability/` (`alert-rules.yaml`, `slo-dashboard.json`) & `deploy/compose/otel.yml`
- [ ] `docs/` lengkap: `kebutuhan.md`, `keputusan.md`, `arsitektur.md`, `adr/` (3–5+ file), `pengujian.md`, `runbook.md`, `postmortem-latihan-1.md`, `postmortem.md`, `keamanan.md`, `optimasi.md`, `biaya.md`, `komponen.md`, `jaringan.md`, `evaluasi.md`
- [ ] Tidak ada file `.env`, password produksi, access key, atau kunci privat di seluruh repo
- [ ] Semua 5 anggota sudah mengisi `Lembar Individu.docx` masing-masing tanpa AI
