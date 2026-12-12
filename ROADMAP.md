# Roadmap Tugas Besar Cloud Computing — Kelompok 10 (`tb-kel10`)

> **Anggota:** 5 orang (Davin + Anggota 1–4) · **Basis Aplikasi:** `hannyprastya/tb-laravel` · **Referensi Contoh:** `hannyprastya/tb-kel0`  
> **Prinsip Kerja:** Roadmap disusun **berbasis fase & fitur (tidak terikat nomor pertemuan)** agar tim bisa mencicil pekerjaan lebih cepat, paralel, dan tidak saling tunggu.  
> **Catatan Penting:** Semua 5 anggota wajib punya **commit, Pull Request (PR), review PR teman, lab individu (OTel & Terraform), dan memahami alur besar sistem** untuk tanya jawab UAS.

---

## 1. Daftar Anggota & Panduan Kerja Masing-Masing

**Kasus Dipilih:** Kasus 10 — **Portal Berita Kampus** *(artikel dan foto; sesekali satu berita dibaca puluhan ribu orang)*

| Peran | Nama Lengkap | NIM | Username GitHub | Panduan Step-by-Step | Fokus Utama |
|-------|--------------|-----|-----------------|----------------------|-------------|
| **Davin** | Davin Putra Fibrian | 25161562074 | `@VinLvy` | [panduan/davin.md](panduan/davin.md) | Lead Architect, DB/Core Kasus 10, S3, Deploy Cloud, Hardening, K8s, SQS, Terraform Neon, Evaluasi |
| **Anggota 1** | Ahmad Elifia Ashari | 25161562070 | `@ahmadelifia45-max` | [panduan/anggota-1.md](panduan/anggota-1.md) | Kebutuhan Layanan, Halaman/API Publik Kasus, Uptime & Pengujian, Uji Workers, TF `storage-file`, Postmortem |
| **Anggota 2** | Irene Patrisia Putri A.P | 25161562040 | `@irenepatrisiastudent-web` | [panduan/anggota-2.md](panduan/anggota-2.md) | Keputusan Cloud, Menu/Dasbor & `kasus.sh`, Uji Fungsional, Postmortem Latihan, Keamanan, Uji LB Nginx, TF `antrean`, Jaringan |
| **Anggota 3** | Zulfa Ulin Nuha | 25161562015 | `@ulin-26` | [panduan/anggota-3.md](panduan/anggota-3.md) | Diagram Arsitektur C4, Uji `k6` (P10), Uji PHPUnit Kasus, Runbook, Uji Cache & Rekap Optimasi, TF `db-dev` |
| **Anggota 4** | Jessica Mutiara Indah Sari Kasea | 25161562005 | `@jessicamutiarakasea-ubhi` | [panduan/anggota-4.md](panduan/anggota-4.md) | 3 ADR Awal, Uji Pulih MTTR (P10), Seeder & `README.md`, Rightsizing & Biaya, TF `storage-backup`, Komponen, Laporan P9/P10/UAS & Slide |

### Rumus Penilaian & Syarat Kontribusi
- **Bobot Nilai:** Tidak ada UTS. **UAS = Tugas Besar (50% nilai akhir)**.
- **Pembagian Nilai:** Produk & IaC (**25**) + Uji & Observabilitas (**15**) + Arsitektur & Dokumen (**30**) + Presentasi & Laporan (**10**) + Tanya Jawab Individu (**20**).
- **Rumus per Orang:** `(Skor Kelompok maks. 80) × Faktor Kontribusi (0,5–1,0) + Tanya Jawab Individu (maks. 20)`.
- **Supaya Faktor Kontribusi = `1,0` untuk semua (5 orang):**
  1. Semua 5 orang wajib punya **commit, Pull Request (PR), dan ikut me-review PR teman** di repo `tb-kel10`.
  2. Semua 5 orang wajib mengerjakan **lab individu (OTel dan Terraform)** memakai NIM masing-masing.
  3. Semua 5 orang wajib mengisi `Lembar Individu.docx` sendiri tanpa AI (maks. 2 halaman/orang).
  4. Semua 5 orang harus paham alur besar aplikasi & `docs/`, karena pertanyaan UAS diacak lintas bagian.

---

## 2. Aturan Starter `tb-laravel` vs Contoh `tb-kel0`

1. **Pakai kode awal dari `hannyprastya/tb-laravel`** (jangan ambil kode dari `tb-kel0`, karena `tb-laravel` versi lebih baru dengan perbaikan keamanan, Docker, K8s, dan Terraform).
2. **`tb-kel0` hanya untuk melihat contoh bentuk dokumen (`docs/`) dan struktur akhir.** Jangan menyalin teks/kode kasusnya (**≥ 50% sama = plagiat, nilai 0**).
3. **Semua fitur kasus kelompok ditaruh di slot `Kasus/`** (ikuti panduan [web/KASUS.md](web/KASUS.md)): `routes/kasus.php`, `app/*/Kasus/`, `database/migrations/2026_12_01_*`, `resources/views/kasus/`, `tests/Feature/Kasus/`, `web/tests/kasus.sh`. Jangan edit file inti Laravel starter kecuali saat tahap hardening Apache.
4. **`docs/` dibuat bertahap sesuai fitur yang sudah dikerjakan.** Jangan menulis angka pengujian fiktif sebelum aplikasi benar-benar diuji.

---

## 3. Aturan Kerja GitHub & Anti-Bentrok (Paralel Tanpa Saling Tunggu)

### Mengapa Wajib Pakai Branch & Pull Request (Tidak Langsung di `main`)?
1. **Syarat penilaian dosen:** Bukti kontribusi utama dinilai dari riwayat **commit, Pull Request (PR), dan review PR**. Push langsung ke `main` menghilangkan bukti PR & review.
2. **Proteksi Ruleset & CI:** Branch `main` dikunci agar setiap perubahan dicek dulu oleh workflow `build-test-deploy` ([.github/workflows/ci.yml](.github/workflows/ci.yml)). Kode yang gagal tes atau mengandung secret otomatis ditolak sebelum masuk `main`.
3. **Anti-bentrok saat kerja bareng:** Jika 2 orang sama-sama bekerja di `main` lalu satu orang push duluan, push orang kedua akan ditolak Git. Dengan branch sendiri per tugas, semua anggota bebas push kapan saja.

### Cara Memastikan Anggota Tidak Saling Menunggu & Tidak Merge Conflict
- **1 File = 1 Penanggung Jawab Utama:** Pembagian di Bagian 5 memastikan anggota 1–4 memegang file `docs/*.md`, `infra/*/`, dan `web/...` yang berbeda.
- **Pekerjaan yang bisa dimulai secara paralel (draf awal):**
  - `docs/keputusan.md` (Anggota 2), draf `docs/arsitektur.md` v1 (Anggota 3 — sinkronkan Provider·Region dengan `keputusan.md` sebelum merge), draf `docs/adr/0001..0003` (Anggota 4 — sinkronkan angka `kebutuhan.md` & skor matriks `keputusan.md` sebelum merge).
  - Semua folder Terraform di `infra/` (`storage-file`, `antrean`, `db-dev`, `storage-backup`, `db-neon`).
  - Eksperimen OTel individu & uji performa lokal.
- **Pekerjaan yang menunggu fondasi dari Davin (`main`):**
  - Setelah Davin merge **fondasi DB & inti Kasus 10**, barulah Anggota 1–4 menarik update (`git pull origin main`) dan langsung mengerjakan view publik, menu/dasbor + `kasus.sh`, tes PHPUnit, dan `KasusSeeder` **secara paralel** di file masing-masing.
  - Dokumen hasil (`pengujian.md`, `optimasi.md`, `postmortem.md`) ditulis setelah aplikasinya berjalan dan angkanya diukur.

### 6 Langkah Wajib Setiap Mengerjakan Tugas
```bash
# 1. Pindah ke main dan ambil versi terbaru
git switch main
git pull origin main

# 2. Buat branch baru (pakai nama branch di panduan masing-masing)
git switch -c nama-branch-tugasmu

# 3. Kerjakan / edit file sesuai panduan...

# 4. Simpan dan kirim ke GitHub
git status
git add .
git commit -m "Jelaskan singkat apa yang dikerjakan"
git push -u origin nama-branch-tugasmu
```
5. Buka repo `tb-kel10` di GitHub → klik **Compare & pull request** → **Create pull request**.
6. Tunggu check CI `build-test-deploy` berwarna **hijau** → minta 1 teman klik **Approve** → klik **Merge pull request**.

### Aturan Codespaces & Keamanan
- Atur di `github.com/settings/codespaces`: **Idle timeout = 15 menit**, **Retention period = 7 hari**, pakai mesin **2-core** (gratis, jangan masukkan kartu kredit).
- Saat codespace baru pertama kali dibuka, atur WIB:
  ```bash
  echo 'export TZ=Asia/Jakarta' >> ~/.bashrc && source ~/.bashrc
  ```
- Wajib `git push`, lalu klik **Stop codespace** di `github.com/codespaces` sebelum menutup laptop.
- Wajib aktifkan **2FA** di GitHub (plus Render, Neon, Supabase untuk pemegang akun).
- **Dilarang keras** commit `.env`, `APP_KEY` produksi, access key, token, `*.tfstate`, `terraform.tfvars`, atau `*.dump`.

---

## 4. Roadmap Berbasis Fase & Deliverable (Tanpa Terikat Pertemuan)

### Fase 0 · Setup Kolaborator, Starter Laravel & Proteksi `main`
**Target:** Kelima anggota terhubung sebagai Collaborator, starter jalan di Codespaces, dan `main` terkunci ruleset.
- [x] Pasang starter `tb-laravel` & merge ke `main` (**Davin**).
- [x] Aktifkan **Ruleset `main`**: centang **Require a pull request before merging**, **Required approvals: 1**, dan **Require status checks to pass** (`build-test-deploy`).
- [x] Invite seluruh anggota di **Settings → Collaborators → Add people** (Anggota 1–4 sudah bergabung dan username terisi), semua aktifkan **2FA**, dan ambil screenshot Collaborators (P9 A.3).
- [ ] Laporkan nomor kelompok, nama + NIM anggota, dan kasus (**Portal Berita Kampus**) ke PJ Matkul.
- [ ] Ke-5 anggota menyalakan aplikasi di Codespace masing-masing (`docker compose up -d --build --wait` & `bash tests/fungsional.sh`).

### Fase 1 · Analisis Kebutuhan, Keputusan Cloud & Desain Arsitektur v1 *(Selaras Modul P9)*
**Target:** Fondasi dokumen desain `docs/` selesai lewat PR (masing-masing anggota minimal 1 PR ter-merge & 1 review) dan dikompilasi ke `Kelompok10_Praktikum9.pdf`.
- **Davin:** Ukur baseline starter, selaraskan 5 pertanyaan workload + asumsi + tabel `1.000` & `10.000` pengguna sesuai rumus P9 B.1–B.3 di `docs/kebutuhan.md` Bag. 1–3 (`davin/kebutuhan-awal` ✅).
- **Anggota 1:** Lengkapi `docs/kebutuhan.md` Bag. 4–5 (target uptime & `latency p95` berangka, RPO/RTO, kebutuhan fungsional Kasus 10) lewat `a1/kebutuhan`.
- **Anggota 2:** Tulis `docs/keputusan.md` (cek regulasi & status `GUGUR`, 3–4 alternatif + padanan 2 provider + biaya kalkulator dari ukuran `kebutuhan.md`, matriks di **Google Sheets/Excel** dengan `SUM` & `SUMPRODUCT` + **screenshot C.4**, uji kepekaan ±10 poin, model deployment, kode region, lock-in & exit plan, jadwal tinjau ulang) lewat `a2/keputusan`.
- **Anggota 3:** Tulis `docs/arsitektur.md` v1 (`flowchart LR` C4 Konteks kotak gelap tanpa teknologi + sistem luar putus-putus, dan C4 Container dengan `subgraph` **Provider · Region** persis seperti `keputusan.md` + panah berprotokol; cek render gambar di GitHub + **screenshot**) lewat `a3/arsitektur-v1`.
- **Anggota 4:** Tulis 3 ADR awal di `docs/adr/` (`0001`–`0003`: turunkan angka `kebutuhan.md`, skor matriks & uji kepekaan `keputusan.md`, serta beda lingkungan latihan vs produksi di Konsekuensi ADR `0003`) lewat `a4/adr-awal`, lalu susun laporan **`Kelompok10_Praktikum9.pdf`** (+ cetak PDF halaman GitHub & screenshot daftar PR `Closed`).

### Fase 2 · Modul Kasus 10 + Deploy Live Cloud *(Davin Fondasi → Anggota 1–4 Paralel)*
**Target:** Fitur Kasus 10 lengkap di slot `Kasus/`, lulus CI, dan live di internet (Render + Neon + Supabase).
1. **Gelombang A (Davin duluan):**
   - Buat tabel & model (`web/database/migrations/2026_12_01_*.php`, `web/app/Models/Kasus/`).
   - Buat fitur inti ber-login, validasi, transaksi anti-bentrok, upload/unduh file ke `s3`, serta rute dasar di `web/routes/kasus.php`.
   - Setup **Neon** (PostgreSQL 17 pooled `?sslmode=require`), **Supabase Storage** (bucket privat), **Render** (`MIGRASI_SAAT_START=1`, `JALANKAN_WORKER=1`, Health Check `/health`), dan aktifkan auto-deploy (`RENDER_DEPLOY_HOOK` + `RENDER_ENABLED=true`).
2. **Gelombang B (Anggota 1–4 paralel setelah Gelombang A masuk `main`):**
   - **Anggota 1:** Halaman publik baca-saja & JSON API (`PublikKasusController.php`, `views/kasus/daftar.blade.php`, daftar rute `publik`/`api` di `routes/kasus.php`).
   - **Anggota 2:** Menu, dasbor, & uji curl (`views/kasus/menu.blade.php`, `dasbor.blade.php`, `web/tests/kasus.sh`).
   - **Anggota 3:** Pengujian otomatis PHPUnit (`web/tests/Feature/Kasus/KasusTest.php`).
   - **Anggota 4:** Data contoh & dokumentasi (`web/database/seeders/KasusSeeder.php` + catat URL live & info Kasus 10 di `README.md`).

### Fase 3 · CI/CD, Uji Fungsional, Load Test (`k6`), Uptime & Uji Pulih MTTR *(Selaras Modul P10)*
**Target:** Terbukti lewat pipeline CI, deploy live Render+Neon, dan angka uji bahwa aplikasi tahan input salah, trafik ramai, dan pulih saat DB sempat mati; hasil dikompilasi ke `Kelompok10_Praktikum10.pdf`.
- **Davin *(porsi teknis & penulisan utama)*:** Verifikasi ruleset `main` (A.3, screenshot + bukti penolakan push langsung), set GHCR Public (B.5), deploy Neon + Supabase + Render (screenshot env disamarkan + secret `RENDER_DEPLOY_HOOK` + `RENDER_ENABLED=true`, C.1–C.5), buat PR simulasi rusak `uji/health-rusak` (P10 B.6: merah di Test lalu tutup tanpa merge), serta siapkan **draf `docs/pengujian.md`** (Tabel 1 dari `kebutuhan.md`, templat Tabel L & Tabel 2–6, dan draf jawaban diskusi G.2 no. 1–6 setelah data uji terkumpul).
- **Anggota 1:** Merge PR awal `a1/pengujian-awal` (`docs/pengujian.md` berisi **Tabel 1** memakai draf Davin) **sebelum** uji dimulai (P10 D.1), pasang **UptimeRobot** ke `<URL_RENDER>/health` (interval 5 menit, biarkan **24–48 jam lalu Pause** agar kuota hemat), hitung uptime (F.2), lalu masukkan angka hasil tim & draf G.2 ke `docs/pengujian.md` lewat PR `a1/pengujian`.
- **Anggota 2:** Jalankan perintah `curl` ke Render & lokal (D.2, termasuk `F-07` DB dimatikan di lokal) + `bash tests/fungsional.sh` + uji kasus negatif (`nama[]=x`, D.3) + screenshot, buat **1 PR kecil P10** (tambah/catat cek kasus negatif `nama[]=x` di `tests/fungsional.sh` atau `docs/`), lalu kirim hasil ke Davin/Anggota 1.
- **Anggota 3:** Buat **1 PR kecil P10** (`a3/k6-threshold`) bila `tests/k6/uji.js` perlu disesuaikan dengan Tabel 1, jalankan smoke test `1 VU` (30s) dan beban bertahap `25 → 50 → 100 VU` **hanya ke compose lokal (`http://app:8080`, dilarang menembak URL Render)**, buat Tabel 3 + grafik garis `p95 vs VU` di Sheets/Excel (E.1–E.4), lalu kirim angka & screenshot ke Davin/Anggota 1.
- **Anggota 4:** Jalankan uji pulih DB mati 3× (`bash tests/pantau.sh` + `docker compose stop/start db`), hitung MTTR, jalankan `bash tests/pantau.sh` ke Render saat memicu *Manual Deploy* (F.3), buat **1 PR kecil P10** (`a4/update-url-render`) untuk mengisi URL Render live di `README.md` (sekaligus bukti re-deploy C.6 data tetap ada), isi Tabel L & Tabel 4, lalu kompilasi **`Kelompok10_Praktikum10.pdf`** (lengkap dengan Tabel 0 & Tabel Kontribusi 5 anggota + semua screenshot bertanda pemiliknya).

### Fase 4 · Observabilitas Individu (OTel), Alert & Runbook
**Target:** Semua 5 anggota punya bukti lab OTel dengan NIM masing-masing; kelompok punya alert aktif & runbook.
- **Semua 5 anggota (Individu):** Jalankan `export NIM=NIM_KAMU COMPOSE_FILE=docker-compose.yml:deploy/compose/otel.yml && docker compose up -d --build --wait`, jalankan `tests/k6/uji-otel.js`, bandingkan `WORKERS=1` vs `4`, simpan screenshot Grafana untuk `Lembar Individu.docx`.
- **Davin:** Hitung target SLO, error budget & burn rate; perbarui `observability/alert-rules.yaml` & `observability/slo-dashboard.json`; matikan DB saat k6 jalan untuk buktikan alert **Firing**.
- **Anggota 2:** Tulis `docs/postmortem-latihan-1.md`.
- **Anggota 3:** Tulis `docs/runbook.md` (langkah deploy, rollback, tangani alert utama).

### Fase 5 · Keamanan, Hardening, Lab Kubernetes, Optimasi & Biaya
**Target:** Audit keamanan tercatat, eksperimen optimasi terukur (*sebelum vs sesudah*), dan rincian biaya siap.
- **Keamanan (`docs/keamanan.md`):**
  - **Davin:** Analisis `Semgrep`, `Larastan level 5`, `trivy image`, serta aturan `trivy-secret.yaml` & `.trivyignore.yaml`.
  - **Anggota 2:** Cek 20 butir checklist keamanan, hasil `composer audit`, `npm audit`, `trivy config`, `trivy fs`, & rangkum semua temuan + 5 prioritas perbaikan di `docs/keamanan.md`.
- **Kubernetes & 5 Optimasi Terukur:**
  - **Davin:** Lab Kubernetes (`kind` + HPA + Linkerd di `deploy/k8s/*.yaml`) + tambah header `Strict-Transport-Security` & `Content-Security-Policy` di `web/docker/apache.conf` + ukur ulang k6.
  - **Anggota 1:** Uji variasi `WORKERS` Apache (`1, 2, 4, 8`) dengan `uji-maks.js`.
  - **Anggota 2:** Uji Load Balancer Nginx + 2 replika (`lb.yml` + `--scale app=2` + `restart nginx`, matikan 1 replika).
  - **Anggota 3:** Uji Cache Nginx rute `publik` (`X-Cache-Status` MISS→HIT, login `BYPASS`) + rangkum semua hasil ke `docs/optimasi.md`.
  - **Anggota 4:** Rightsizing RAM/CPU container (`docker stats` → `deploy/k8s/*.yaml`) + tulis `docs/biaya.md` (target 10.000 user/bulan & perbandingan serverless).

### Fase 6 · Fitur Event-Driven (`SQS`) & 5 Komponen Terraform (`infra/`) + Ansible
**Target:** Tugas berat berjalan asinkron via antrean SQS/jadwal idempoten, dan semua 5 anggota mengerjakan 1 folder Terraform.
- **Event-Driven & Ansible (Davin):** Buat Job & Jadwal idempoten Kasus 10 (`app/Jobs/Kasus/`, `app/Console/Commands/Kasus/`, `routes/kasus-jadwal.php`), uji `QUEUE_CONNECTION=sqs` ke Floci, tulis ADR antrean `docs/adr/0004-antrean-asinkron.md`, & kerjakan lab Ansible.
- **5 Folder Terraform (1 per orang — alur wajib: `init` → `validate` → `plan` → `apply` → `plan` *No changes* → `trivy config` → `destroy`; jangan commit `*.tfstate` atau `terraform.tfvars`):**
  - **Anggota 1:** `infra/storage-file/` *(sudah ada di starter)*
  - **Anggota 2:** `infra/antrean/` *(sudah ada di starter)* + tulis `docs/jaringan.md`
  - **Anggota 3:** `infra/db-dev/` *(Docker PostgreSQL lokal, provider `kreuzwerker/docker`)* + tambah *sequence diagram* di `docs/arsitektur.md`
  - **Anggota 4:** `infra/storage-backup/` *(bucket arsip/backup di Floci)* + tulis `docs/komponen.md` + tempel contoh hasil `terraform plan` ke `README.md`
  - **Davin:** `infra/db-neon/` *(Neon PostgreSQL, provider `kislerdm/neon`)*

### Fase 7 · Ketahanan Final, Evaluasi Well-Architected & Berkas UAS
**Target:** Backup-restore teruji, gladi gangguan lancar, dan seluruh berkas UAS siap dikumpulkan.
- **Davin:** Praktik `pg_dump` & `pg_restore` ke DB baru, pimpin gladi gangguan (±3 menit), tulis `docs/evaluasi.md` (SPOF, ketersediaan, RPO/RTO, 6 pilar Well-Architected) + ADR strategi DR `docs/adr/0005-strategi-dr.md`.
- **Anggota 1:** Tulis `docs/postmortem.md` (blameless, dari hasil gladi gangguan).
- **Anggota 3:** Tambah diagram deployment final di `docs/arsitektur.md`.
- **Anggota 2 & 4:** Rekap bukti video/screenshot demo cadangan, susun `Kelompok10_UAS.pdf` (maks. 15 hal) & `Kelompok10_UAS_Slide.pdf` (maks. 12 slide).
- **Semua 5 orang:** Isi `Lembar Individu.docx` sendiri tanpa AI, review silang seluruh link/diagram (bebas teks percakapan AI & plagiat < 50%), latihan presentasi 10 menit (±2 menit/orang) + tanya jawab acak.

---

## 5. Matriks Kepemilikan File (Penjaga Anti-Conflict)

| File / Folder | Pemilik Utama | Ketergantungan Sebelum Mulai |
|---|---|---|
| `web/database/migrations/*`, `Models/Kasus/*`, `KasusController.php`, `Jobs/Kasus/*` | **Davin** | Langsung |
| `deploy/k8s/*`, `observability/*`, `web/docker/apache.conf` | **Davin** | Setelah Fase 2 |
| `infra/db-neon/`, `docs/evaluasi.md`, `docs/adr/0004..0005` | **Davin** | Fase 6–7 |
| `docs/kebutuhan.md` (Bag. 1–3 Davin → Bag. 4–5 Anggota 1) | **Davin → Anggota 1** | Anggota 1 tunggu Bag. 1–3 |
| `PublikKasusController.php`, `views/kasus/daftar.blade.php`, rute publik/API | **Anggota 1** | Tunggu fondasi DB Davin |
| `docs/pengujian.md`, `docs/postmortem.md`, `infra/storage-file/` | **Anggota 1** | `infra/` langsung; `pengujian.md` Tabel 1 sebelum tes (P10 D.1), hasil setelah tes |
| `docs/keputusan.md`, `infra/antrean/` | **Anggota 2** | Langsung (ambil ukuran server dari `kebutuhan.md`) |
| `views/kasus/menu.blade.php`, `dasbor.blade.php`, `web/tests/kasus.sh` | **Anggota 2** | Tunggu fondasi DB Davin |
| `docs/postmortem-latihan-1.md`, `docs/keamanan.md`, `docs/jaringan.md` | **Anggota 2** | Setelah OTel / CI / Terraform |
| `docs/arsitektur.md` (v1, sequence, deployment) | **Anggota 3** | Draf v1 langsung (sinkron Provider·Region `keputusan.md`); update Fase 6–7 |
| `web/tests/Feature/Kasus/KasusTest.php` | **Anggota 3** | Tunggu fondasi DB Davin |
| `docs/runbook.md`, `docs/optimasi.md`, `infra/db-dev/` | **Anggota 3** | `infra/` langsung; `docs/` setelah tes |
| `docs/adr/0001..0003`, `infra/storage-backup/` | **Anggota 4** | `infra/` langsung; ADR sinkron angka `kebutuhan.md` & skor `keputusan.md` |
| `web/database/seeders/KasusSeeder.php`, `README.md` | **Anggota 4** | Tunggu fondasi DB Davin |
| `docs/biaya.md`, `docs/komponen.md`, PDF Laporan P9/P10/UAS & Slide | **Anggota 4** | P9/P10 setelah bukti & docs terkumpul; biaya/komponen setelah ukur/Terraform |

---

## 6. Checklist Cepat Sebelum Kumpul Akhir

- [ ] `README.md` lengkap (nama sistem, Kasus 10, 5 anggota, URL demo, cara jalan, output `terraform plan`, link ke `docs/`)
- [ ] `web/` (modul `Kasus/` + test), `Dockerfile`, `docker-compose.yml`, `.github/workflows/ci.yml` (hijau di `main`)
- [ ] `infra/` berisi 5 komponen Terraform (1 per anggota) tanpa `*.tfstate` / secret
- [ ] `observability/` (`alert-rules.yaml`, `slo-dashboard.json`) & `deploy/compose/otel.yml`
- [ ] `docs/` lengkap: `kebutuhan.md`, `keputusan.md`, `arsitektur.md`, `adr/` (3–5+ file), `pengujian.md`, `runbook.md`, `postmortem-latihan-1.md`, `postmortem.md`, `keamanan.md`, `optimasi.md`, `biaya.md`, `komponen.md`, `jaringan.md`, `evaluasi.md`
- [ ] Tidak ada file `.env`, credential produksi, access key, atau kunci privat di seluruh repo
- [ ] Semua 5 anggota sudah mengisi `Lembar Individu.docx` masing-masing tanpa AI
