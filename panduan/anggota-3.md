# Panduan Step-by-Step — Anggota 3 (Zulfa Ulin Nuha · `25161562015`)

> **Peran:** Diagram Arsitektur (`docs/arsitektur.md`), Uji Kinerja `k6` (P10 Bagian E), Pengujian PHPUnit Kasus (`KasusTest.php`), `docs/runbook.md`, Uji Cache Nginx & Rangkuman `docs/optimasi.md`, Terraform `infra/db-dev/`.  
> **Prinsip Anti-Bingung:** Ikuti langkah di bawah satu per satu. Semua file yang kamu edit **tidak bertabrakan** dengan anggota lain.

### Ringkasan Branch & Jumlah Commit Kamu
> **Aturan jumlah commit:** Cukup **minimal 1 commit bermakna per branch** (boleh lebih jika ada revisi/perbaikan error CI). Buat branch **tepat saat kamu mau mengerjakan tugas tersebut** (pakai `git switch -c ...` dari `main` terbaru).

| Urutan | Nama Branch | Tugas | Minimal Commit | Kapan Bisa Mulai? |
|---|---|---|---|---|
| 1 | `a3/arsitektur-v1` | Tulis `docs/arsitektur.md` v1 (C4 Konteks & Container) | 1 commit (1 PR) | Draf sekarang; merge setelah Provider·Region sama dg `keputusan.md` |
| 2 | `a3/k6-threshold` | Selaraskan `tests/k6/uji.js` dengan Tabel 1 `docs/pengujian.md` (PR kecil P10) | 1 commit (1 PR) | Setelah Tabel 1 `docs/pengujian.md` di-merge |
| 3 | `a3/tf-db-dev` | Buat & uji folder `infra/db-dev/` | 1 commit (1 PR) | **Langsung sekarang (0 tunggu!)** |
| 4 | `a3/kasus-phpunit` | Tulis `web/tests/Feature/Kasus/KasusTest.php` | 1–2 commit (1 PR) | Setelah Davin merge `davin/kasus-inti` |
| 5 | `a3/runbook` | Tulis `docs/runbook.md` | 1 commit (1 PR) | Setelah deploy Render & alert ada |
| 6 | `a3/optimasi` | Uji Cache Nginx & rangkum `docs/optimasi.md` | 1 commit (1 PR) | Setelah 5 eksperimen optimasi selesai |
| 7 | `a3/arsitektur-final` | Tambah Sequence & Deployment diagram di `docs/arsitektur.md` | 1 commit (1 PR) | Setelah SQS & 5 folder `infra/` selesai |

*(Ditambah Tugas 0 tes nyala, Tugas P10 load test `k6`, dan Tugas 3 lab individu OTel — total **7 PR, minimal 7–8 commit + ikut review PR teman**).*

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

## C. Daftar Tugas & Langkah Detail Anggota 3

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

### Tugas 1 · Tulis `docs/arsitektur.md` v1 (Diagram C4) *(P9 Bagian D — Sinkronkan Provider & Region dengan `keputusan.md`)*
1. Buat branch:
   ```bash
   git switch main
   git pull origin main
   git switch -c a3/arsitektur-v1
   ```
2. Buat file `docs/arsitektur.md` mengikuti aturan ketat **Modul P9 Bagian D.1–D.2**:
   - Awali dengan konteks singkat (3–5 kalimat: organisasi, pengguna, masalah) serta tautan ke `kebutuhan.md`, `keputusan.md`, dan `adr/`.
   - **Diagram C4 Konteks (`flowchart LR`):**
     - Sistem kita (`Portal Berita Kampus`) berupa **satu kotak gelap tanpa teknologi** (`classDef kita fill:#0B1250,stroke:#0B1250,color:#fff`).
     - Sistem luar pihak lain bergaris **putus-putus** (`stroke-dasharray: 5 5`); aksi tidak langsung memakai panah titik-titik (`-. "..." .->`).
     - Semua label dalam `"tanda kutip"` dan id tanpa spasi.
   - **Diagram C4 Container (`flowchart LR`):**
     - Kotak besar (`subgraph`) bertuliskan **PROVIDER · REGION** yang **sama persis dengan `docs/keputusan.md`** (Anggota 2).
     - Setiap kotak container C4 mencantumkan **nama + teknologi** (mis. Web App `Laravel + Apache container`, Queue Worker, Scheduler, Database `PostgreSQL terkelola`, Object Storage `S3-compatible`).
     - Setiap panah wajib berlabel **protokol** (`HTTPS`, `SQL, TLS`, `API, HTTPS`), bukan kata *"terhubung"*.
   - Cek di tab **Preview** GitHub (atau `mermaid.live`) untuk memastikan tidak ada syntax error.
3. Commit, push, buat PR ke `main`. Setelah di-merge, buka `docs/arsitektur.md` di GitHub dan ambil **screenshot kedua diagram yang sudah tampil sebagai gambar** (untuk laporan P9!).

---

### Tugas P10 · Load Test `k6` & Grafik `p95 vs VU` *(P10 Bagian E — Copy-Paste Terminal)*
*(Aturan wajib P10: **HANYA tembak compose di Codespaces/lokal `http://app:8080`, DILARANG keras menembak URL Render!**)*
1. **PR kecil P10 (`a3/k6-threshold`):** Cek `tests/k6/uji.js` — selaraskan baris komentar/nilai `thresholds` (`p(95)<1000` atau `<2000` sesuai Tabel 1 `docs/pengujian.md`) lewat branch `a3/k6-threshold` → PR → merge ke `main` sebelum mulai menembak beban.
2. Nyalakan compose lokal dan cek nama jaringan (`docker network ls`, biasanya `tb-kel10_default`):
   ```bash
   docker compose up -d --build --wait
   docker network ls
   ```
3. Jalankan **Smoke Test 1 VU (30 detik)** dan ambil **screenshot terminal** (P10 E.2):
   ```bash
   docker run --rm -i --network tb-kel10_default -e URL=http://app:8080 \
     grafana/k6:1.8.2 run --vus 1 --duration 30s - < tests/k6/uji.js
   ```
4. Jalankan **Beban Bertahap `25 → 50 → 100 VU`** (masing-masing `--duration 1m`, beri jeda ±1 menit antar tingkat) dan ambil **screenshot ringkasan tiap tingkat** (3 screenshot, P10 E.3):
   ```bash
   docker run --rm -i --network tb-kel10_default -e URL=http://app:8080 \
     grafana/k6:1.8.2 run --vus 25 --duration 1m - < tests/k6/uji.js
   # tunggu ±1 menit, ulangi --vus 50, tunggu ±1 menit, ulangi --vus 100
   ```
5. Catat angka `avg`, `p(95)`, `http_reqs` (`/s`), `http_req_failed`, dan status `THRESHOLDS` (`✓`/`✗`) dari 4 hasil terminal di atas ke Google Sheets/Excel, buat **grafik garis `p95` vs `VU`** (**screenshot grafik**, P10 E.4), lalu kirim angka & screenshot ke **Davin / Anggota 1** (analisis detail titik lutut & G.2 no. 4 akan dibantu dirangkum oleh Davin).

---

### Tugas 2 · Tes Otomatis PHPUnit Kasus (`KasusTest.php`) *(Tunggu Davin merge fondasi Kasus 10)*
1. Ambil update terbaru dan buat branch:
   ```bash
   git switch main
   git pull origin main
   git switch -c a3/kasus-phpunit
   ```
2. Lihat contoh `PengumumanTest.php` di [web/KASUS.md](web/KASUS.md) bagian 3 dan cek rute kasus di `web/routes/kasus.php`.
3. Buat file `web/tests/Feature/Kasus/KasusTest.php` (`namespace Tests\Feature\Kasus;` memakai `RefreshDatabase`) yang menguji minimal:
   - Pengguna yang sudah login (`actingAs`) bisa mengirim data Kasus 10 dan tersimpan di database.
   - Pengguna tamu (belum login) yang mencoba mengirim form login-wajib ditolak / redirect ke `/login`.
   - Input tidak valid (kosong/salah tipe) ditolak validasi.
   - Halaman publik & API JSON mengembalikan status 200 dengan format benar.
4. Jalankan uji PHPUnit & Larastan di Codespace:
   ```bash
   docker compose run --rm --build uji
   docker compose run --rm uji vendor/bin/phpstan analyse --memory-limit=1G
   ```
5. Pastikan seluruh test hijau, lalu commit, push, dan buat PR ke `main`.

---

### Tugas 3 · Lab Individu OpenTelemetry + Tulis `docs/runbook.md`
1. **Lab Individu OTel (pakai NIM sendiri!):**
   ```bash
   export NIM=25161562015 COMPOSE_FILE=docker-compose.yml:deploy/compose/otel.yml
   docker compose up -d --build --wait
   ```
   Buka port **3000** (Grafana), jalankan `tests/k6/uji-otel.js`, bandingkan `WORKERS=1` vs `4`, simpan screenshot untuk `Lembar Individu.docx`.
2. **Tulis `docs/runbook.md`:**
   ```bash
   git switch main
   git pull origin main
   git switch -c a3/runbook
   ```
   Isi dengan panduan praktis step-by-step untuk:
   - Cara deploy normal (push ke `main` → CI → GHCR → Render).
   - Cara rollback jika deploy baru bermasalah (revert PR di GitHub atau arahkan image tag sebelumnya di Render).
   - Cara menangani alert utama (`error rate 5xx > 5%`) dan gangguan DB mati/macet (cek `/health`, cek log container, restart/cek Neon).
   Commit, push, buat PR ke `main`.

---

### Tugas 4 · Uji Cache Nginx + Rangkum `docs/optimasi.md`
1. **Uji Cache Nginx pada rute grup `publik`:**
   ```bash
   docker compose down
   COMPOSE_FILE=docker-compose.yml:deploy/compose/lb.yml \
     docker compose up -d --build --wait
   ```
   Cek header cache pada rute publik (mis. `/tamu` atau rute publik Kasus 10):
   ```bash
   curl -sI localhost:8080/tamu | grep -i X-Cache-Status   # pertama MISS, kedua HIT
   ```
   Pastikan halaman ber-login / ber-cookie sesi mengembalikan `BYPASS` (tidak ikut ter-cache!). Catat latensi dan header sebelum vs sesudah cache.
   Setelah selesai: `docker compose down && unset COMPOSE_FILE`.
2. **Rangkum `docs/optimasi.md`:**
   Kumpulkan hasil uji dari **Anggota 1** (`WORKERS`), **Anggota 2** (`Load Balancer Nginx`), hasilmu (`Cache Nginx`), **Davin** (`Header HSTS & CSP Apache`), dan **Anggota 4** (`Rightsizing`).
   Buat branch `a3/optimasi`, tulis `docs/optimasi.md` berisi tabel *sebelum vs sesudah* + penjelasan trade-off masing-masing optimasi. Commit, push, buat PR ke `main`.

---

### Tugas 5 · Terraform `infra/db-dev/` + Update `docs/arsitektur.md` (Sequence & Deployment)
1. **Buat folder baru `infra/db-dev/`** (container PostgreSQL lokal dengan provider `kreuzwerker/docker` — ikuti pola `infra/antrean/`):
   ```bash
   git switch main
   git pull origin main
   git switch -c a3/tf-db-dev
   ```
   Di dalam `infra/db-dev/`, buat `main.tf`, `variables.tf`, `outputs.tf`, lalu jalankan:
   ```bash
   cd infra/db-dev
   printf 'nim = "25161562015"\n' > terraform.tfvars
   terraform init
   terraform validate
   terraform plan
   terraform apply -auto-approve
   terraform plan                  # wajib: No changes
   docker run --rm -v "${PWD}:/src" aquasec/trivy:0.76.0 config /src
   terraform destroy -auto-approve
   cd ../..
   ```
   Simpan output `terraform plan` (kirim ke **Anggota 4** untuk `README.md`) & screenshot untuk `Lembar Individu.docx`.
   Pastikan `git status` hanya menunjukkan `main.tf`, `variables.tf`, `outputs.tf`, `.terraform.lock.hcl` (jangan commit `.terraform/`, `*.tfstate`, atau `terraform.tfvars`!).
2. Commit, push, buat PR ke `main`.
3. **Update final `docs/arsitektur.md`:** Setelah fitur antrean/SQS (Fase 6) dan seluruh infra selesai, buat branch `a3/arsitektur-final` untuk menambahkan **Sequence Diagram** (alur request masuk → antrean SQS → worker) dan **Deployment Diagram Final** (Codespaces/CI → GHCR → Render + Neon + Supabase + UptimeRobot) ke `docs/arsitektur.md`. Commit, push, buat PR ke `main`.

---

## D. Aturan Keras (Jangan Pernah Dilakukan!)
- **Jangan** commit/push file `.env`, password pribadi, access key, `*.tfstate`, `terraform.tfvars`, atau `*.dump`.
- **Jangan** edit file starter inti Laravel di luar slot `Kasus/` / `kasus/`.
- **Jangan** lupa klik **Stop codespace** di `github.com/codespaces` setelah selesai bekerja.
