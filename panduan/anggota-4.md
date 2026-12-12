# Panduan Step-by-Step — Anggota 4 (Jessica Mutiara Indah Sari Kasea · `25161562005`)

> **Peran:** 3 ADR Awal (`docs/adr/`), Uji Pulih MTTR (P10 Bagian F.3), Kompilasi Laporan P9 & P10, `KasusSeeder.php` & Update `README.md`, Rightsizing & `docs/biaya.md`, Terraform `infra/storage-backup/` & `docs/komponen.md`, Kompilasi Laporan & Slide UAS.  
> **Prinsip Anti-Bingung:** Ikuti langkah di bawah satu per satu. Semua file yang kamu edit **tidak bertabrakan** dengan anggota lain.

### Ringkasan Branch & Jumlah Commit Kamu
> **Aturan jumlah commit:** Cukup **minimal 1 commit bermakna per branch** (boleh lebih jika ada revisi/perbaikan error CI). Buat branch **tepat saat kamu mau mengerjakan tugas tersebut** (pakai `git switch -c ...` dari `main` terbaru).

| Urutan | Nama Branch | Tugas | Minimal Commit | Kapan Bisa Mulai? |
|---|---|---|---|---|
| 1 | `a4/adr-awal` | Tulis 3 ADR awal di `docs/adr/0001..0003.md` | 1 commit (1 PR) | Draf sekarang; merge setelah sinkron angka `kebutuhan.md` & skor `keputusan.md` |
| 2 | `a4/update-url-render` | Isi URL Render live di `README.md` (PR kecil P10 sekaligus pemicu bukti C.6) | 1 commit (1 PR) | Setelah Davin selesai deploy Render |
| 3 | `a4/seeder-readme` | Buat `KasusSeeder.php` & lengkapi info Kasus 10 di `README.md` | 1–2 commit (1 PR) | Setelah Davin merge `davin/kasus-inti` |
| 4 | `a4/biaya` | Cek `docker stats` (rightsizing) & tulis `docs/biaya.md` | 1 commit (1 PR) | Setelah Kasus 10 jalan |
| 5 | `a4/tf-backup-komponen` | Buat `infra/storage-backup/`, `docs/komponen.md`, tempel `terraform plan` ke `README.md` | 1–2 commit (1 PR) | Setelah 5 hasil `terraform plan` terkumpul |

*(Ditambah Tugas 0 tes nyala, Tugas P10 uji pulih MTTR 3× + kompilasi `Kelompok10_Praktikum9.pdf` & `Kelompok10_Praktikum10.pdf`, Tugas 3 lab individu OTel, dan Tugas 5 susun berkas UAS — total **5 PR, minimal 5–7 commit + ikut review PR teman**).*

---

## A. Persiapan Sekali Saja (Sebelum Mulai Kerja)

1. **Terima Undangan Repo:** Buka email atau `https://github.com/VinLvy/tb-kel10` → klik **Accept invitation**.
2. **Aktifkan 2FA GitHub:** Buka GitHub → **Settings → Password and authentication** → aktifkan **Two-factor authentication**.
3. **Atur Batas Waktu Codespaces:** Buka `https://github.com/settings/codespaces`, atur:
   - **Default idle timeout:** `15 minutes`
   - **Default retention period:** `7 days`
   - *(Jangan pernah memasukkan kartu kredit; pakai kuota gratis).*

---

## B. Cara Buka Codespaces & Pola Kerja Git (Wajib Dipakai di Setiap Tugas)

1. Buka `https://github.com/VinLvy/tb-kel10` → tombol hijau **`<> Code`** → tab **Codespaces** → klik **Create codespace on main** (mesin **2-core**). Jika sudah pernah membuat codespace, buka yang lama.
2. Jika muncul pop-up *Trust Folder*, klik **Trust Folder & Continue**.
3. Di terminal bawah, jalankan sekali saja saat codespace baru dibuat agar waktu sesuai WIB:
   ```bash
   echo 'export TZ=Asia/Jakarta' >> ~/.bashrc && source ~/.bashrc
   ```
4. **Setiap mau mulai tugas baru**, jalankan pola ini:
   ```bash
   git switch main
   git pull origin main
   git switch -c NAMA_BRANCH_SESUAI_TUGAS
   ```
5. **Setelah selesai edit/buat file**, kirim ke GitHub lewat PR:
   ```bash
   git status
   git add .
   git commit -m "Tulis ringkasan singkat tugasmu"
   git push -u origin NAMA_BRANCH_SESUAI_TUGAS
   ```
6. Buka `https://github.com/VinLvy/tb-kel10` → klik **Compare & pull request** → **Create pull request**.
7. Tunggu check **CI (`build-test-deploy`) berwarna hijau**, kirim link PR ke grup untuk di-Approve 1 teman, lalu **Merge**.
8. **Wajib sebelum tutup laptop:** pastikan sudah `git push`, lalu buka `https://github.com/codespaces` → `...` → **Stop codespace**.

### Cara Me-Review PR Teman (Wajib Dilakukan)
1. Buka tab **Pull requests** → klik PR teman → tab **Files changed**.
2. Klik **Review changes** → pilih **Approve** → tulis komentar singkat → **Submit review**.
3. Jika CI hijau, klik **Merge pull request**.

---

## C. Daftar Tugas & Langkah Detail Anggota 4

### Tugas 0 · Tes Nyala Aplikasi Starter *(Bisa Langsung Sekarang)*
```bash
docker compose up -d --build --wait
bash tests/fungsional.sh
docker compose run --rm --build uji
```
Buka tab **PORTS** → port **8080** → ikon bola dunia (**Open in Browser**). Jika polos tanpa CSS:
```bash
export APP_URL=https://${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN} PAKSA_APP_URL=1
docker compose up -d --wait
```

---

### Tugas 1 · Tulis 3 ADR Awal (`docs/adr/`) & Laporan P9 *(Sinkronkan dengan `kebutuhan.md` & `keputusan.md`)*
1. Buat branch:
   ```bash
   git switch main
   git pull origin main
   git switch -c a4/adr-awal
   ```
2. Buat 3 file di folder `docs/adr/` (mengikuti template P9 hal. 14: judul kalimat keputusan, `Status: Diusulkan | Diterima`, `Tanggal`, **Konteks berangka**, **Keputusan**, **Alternatif yang ditolak + skor matriks**, dan **Konsekuensi +/-**):
   - `docs/adr/0001-pilihan-compute.md`: turunkan langsung dari matriks C.4 & uji kepekaan C.5 di `docs/keputusan.md` (cantumkan seluruh alternatif yang ditolak beserta skornya, serta risiko dari hasil uji kepekaan ±10 poin dan lock-in).
   - `docs/adr/0002-database-terkelola.md`: alasan memakai PostgreSQL 17 terkelola (Neon) memakai angka volume data 1 tahun (+ backup) dari `docs/kebutuhan.md` Bag. 3 dan regulasi C.1.
   - `docs/adr/0003-pilihan-region.md`: alasan pemilihan provider & kode region dikaitkan dengan regulasi C.1 (UU PDP, PP 71/2019), serta **wajib jelaskan di Konsekuensi** perbedaan lingkungan latihan (data contoh, bukan data pribadi sungguhan) vs rancangan produksi organisasi (P9 hal. 12).
3. Commit, push, buat PR ke `main` (setelah angka & skor dipastikan sama dengan `docs/keputusan.md` & `docs/kebutuhan.md`).
4. **Kompilasi `Kelompok10_Praktikum9.pdf`:**
   - Buka halaman GitHub `README.md`, `docs/kebutuhan.md`, `docs/keputusan.md`, `docs/arsitektur.md` (diagram tampil gambar), dan ketiga ADR → cetak ke PDF (`Ctrl/Cmd+P`).
   - Gabungkan bersama halaman awal (identitas, Tabel 0 untuk 5 anggota, Tabel Kontribusi 5 anggota), screenshot Collaborators (Davin), screenshot Spreadsheet matriks (Anggota 2), screenshot diagram GitHub (Anggota 3), dan screenshot daftar `Pull requests > Closed` (terlihat 5 anggota membuat & me-review PR).

---

### Tugas P10 · Uji Pulih MTTR (3×), Pantau Deploy Render & Laporan P10 *(P10 Bagian F.3 & Laporan — Copy-Paste Terminal)*
1. **Uji Pulih 3 Kali di Codespace/Lokal (P10 F.3):**
   - Pastikan compose jalan (`docker compose up -d --wait`).
   - Buka **Terminal 1:** jalankan `bash tests/pantau.sh`.
   - Buka **Terminal 2:** buat gangguan terkendali dengan mematikan DB selama ±20 detik lalu menyalakannya lagi, ulangi **3 kali**, dan catat jam gangguan & jam kode `200` pertama tiap uji:
     ```bash
     docker compose stop db    # catat jam mulai gangguan
     # tunggu ±20 detik
     docker compose start db   # amati jam 200 pertama di Terminal 1
     ```
   - Hitung waktu pulih per uji (`jam 200 pertama − jam gangguan`) dan rata-ratanya (**MTTR dalam detik**). Ambil **screenshot kedua terminal**!
2. **Pantau Rolling Deploy Render:**
   - Saat Davin memicu *Manual Deploy › Deploy latest reference* di Render, jalankan:
     ```bash
     URL=https://<ALAMAT-RENDER-KELOMPOK> bash tests/pantau.sh
     ```
   - Catat apakah ada kode selain `200` selama deploy berlangsung hingga selesai, lalu ambil **screenshot terminal `pantau.sh`**.
3. **PR kecil P10 (`a4/update-url-render`):**
   - Setelah Render live (dan Davin sudah mengisi 3 nama uji untuk C.6), buat branch `a4/update-url-render`, ganti baris `> **URL Demo Live:**` di [README.md](../README.md) dengan URL Render kelompok, commit, push, dan buat PR ke `main`. Merge PR ini otomatis memicu pipeline deploy baru untuk bukti **C.6**!
4. Kirim catatan jam & MTTR 3× + screenshot F.3 ke **Davin / Anggota 1** (draf Tabel L & G.2 disiapkan Davin), lalu **kompilasi `Kelompok10_Praktikum10.pdf`** (halaman awal, Tabel 0 & Tabel Kontribusi 5 anggota, seluruh screenshot bertanda nama pemilik, isi akhir `.github/workflows/ci.yml`, Tabel L & Tabel 1–6 dari `docs/pengujian.md`, grafik `p95 vs VU`, jawaban G.2, serta kesimpulan 3–5 kalimat).

---

### Tugas 2 · `KasusSeeder.php` & Update `README.md` *(Tunggu Davin merge fondasi Kasus 10 & URL Render)*
1. Buat branch:
   ```bash
   git switch main
   git pull origin main
   git switch -c a4/seeder-readme
   ```
2. Buat `web/database/seeders/KasusSeeder.php` (`namespace Database\Seeders;`) untuk mengisi 3–5 baris data contoh Kasus 10 menggunakan `firstOrCreate` (tanpa Faker karena paket Faker hanya ada di image `uji`, lihat contoh di `web/database/seeders/DatabaseSeeder.php`).
3. Uji seeder di Codespace:
   ```bash
   docker compose up -d --build --wait
   docker compose exec app php artisan db:seed --force
   ```
4. Perbarui [README.md](README.md): tambahkan URL demo live Render (minta dari Davin), ringkasan fitur Kasus 10, dan daftar tautan ke folder `docs/`.
5. Commit, push, buat PR ke `main`.

---

### Tugas 3 · Lab Individu OpenTelemetry + Rightsizing & `docs/biaya.md`
1. **Lab Individu OTel (pakai NIM sendiri!):**
   ```bash
   export NIM=25161562005 COMPOSE_FILE=docker-compose.yml:deploy/compose/otel.yml
   docker compose up -d --build --wait
   ```
   Buka port **3000** (Grafana), jalankan `tests/k6/uji-otel.js`, bandingkan `WORKERS=1` vs `4`, simpan screenshot untuk `Lembar Individu.docx`.
2. **Rightsizing & Tulis `docs/biaya.md`:**
   Jalankan aplikasi dan cek pemakaian RAM/CPU container:
   ```bash
   docker stats --no-stream
   ```
   Buat branch `a4/biaya`, tulis `docs/biaya.md` berisi:
   - Tabel pemakaian RAM/CPU hasil `docker stats` dan rekomendasi `requests`/`limits` di `deploy/k8s/*.yaml` (serta potensi penghematan jadwal scaling).
   - Rincian perkiraan biaya bulanan jika aplikasi berjalan untuk target **10.000 pengguna aktif** (compute, database terkelola, object storage, bandwidth, observability).
   - Perbandingan biaya opsi container selalu-nyala vs **serverless**.
   Commit, push, buat PR ke `main`.

---

### Tugas 4 · Terraform `infra/storage-backup/`, `docs/komponen.md` & Output `terraform plan`
1. **Buat folder baru `infra/storage-backup/`** (bucket arsip/backup di Floci — cara termudah: salin isi `infra/storage-file/`, lalu ubah nama resource & bucket menjadi `tb-<nim>-backup` agar tidak bentrok dengan `storage-file`!):
   ```bash
   git switch main
   git pull origin main
   git switch -c a4/tf-backup-komponen
   cp -R infra/storage-file infra/storage-backup
   ```
   Edit `infra/storage-backup/main.tf` dan `outputs.tf` untuk bucket backup, lalu uji ke Floci:
   ```bash
   docker compose up -d --wait
   cd infra/storage-backup
   printf 'nim = "25161562005"\n' > terraform.tfvars
   export AWS_ACCESS_KEY_ID=test AWS_SECRET_ACCESS_KEY=test
   terraform init
   terraform validate
   terraform plan
   terraform apply -auto-approve
   terraform plan                  # wajib: No changes
   docker run --rm -v "${PWD}:/src" aquasec/trivy:0.76.0 config /src
   terraform destroy -auto-approve
   cd ../..
   ```
   Simpan screenshot bukti lab untuk `Lembar Individu.docx`.
2. **Tulis `docs/komponen.md`:** jelaskan daftar lengkap 5 komponen Terraform di `infra/` (`storage-file`, `antrean`, `db-dev`, `storage-backup`, `db-neon`), input/output masing-masing, serta cara menyambungkannya ke aplikasi lewat environment variable.
3. **Tempel contoh output `terraform plan`** (kumpulkan dari Davin & Anggota 1–3) ke bagian bawah `README.md`.
4. Pastikan `git status` tidak membawa `.terraform/`, `*.tfstate`, atau `terraform.tfvars`, lalu commit, push, buat PR ke `main`.

---

### Tugas 5 · Susun Berkas Akhir UAS (`Kelompok10_UAS.pdf` & `Kelompok10_UAS_Slide.pdf`)
1. Setelah semua `docs/` dan screenshot/video cadangan demo terkumpul:
   - Gabungkan ringkasan kebutuhan, arsitektur & ADR, hasil uji, observabilitas & SLO, optimasi, IaC, biaya, trade-off & Well-Architected, postmortem, pelajaran, serta tabel kontribusi yang disetujui semua anggota menjadi **`Kelompok10_UAS.pdf`** (maks. **15 halaman** + lampiran `Lembar Individu` tiap anggota).
   - Susun materi presentasi menjadi **`Kelompok10_UAS_Slide.pdf`** (maks. **12 slide** untuk 10 menit presentasi, ±2 menit/orang).
2. Cek ulang bersama: semua link valid, gambar diagram sesuai isi kode, tidak ada sisa teks AI.

---

## D. Aturan Keras (Jangan Pernah Dilakukan!)
- **Jangan** commit/push file `.env`, password pribadi, access key, `*.tfstate`, `terraform.tfvars`, atau `*.dump`.
- **Jangan** edit file starter inti Laravel di luar slot `Kasus/` / `kasus/`.
- **Jangan** lupa klik **Stop codespace** di `github.com/codespaces` setelah selesai bekerja.
