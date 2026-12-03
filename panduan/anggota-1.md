# Panduan Step-by-Step — Anggota 1 (Ahmad Elifia Ashari · `25161562070`)

> **Peran:** Kebutuhan Layanan, Halaman/API Publik Kasus 10, Uptime & Pengujian, Uji Workers, Terraform `storage-file`, Postmortem Akhir.  
> **Prinsip Anti-Bingung:** Ikuti langkah di bawah satu per satu. Semua file yang kamu edit **tidak bertabrakan** dengan anggota lain.

### Ringkasan Branch & Jumlah Commit Kamu
> **Aturan jumlah commit:** Cukup **minimal 1 commit bermakna per branch** (boleh lebih jika ada revisi/perbaikan error CI). Buat branch **tepat saat kamu mau mengerjakan tugas tersebut** (pakai `git switch -c ...` dari `main` terbaru), bukan dibuat kosong sekaligus di awal.

| Urutan | Nama Branch | Tugas | Minimal Commit | Kapan Bisa Mulai? |
|---|---|---|---|---|
| 1 | `a1/kebutuhan` | Lengkapi `docs/kebutuhan.md` Bag. 4–5 | 1 commit (1 PR) | Setelah Davin merge `davin/kebutuhan-awal` |
| 2 | `a1/kasus-publik` | Halaman publik & JSON API baca-saja Kasus 10 | 1–2 commit (1 PR) | Setelah Davin merge `davin/kasus-inti` |
| 3 | `a1/pengujian` | Pasang UptimeRobot & tulis `docs/pengujian.md` | 1 commit (1 PR) | Setelah deploy Render live & tes jalan |
| 4 | `a1/postmortem` | Tulis `docs/postmortem.md` | 1 commit (1 PR) | Setelah gladi gangguan bersama tim |

*(Ditambah tugas praktik tanpa branch: Tugas 0 tes nyala, Tugas 4 lab individu OTel, Tugas 5 uji `WORKERS`, Tugas 6 Terraform `infra/storage-file/` — total **4 PR, minimal 4–5 commit + ikut review PR teman**).*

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

1. Buka `https://github.com/VinLvy/tb-kel10` → tombol hijau **`<> Code`** → tab **Codespaces** → klik **Create codespace on main** (pilih mesin **2-core**). Jika sudah pernah membuat codespace, buka yang lama (jangan membuat baru terus).
2. Jika muncul pop-up *Trust Folder*, klik **Trust Folder & Continue**.
3. Di terminal bawah, jalankan sekali saja saat codespace baru dibuat agar waktu sesuai WIB:
   ```bash
   echo 'export TZ=Asia/Jakarta' >> ~/.bashrc && source ~/.bashrc
   ```
4. **Setiap mau mulai tugas baru**, jalankan pola ini di terminal:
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
6. Buka `https://github.com/VinLvy/tb-kel10` → klik tombol hijau **Compare & pull request** → klik **Create pull request**.
7. Tunggu tanda centang **CI (`build-test-deploy`) berwarna hijau**, lalu kirim link PR ke grup agar direview 1 teman sebelum di-**Merge**.
8. **Wajib sebelum tutup laptop:** pastikan sudah `git push`, lalu buka `https://github.com/codespaces` → klik `...` → **Stop codespace**.

### Cara Me-Review PR Teman (Wajib Dilakukan)
1. Buka tab **Pull requests** di GitHub → klik PR temanmu → klik tab **Files changed**.
2. Klik **Review changes** (kanan atas) → pilih **Approve** → tulis komentar singkat → klik **Submit review**.
3. Jika CI hijau, klik **Merge pull request**.

---

## C. Daftar Tugas & Langkah Detail Anggota 1

### Tugas 0 · Tes Nyala Aplikasi Starter *(Bisa Langsung Sekarang)*
Pastikan aplikasi jalan di Codespace akunmu sendiri:
```bash
docker compose up -d --build --wait
bash tests/fungsional.sh
docker compose run --rm --build uji
```
- Buka tab **PORTS** di panel bawah → baris port **8080** → klik ikon bola dunia (**Open in Browser**).
- Jika halaman tampil polos tanpa CSS, jalankan:
  ```bash
  export APP_URL=https://${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN} PAKSA_APP_URL=1
  docker compose up -d --wait
  ```
- Ambil screenshot halaman utama yang tampil `Kelompok 10 - Portal Berita Kampus` sebagai arsip bukti.

---

### Tugas 1 · Lengkapi `docs/kebutuhan.md` (Bagian 4 & 5) *(Tunggu Davin merge kerangka `docs/kebutuhan.md`)*
1. Ambil update terbaru dan buat branch:
   ```bash
   git switch main
   git pull origin main
   git switch -c a1/kebutuhan
   ```
2. Buka `docs/kebutuhan.md` (Bagian 1–3 sudah diisi Davin), lalu tambahkan di bagian bawah:
   - **Bagian 4 — Target Layanan (Non-Fungsional):** target uptime (mis. 99%), target waktu respon (`p95`), RPO (seberapa lama data boleh hilang bila gangguan), dan RTO (target waktu pulih).
   - **Bagian 5 — Daftar Kebutuhan Fungsional Kasus 10:** daftar fitur utama aplikasi dalam bentuk tabel (ID, Aktor, Fitur, Prioritas).
3. Commit, push, dan buat PR:
   ```bash
   git add docs/kebutuhan.md
   git commit -m "Lengkapi target layanan dan kebutuhan fungsional Kasus 10"
   git push -u origin a1/kebutuhan
   ```
4. Buat PR ke `main`, tunggu CI hijau, minta teman Approve & Merge.

---

### Tugas 2 · Halaman Publik & API JSON Baca-Saja Kasus 10 *(Tunggu Davin merge fondasi DB Kasus 10)*
1. Ambil update terbaru dari `main` dan buat branch:
   ```bash
   git switch main
   git pull origin main
   git switch -c a1/kasus-publik
   ```
2. Buka [web/KASUS.md](web/KASUS.md) bagian 2 & 3 sebagai contoh, serta lihat Model Kasus yang sudah dibuat Davin di `web/app/Models/Kasus/`.
3. Buat 2 file baru dan daftarkan rutenya:
   - **Controller:** `web/app/Http/Controllers/Kasus/PublikKasusController.php` dengan 2 method baca-saja:
     - `daftar()`: mengambil maks. 20 data terbaru dan mengembalikan `view('kasus.daftar', ...)`.
     - `json()`: mengembalikan `response()->json(['data' => ...])`.
   - **View publik:** `web/resources/views/kasus/daftar.blade.php` memakai tata letak `<x-publik-layout judul="..." :statis="true">`. **Penting:** halaman grup `publik` **dilarang** memakai `@csrf`, `auth()`, `session()`, atau `old()`.
   - **Rute di `web/routes/kasus.php`:** tambahkan grup `Route::middleware('publik')` dan `Route::middleware('api')->prefix('api')` yang memanggil `PublikKasusController` (jangan gunakan closure).
4. Uji di Codespace:
   ```bash
   docker compose up -d --build --wait
   bash tests/fungsional.sh
   docker compose run --rm --build uji
   docker compose run --rm uji vendor/bin/phpstan analyse --memory-limit=1G
   ```
5. Pastikan semua lulus tanpa error, lalu commit, push, dan buat PR ke `main`.

---

### Tugas 3 · Pasang Uptime Monitor & Susun `docs/pengujian.md` *(Setelah Deploy Render Live)*
1. Daftar akun gratis di layanan monitor seperti **UptimeRobot** → buat monitor HTTP(S) ke `<URL_RENDER>/health` dengan interval **5 menit**. Biarkan berjalan ≥ 24 jam dan ambil screenshot-nya.
2. Buat branch:
   ```bash
   git switch main
   git pull origin main
   git switch -c a1/pengujian
   ```
3. Kumpulkan angka uji dari **Davin** (k6 50/100 VU & MTTR DB mati 3x) dan **Anggota 2** (`tests/fungsional.sh` & k6 25 VU), lalu buat file `docs/pengujian.md` berisi:
   - Kriteria lulus uji fungsional, load test, dan pemulihan.
   - Tabel hasil `tests/fungsional.sh`.
   - Tabel hasil k6 (`25`, `50`, `100` VU: rata-rata, `p95`, throughput, error rate).
   - Hasil uji pemulihan DB mati 3x (MTTR) & screenshot Uptime Monitor.
4. Commit, push, buat PR ke `main`.

---

### Tugas 4 · Lab Individu OpenTelemetry + Grafana *(Bisa Dikerjakan Kapan Saja Setelah Aplikasi Jalan)*
> **Catatan:** Ini tugas individu wajib — pakai **NIM milikmu sendiri** dan simpan screenshot Grafana ke `Lembar Individu.docx`.
1. Jalankan stack OTel di terminal Codespace (NIM sudah diisi dengan NIM milikmu):
   ```bash
   export NIM=25161562070 COMPOSE_FILE=docker-compose.yml:deploy/compose/otel.yml
   docker compose up -d --build --wait
   ```
2. Buka tab **PORTS** → port **3000** (Grafana).
3. Jalankan skrip beban campuran:
   ```bash
   docker run --rm -i --network tb-kel10_default -e URL=http://app:8080 \
     grafana/k6:1.8.2 run - < tests/k6/uji-otel.js
   ```
4. Bandingkan `WORKERS=1` vs `WORKERS=4`:
   ```bash
   COMPOSE_FILE=$COMPOSE_FILE:deploy/compose/workers.yml WORKERS=1 docker compose up -d --wait
   ```
   Ulangi `uji-otel.js`, catat `p95`, req/s, dan lihat trace lambat di Tempo/Grafana. Screenshot hasilnya!
5. Setelah selesai, matikan agar hemat RAM: `docker compose down` lalu `unset COMPOSE_FILE`.

---

### Tugas 5 · Eksperimen Optimasi `WORKERS` Apache *(Setelah Aplikasi Kasus 10 Selesai)*
1. Jalankan aplikasi normal, lalu uji variasi `WORKERS=1`, `2`, `4`, `8` satu per satu:
   ```bash
   WORKERS=1 docker compose up -d --wait
   docker run --rm -i --network tb-kel10_default -e URL=http://app:8080 \
     grafana/k6:1.8.2 run - < tests/k6/uji-maks.js
   ```
   *(Ulangi untuk `WORKERS=2`, `WORKERS=4`, `WORKERS=8` dengan skenario sama).*
2. Kirim angka rata-rata, `p95`, req/s, dan error rate ke **Anggota 3** (yang merangkum `docs/optimasi.md`).

---

### Tugas 6 · Terraform `infra/storage-file/` *(Bisa Dikerjakan Kapan Saja)*
Folder `infra/storage-file/` sudah tersedia dari starter. Langkah menjalankannya:
1. Nyalakan Floci dari akar repo:
   ```bash
   docker compose up -d --wait
   ```
2. Masuk ke folder Terraform-mu dan buat `terraform.tfvars` lokal (**jangan pernah di-commit**; sudah diabaikan oleh `infra/.gitignore`):
   ```bash
   cd infra/storage-file
   printf 'nim = "25161562070"\n' > terraform.tfvars
   export AWS_ACCESS_KEY_ID=test AWS_SECRET_ACCESS_KEY=test
   ```
3. Jalankan alur lengkap Terraform dan scan Trivy:
   ```bash
   terraform init
   terraform validate
   terraform plan
   terraform apply -auto-approve
   terraform plan                  # wajib tampil: No changes
   docker run --rm -v "${PWD}:/src" aquasec/trivy:0.76.0 config /src
   terraform destroy -auto-approve
   ```
4. Simpan hasil `terraform plan` (kirim ke **Anggota 4** untuk ditempel ke `README.md`) dan simpan screenshot sebagai bukti lab individu (`Lembar Individu.docx`).
5. Kembali ke akar repo (`cd ../..`). Pastikan `git status` tidak memunculkan `*.tfstate` atau `terraform.tfvars` sebelum menutup Codespace.

---

### Tugas 7 · Tulis `docs/postmortem.md` *(Setelah Gladi Gangguan Bersama Tim)*
1. Buat branch:
   ```bash
   git switch main
   git pull origin main
   git switch -c a1/postmortem
   ```
2. Tulis `docs/postmortem.md` dengan gaya **blameless (tanpa menyalahkan individu)** berisi:
   - Ringkasan insiden simulasi & dampaknya.
   - Kronologi berjam WIB (waktu gangguan dimulai → waktu alert/uptime mendeteksi → waktu langkah runbook dijalankan → waktu pulih).
   - Akar masalah, apa yang berjalan baik, apa yang kurang, dan daftar rencana perbaikan.
3. Commit, push, buat PR ke `main`.

---

## D. Aturan Keras (Jangan Pernah Dilakukan!)
- **Jangan** commit/push file `.env`, password pribadi, access key, `*.tfstate`, `terraform.tfvars`, atau `*.dump`.
- **Jangan** edit file starter inti Laravel di luar slot `Kasus/` / `kasus/`.
- **Jangan** tempel sisa teks percakapan AI ke dalam dokumen atau kode.
- **Jangan** lupa klik **Stop codespace** di `github.com/codespaces` setelah selesai bekerja.
