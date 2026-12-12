# Panduan Step-by-Step — Anggota 2 (Irene Patrisia Putri A.P · `25161562040`)

> **Peran:** Keputusan Cloud (`docs/keputusan.md`), Navigasi Menu/Dasbor & `kasus.sh`, Uji Fungsional `curl` & Kasus Negatif (P10 D.2–D.3), Postmortem Latihan, Rangkuman Keamanan (`docs/keamanan.md`), Uji Load Balancer Nginx, Terraform `antrean`, `docs/jaringan.md`.  
> **Prinsip Anti-Bingung:** Ikuti langkah di bawah satu per satu. Semua file yang kamu edit **tidak bertabrakan** dengan anggota lain.

### Ringkasan Branch & Jumlah Commit Kamu
> **Aturan jumlah commit:** Cukup **minimal 1 commit bermakna per branch** (boleh lebih jika ada revisi/perbaikan error CI). Buat branch **tepat saat kamu mau mengerjakan tugas tersebut** (pakai `git switch -c ...` dari `main` terbaru).

| Urutan | Nama Branch | Tugas | Minimal Commit | Kapan Bisa Mulai? |
|---|---|---|---|---|
| 1 | `a2/keputusan` | Tulis `docs/keputusan.md` | 1 commit (1 PR) | **Langsung sekarang (0 tunggu!)** |
| 2 | `a2/uji-f04` | Tambah cek eksplisit kasus negatif `nama[]=x` (`F-04`) di `tests/fungsional.sh` (PR kecil P10) | 1 commit (1 PR) | Setelah Render live & Tabel 1 `docs/pengujian.md` di-merge |
| 3 | `a2/kasus-menu-uji` | `menu.blade.php`, `dasbor.blade.php`, `web/tests/kasus.sh` | 1–2 commit (1 PR) | Setelah Davin merge `davin/kasus-inti` |
| 4 | `a2/postmortem-latihan` | Tulis `docs/postmortem-latihan-1.md` | 1 commit (1 PR) | Setelah lab OTel & latihan matikan DB |
| 5 | `a2/keamanan` | Rangkum `docs/keamanan.md` | 1 commit (1 PR) | Setelah Kasus 10 & log scan CI tersedia |
| 6 | `a2/jaringan` | Tulis `docs/jaringan.md` | 1 commit (1 PR) | Setelah praktik Terraform `infra/antrean/` |

*(Ditambah tugas praktik tanpa branch: Tugas 0 tes nyala, Tugas 3 uji fungsional P10 D.2–D.3, Tugas 4 lab individu OTel, Tugas 6 uji LB Nginx, Tugas 7 Terraform `infra/antrean/` — total **6 PR, minimal 6–7 commit + ikut review PR teman**).*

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

## C. Daftar Tugas & Langkah Detail Anggota 2

### Tugas 0 · Tes Nyala Aplikasi Starter *(Bisa Langsung Sekarang)*
```bash
docker compose up -d --build --wait
bash tests/fungsional.sh
docker compose run --rm --build uji
```
Buka tab **PORTS** → port **8080** → ikon bola dunia (**Open in Browser**). Jika halaman polos tanpa CSS, jalankan:
```bash
export APP_URL=https://${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN} PAKSA_APP_URL=1
docker compose up -d --wait
```

---

### Tugas 1 · Tulis `docs/keputusan.md` + Spreadsheet Matriks *(P9 Bagian C — Ambil Ukuran Server dari `docs/kebutuhan.md`)*
1. Buat branch:
   ```bash
   git switch main
   git pull origin main
   git switch -c a2/keputusan
   ```
2. **Kerjakan matriks di Google Sheets / Excel Online lebih dulu (Wajib P9 C.4):**
   - Susun kolom: `A` Kriteria, `B` Bobot (total `=SUM(B2:B7)` harus `100`), `C–F` Skor `1–5` untuk 4 alternatif, dan baris total memakai `=SUMPRODUCT($B$2:$B$7;C2:C7)/100` (lokal Indonesia pakai `;`, lokal Inggris pakai `,`).
   - Uji rumus memakai angka contoh slide 17 modul dulu untuk memastikan tidak salah pembagi 100.
   - Ambil **screenshot spreadsheet matriks** (wajib masuk laporan P9).
3. Buat file `docs/keputusan.md` yang berisi seluruh komponen P9 C.1–C.6:
   - **C.1 Cek Regulasi (syarat wajib dulu):** UU PDP 27/2022 + PP 33/2026, PP 71/2019 (lingkup privat vs publik untuk Portal Berita Kampus), dan pendaftaran PSE. Alternatif yang melanggar aturan mutlak ditandai **`GUGUR`** dan tidak dihitung.
   - **C.2 3–4 Alternatif Realistis:** Tulis jenis layanan + **padanan di 2 provider** + **perkiraan biaya total/bulan** dari kalkulator harga resmi provider (tanpa login) memakai ukuran server (`vCPU`, `RAM`, `Disk`) dari [docs/kebutuhan.md](../docs/kebutuhan.md) Bag. 3.
   - **C.3 Kriteria & Bobot (5–7 kriteria, total 100):** Jelaskan dalam 1 kalimat mengapa kriteria berbobot tertinggi paling menentukan.
   - **C.4 Matriks Keputusan:** Salin tabel dari spreadsheet beserta alasan skor 1 kalimat per sel.
   - **C.5 Uji Kepekaan:** Geser bobot kriteria tertinggi `±10 poin` (sesuaikan kriteria lain agar tetap 100) dan catat apakah pemenang berubah (hasilnya dipakai Anggota 4 untuk risiko ADR `0001`).
   - **C.6 Keputusan Akhir:** Tulis alternatif terpilih + 3 alasan utama, **model deployment** (`public`/`private`/`hybrid`/`community`/`sovereign`), **provider & kode region** (mis. Render & Neon Singapore), **1 risiko vendor lock-in + exit plan**, dan **kapan keputusan ditinjau ulang**.
   - *(Segera kabari Anggota 3 & Anggota 4 angka skor matriks, pemenang, uji kepekaan, serta Provider + Region yang kamu pilih agar diagram C4 & ADR 0001–0003 sinkron).*
4. Commit, push, buat PR ke `main`:
   ```bash
   git add docs/keputusan.md
   git commit -m "Tambah analisis regulasi dan matriks keputusan cloud"
   git push -u origin a2/keputusan
   ```

---

### Tugas 2 · Menu, Dasbor & Skrip Uji `web/tests/kasus.sh` *(Tunggu Davin merge fondasi DB Kasus 10)*
1. Ambil update terbaru dan buat branch:
   ```bash
   git switch main
   git pull origin main
   git switch -c a2/kasus-menu-uji
   ```
2. Buka [web/KASUS.md](web/KASUS.md) bagian 3 & 4 untuk melihat contoh lengkapnya, lalu buat 3 file berikut:
   - `web/resources/views/kasus/menu.blade.php` — tautan navigasi desktop & ponsel menuju halaman utama Kasus 10 (cek nama rute di `web/routes/kasus.php`).
   - `web/resources/views/kasus/dasbor.blade.php` — kartu ringkas di halaman Dashboard yang mengarah ke modul Kasus 10.
   - `web/tests/kasus.sh` — uji fungsional curl (`K-01`, `K-02`, dst.) memakai fungsi `token`, `kirim`, `kode`, dan `cek` yang sudah disediakan oleh `tests/fungsional.sh`.
3. Uji di Codespace:
   ```bash
   docker compose up -d --build --wait
   bash tests/fungsional.sh
   ```
   Pastikan seluruh `F-01..F-20` dan `K-xx` bertuliskan **Lulus**.
4. Commit, push, buat PR ke `main`.

---

### Tugas 3 · Uji Fungsional `curl` & Kasus Negatif P10 *(Setelah Render Live & Tabel 1 `docs/pengujian.md` di-Merge — Copy-Paste Terminal)*
*(Pastikan PR `a1/pengujian-awal` milik Anggota 1 sudah di-merge ke `main` sebelum memulai pengujian ini. Semua perintah tinggal copy-paste tanpa perlu prompt AI).*
1. **Uji Fungsional ke URL Render (`P10 D.2`):**
   ```bash
   URL=https://<ALAMAT-RENDER-KELOMPOK>
   curl -i $URL/health
   curl -s -o /dev/null -w "%{http_code}\n" $URL/
   curl -s -o /dev/null -w "%{http_code}\n" $URL/tamu
   curl -s -o /dev/null -w "%{http_code}\n" $URL/tidak-ada
   ```
   Jalankan juga `bash tests/fungsional.sh` di Codespace (termasuk `F-07` / skenario DB dimatikan sementara di compose lokal: `docker compose stop db`, cek `curl -i localhost:8080/health` → `503`, lalu `docker compose start db`). Ambil **screenshot terminal** (P10 D.2).
2. **Uji Kasus Negatif `nama[]=x` (`P10 D.3`):**
   - Jalankan perintah berikut di terminal (ke compose lokal atau Render):
     ```bash
     curl -s -o /dev/null -w "%{http_code}\n" -H "Accept: application/json" -d "nama[]=x" $URL/api/tamu
     curl -s -o /dev/null -w "%{http_code}\n" -d "nama[]=x" $URL/tamu
     ```
   - Di starter Laravel, validasi `'string'` + CSRF otomatis menolak (`422` pada `/api/tamu`, `419` pada `/tamu` tanpa token — bukan error `500 TypeError` seperti `index.php` polos).
   - **PR kecil P10 (`a2/uji-f04`):** Supaya punya 1 PR ter-merge di P10, buat branch `a2/uji-f04`, tambahkan 1 baris `cek` eksplisit untuk `nama[]=x` di `tests/fungsional.sh` (setelah `F-17`), pastikan `bash tests/fungsional.sh` tetap lulus, lalu commit, push, dan buat PR ke `main`.
   - Ambil **screenshot terminal**, lalu kirim angka kode status & screenshot ke **Davin / Anggota 1** untuk Tabel 2 `docs/pengujian.md` (tidak perlu menyusun esai G.2; cukup kirim output terminalnya saja).

---

### Tugas 4 · Lab Individu OpenTelemetry + `docs/postmortem-latihan-1.md`
1. **Lab Individu OTel (pakai NIM sendiri!):**
   ```bash
   export NIM=25161562040 COMPOSE_FILE=docker-compose.yml:deploy/compose/otel.yml
   docker compose up -d --build --wait
   ```
   Buka port **3000** (Grafana), jalankan `tests/k6/uji-otel.js`, bandingkan `WORKERS=1` vs `4`, simpan screenshot untuk `Lembar Individu.docx`.
2. **Tulis `docs/postmortem-latihan-1.md`:**
   ```bash
   git switch main
   git pull origin main
   git switch -c a2/postmortem-latihan
   ```
   Catat hasil latihan mematikan DB saat stack OTel/beban jalan (kapan terdeteksi alert, apa yang terlihat di log/trace Grafana, dan bagaimana pemulihan sesuai runbook). Commit, push, buat PR ke `main`.

---

### Tugas 5 · Rangkum Audit Keamanan (`docs/keamanan.md`) *(Setelah Kasus 10 & CI Jalan)*
1. Cek 20 butir checklist keamanan (2FA 5 anggota, ruleset `main`, `web/public/` sebagai docroot, user `www-data`, koneksi TLS DB, bucket privat, secret aman).
2. Minta hasil scan berat dari **Davin** (`Semgrep`, `Larastan level 5`, `trivy image`) atau salin hasil `composer audit`, `npm audit`, `trivy config`, dan `trivy fs --scanners secret` langsung dari log GitHub Actions (tab **Actions → `build-test-deploy`**).
3. Buat branch `a2/keamanan`, tulis `docs/keamanan.md` berisi:
   - Status 20 butir checklist keamanan.
   - Ringkasan hasil seluruh alat scan.
   - Alasan risiko yang diterima di `.trivyignore.yaml` dan `trivy-secret.yaml`.
   - Tabel 5 prioritas perbaikan (termasuk memasang header `Strict-Transport-Security` dan `Content-Security-Policy` di `web/docker/apache.conf`).
4. Commit, push, buat PR ke `main`.

---

### Tugas 6 · Eksperimen Optimasi Load Balancer Nginx (2 Replika)
1. Pastikan compose lama berhenti dulu:
   ```bash
   docker compose down
   COMPOSE_FILE=docker-compose.yml:deploy/compose/lb.yml \
     docker compose up -d --build --wait --scale app=2
   docker compose restart nginx
   ```
   *(Penting: selalu jalankan `docker compose restart nginx` setelah `--scale app=2` agar Nginx mengenali kedua IP replika).*
2. Jalankan beban k6 (`tests/k6/uji.js`) ke port 8080 (`nginx`), lalu uji matikan 1 replika (`docker compose stop` satu container app atau scale down) untuk membuktikan layanan tetap menjawab.
3. Kirim angka sebelum vs sesudah + bukti failover ke **Anggota 3** untuk dirangkum di `docs/optimasi.md`. Setelah selesai: `docker compose down && unset COMPOSE_FILE`.

---

### Tugas 7 · Terraform `infra/antrean/` & `docs/jaringan.md` *(Bisa Dikerjakan Kapan Saja)*
Folder `infra/antrean/` sudah tersedia di starter!
1. Nyalakan Floci:
   ```bash
   docker compose up -d --wait
   cd infra/antrean
   printf 'nim = "25161562040"\n' > terraform.tfvars
   export AWS_ACCESS_KEY_ID=test AWS_SECRET_ACCESS_KEY=test
   ```
2. Jalankan alur wajib:
   ```bash
   terraform init
   terraform validate
   terraform plan
   terraform apply -auto-approve
   terraform plan                  # wajib: No changes
   docker run --rm -v "${PWD}:/src" aquasec/trivy:0.76.0 config /src
   terraform destroy -auto-approve
   ```
   Simpan output `terraform plan` (kirim ke **Anggota 4** untuk `README.md`) & screenshot untuk `Lembar Individu.docx`. Kembali ke akar repo (`cd ../..`).
3. Buat branch `a2/jaringan`, tulis `docs/jaringan.md` (menjelaskan alur jaringan antar komponen: Browser → HTTPS Render / Nginx → App → Neon PostgreSQL TLS, Supabase Storage S3 HTTPS, dan Floci/SQS di jaringan Docker compose, beserta port & firewall/TLS). Commit, push, buat PR ke `main`.

---

## D. Aturan Keras (Jangan Pernah Dilakukan!)
- **Jangan** commit/push file `.env`, password pribadi, access key, `*.tfstate`, `terraform.tfvars`, atau `*.dump`.
- **Jangan** edit file starter inti Laravel di luar slot `Kasus/` / `kasus/`.
- **Jangan** lupa klik **Stop codespace** di `github.com/codespaces` setelah selesai bekerja.
