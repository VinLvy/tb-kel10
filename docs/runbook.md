# Runbook · Alert: `error rate 5xx > 5%`

> **Kelompok:** 10 (`tb-kel10`) · **Diperbarui:** 2026-12-21  
> **Layanan:** `app-25161562074` · **Docker Network:** `tb-kel10_default`  
> **Compose File:** `docker-compose.yml:deploy/compose/otel.yml` *(PowerShell: `docker-compose.yml;deploy/compose/otel.yml`)*  
> **Lokasi Alert Grafana:** `Alerting › Alert rules › tb-kel10 › error rate 5xx > 5%` *(provisioning kode: folder `tb`, UID `tb-error-5xx`)*  
> **Postmortem Tujuan:** [`docs/postmortem.md`](postmortem.md)

| Peran Insiden | Nama | Tugas Utama |
| :--- | :--- | :--- |
| **IC (Incident Commander)** | **Jessica** | Memimpin keputusan, menetapkan SEV, dan mengendalikan alur pemulihan. |
| **Komunikasi** | **Irene** | Mengirim pembaruan status singkat ke grup WA kelompok (bukan di sistem yang rusak). |
| **Operasi & Fasilitator/Notulis** | **Davin P F** | Satu-satunya eksekutor perubahan sistem; mencatat jam kejadian & menyusun linimasa. |

*(Catatan: Saat latihan E.2, fasilitator/notulis menghentikan `db` tanpa memberi tahu jamnya; perubahan mitigasi tetap dijalankan sesuai instruksi runbook.)*

---

## 1. Ringkasan Alert & Kondisi Pemicu

- **Nama alert:** `error rate 5xx > 5%`
- **Kondisi pemicu:** Rasio span `SERVER` berstatus `STATUS_CODE_ERROR` (HTTP 5xx) pada layanan `app-25161562074` melebihi `0.05` (`5%`) dalam jendela `[1m]`.
- **Evaluasi:** `interval 10s`, `pending 30s`, `keep firing for: None`, **`no data = Normal`** *(tanpa trafik bukan gangguan)*.
- **Gejala khas:**
  - Status aturan berubah `Pending` (kuning) lalu `Alerting/Firing` (merah).
  - `GET /health` menjawab **`503`** (`{"status":"error","db":"gagal"}`); halaman utama `/` dan rute yang mengakses database menjawab **`503`/`500`**.
  - `GET /healthz` tetap **`200`** selama proses Apache/PHP masih hidup.
- **Kueri acuan Prometheus (Grafana › Explore › Prometheus › Code):**
  ```promql
  sum(rate(traces_spanmetrics_calls_total{service="app-25161562074", span_kind="SPAN_KIND_SERVER", status_code="STATUS_CODE_ERROR"}[1m]))
  / sum(rate(traces_spanmetrics_calls_total{service="app-25161562074", span_kind="SPAN_KIND_SERVER"}[1m]))
  ```
- **Baseline uji alert kelompok (D.2, Latihan 1):**
  - `db` dihentikan: `18:32:37`
  - `Pending`: `18:32:50` (`+13 detik`, `A=0.090014`; sempat `Normal` *nodata* di `18:33:00`, lalu `Pending` kembali di `18:33:10` dengan `A=0.480873`)
  - `Alerting (Firing)`: `18:33:40` (`+63 detik`, `A=0.982948` — memenuhi SLO deteksi `≤ 2 menit`)
  - `db` dinyalakan: `18:34:19` → kembali `Normal`: `18:35:20` (`+61 detik`, `A=0.000000`)
  - Catatan dampak budget (C.3): error rate `[1h]` pasca latihan `54,8%` → burn rate `109,6` (ambang *page* `7,2%` untuk SLO availability `99,5%` / budget `216 menit`).

---

## 2. Triase & Cek Cepat (≤ 5 Menit)

Set variabel terminal terlebih dahulu (jika membuka terminal baru):

```bash
# Linux / GitHub Codespaces
export NIM=25161562074
export COMPOSE_FILE=docker-compose.yml:deploy/compose/otel.yml
export URL=http://localhost:8080
date +%T
```

```powershell
# Windows PowerShell
$env:NIM = "25161562074"
$env:COMPOSE_FILE = "docker-compose.yml;deploy/compose/otel.yml"
$env:URL = "http://localhost:8080"
Get-Date -Format HH:mm:ss
```

Jalankan pemeriksaan berikut secara berurutan:

1. **Cek `/health` (readiness, cek DB) dan `/healthz` (liveness):**
   ```bash
   curl -s -o /dev/null -w "health=%{http_code}\n" "$URL/health"
   curl -s -o /dev/null -w "healthz=%{http_code}\n" "$URL/healthz"
   ```
   *(PowerShell: ganti `curl` dengan `curl.exe` dan `"$URL/health"` dengan `"$env:URL/health"`.)*
   - `health=503` dan `healthz=200` → aplikasi hidup, **database bermasalah / tidak terjangkau**.
   - `health=000` atau `healthz=000` → container `app` mati/tidak merespons port `8080`.

2. **Cek status kontainer (fokus pada kontainer `db`):**
   ```bash
   docker compose ps
   ```
   Pastikan `db` berstatus `Up (healthy)` dan `app` serta `lgtm` berstatus `Up`.

3. **Cek log aplikasi `app` (tanpa membuka atau menyalin secret/connection string):**
   ```bash
   docker compose logs app --tail 20
   ```
   Cari indikasi: `SQLSTATE`, `Connection refused`, `PHP Fatal error`, atau `OpenTelemetry: [warning]`.

4. **Cek perubahan terbaru (jika ada):**
   - Di lingkungan **lab**: apakah ada perubahan config/worker dalam 1 jam terakhir?
   - Di lingkungan **produksi (bila aktif)**: periksa tab *Logs* Render, status database Neon, dan riwayat *deploy* 1 jam terakhir di GitHub *Actions* *(sebut nama secret `DATABASE_URL` bila perlu, jangan tulis nilainya)*.

---

## 3. Panduan Penetapan SEV

IC (**Jessica**) menetapkan tingkat keparahan segera setelah triase awal dan mencatat alasannya:

| Tingkat | Kondisi Pemicu | Alasan Dampak | Aksi & Target Respons |
| :--- | :--- | :--- | :--- |
| **SEV-2 (Tinggi)** | Alert `error rate 5xx > 5%` **Firing**; `/health` mengembalikan `503` (DB mati/putus); fitur utama portal tidak dapat diakses; atau burn rate melewati ambang *page* `7,2%`. | Pengguna gagal membaca/menyimpan data, melanggar SLO availability (`99,5%`) dan menguras error budget (`216 menit / 30 hari`) dengan cepat *(pada D.2 burn rate `109,6` menghabiskan budget dalam ±6,57 jam)*. | Mitigasi segera oleh Operasi, update grup WA tiap **10 menit**, wajib postmortem di `docs/postmortem.md`. |
| **SEV-3 (Sedang)** | Alert sempat `Pending` lalu turun sendiri, atau error rate `5xx` kecil (`0,5%–5%`) / hanya terjadi di rute non-kritis sementara `/health` tetap `200` dan sebagian besar pengguna tetap normal. | Dampak terbatas/sementara; tidak menghentikan seluruh layanan portal berita, tetapi mendekati batas SLO error rate `< 0,5%` sehingga tetap perlu diselidiki. | Investigasi trace di Tempo & log di Loki, pantau grafik 15 menit, update grup WA bila tidak pulih, catat tindak lanjut. |

---

## 4. Langkah Mitigasi (Jika ... Maka ...)

> Hanya peran **Operasi** (**Davin P F**) yang menjalankan perintah perubahan sistem. Catat jam eksekusi (`date +%T` / `Get-Date -Format HH:mm:ss`).

- **Jika `db` tidak `Up` / `Exited` / tidak `healthy`:**
  ```bash
  date +%T
  docker compose start db
  ```
  *(PowerShell: `Get-Date -Format HH:mm:ss; docker compose start db`)*  
  Tunggu `db` kembali `healthy` (±10–30 detik), lalu lanjut ke **Bagian 5**.

- **Jika `db` sudah `Up (healthy)` tetapi `/health` tetap `503` atau log `app` menampilkan error koneksi macet:**
  ```bash
  docker compose restart app
  ```
  Lalu cek kembali `docker compose ps` dan `docker compose logs app --tail 20`.

- **Jika gangguan muncul < 1 jam setelah deploy/perubahan image baru (produksi Render bila aktif):**
  - Gunakan fitur **Rollback** di Render untuk kembali ke tag image stabil sebelumnya (atau revert PR di GitHub lalu tunggu CI deploy ulang).

- **Jika trafik tidak ada sehingga metrik Prometheus `No data`:**
  - Kondisi `no data = Normal` adalah normal; bila perlu memastikan alert bekerja di lab `tb-kel10_default`, jalankan uji beban `tests/k6/uji-otel.js` ke `http://app:8080` *(jangan menembak URL produksi)*.

---

## 5. Verifikasi Pemulihan

Insiden baru dinyatakan **pulih** bila seluruh kriteria berikut terpenuhi:

1. **Catat jam verifikasi pemulihan:**
   ```bash
   date +%T   # PowerShell: Get-Date -Format HH:mm:ss
   ```
2. **Kontainer `db` kembali sehat (`Up (healthy)`):**
   ```bash
   docker compose ps db
   ```
3. **Endpoint `/health` kembali `200` (`{"status":"ok","db":"ok"}`):**
   ```bash
   curl -s -o /dev/null -w "%{http_code}\n" "$URL/health"
   curl -fsS "$URL/health"
   ```
4. **Alert di Grafana kembali `Normal`:**
   - Buka `Alerting › Alert rules › tb-kel10 › error rate 5xx > 5%`.
   - Tunggu hingga error dari menit gangguan keluar dari jendela `[1m]` (pada uji D.2 ±**61 detik** setelah `db` dinyalakan) dan nilai `A` turun di bawah `0.05` (`0.000000`).
   - Pastikan tab **History** mencatat transisi `Pending → Alerting → Normal` beserta jam WIB yang cocok dengan catatan terminal.
5. **Catat jam pulih** dan hitung:
   - *Waktu deteksi* = jam alert terlihat − jam gangguan dimulai
   - *Waktu sampai mitigasi* = jam `start db` − jam alert terlihat
   - *Lama dampak* = jam `/health` `200` & alert `Normal` − jam gangguan dimulai

---

## 6. Eskalasi, Komunikasi Grup WA, & Postmortem

### Aturan Eskalasi
- **15 menit belum pulih:** segera eskalasi ke **IC (Jessica)** melalui grup WA kelompok untuk memutuskan langkah lanjutan (rollback, restart penuh stack, atau penundaan perubahan).
- **Dampak ke data pribadi pengguna:** jika insiden membuat data pribadi tidak dapat diakses atau diduga terdampak, **IC (Jessica)** mengambil keputusan penanganan dan **Komunikasi (Irene)** menyusun pemberitahuan resmi sesuai prosedur.
- **Jangan pernah** menuliskan password, token, URL deploy hook, atau connection string di grup WA, runbook, maupun postmortem.

### Templat Pesan Grup WA (Oleh Komunikasi — Irene)
- **Saat terdeteksi / mulai mitigasi:**
  > `[SEV-2/3] Gangguan tb-kel10 (app-25161562074) pukul HH:MM WIB — alert error rate 5xx > 5% aktif, /health 503. IC: Jessica. Operasi (Davin P F) sedang triase & mitigasi DB. Update berikutnya ≤ 10 menit.`
- **Saat pulih:**
  > `[PULIH] tb-kel10 (app-25161562074) kembali Normal pukul HH:MM WIB — /health 200, alert Grafana Normal. Lama dampak: ... menit. Linimasa sedang dicatat di docs/postmortem.md.`

### Kewajiban Mengisi Postmortem (`docs/postmortem.md`)
Setelah setiap insiden **SEV-2** maupun latihan insiden (**E.2**), **Davin P F** (Notulis) bersama tim **wajib** mengisi/memperbarui linimasa dan analisis **tanpa menyalahkan (*blameless*)** di [`docs/postmortem.md`](postmortem.md) melalui PR:

| Jam (WIB) | Kejadian | Keputusan / Tindakan | Peran |
| :--- | :--- | :--- | :--- |
| `HH:MM:SS` | `db` dihentikan (gangguan dimulai) | — | Fasilitator/Notulis (Davin P F) |
| `HH:MM:SS` | Alert `Pending` / `Firing` terlihat | Mulai triase sesuai runbook | IC / Komunikasi |
| `HH:MM:SS` | SEV ditetapkan | SEV-2 / SEV-3 + alasan dampak | IC (Jessica) |
| `HH:MM:SS` | Mitigasi dijalankan | `docker compose start db` | Operasi (Davin P F) |
| `HH:MM:SS` | `/health` `200`, alert `Normal` | Umumkan pulih & hitung durasi | Komunikasi (Irene) / Notulis |

Pastikan `docs/postmortem.md` memuat: ringkasan, dampak (permintaan gagal, menit dampak, % error budget terpakai dari `216 menit`), linimasa WIB di atas, akar masalah berbasis sistem (*"mengapa sistem membolehkan ini terjadi?"*, bukan *"siapa"*), hal yang berjalan baik/kurang, dan tindak lanjut berpemilik serta bertenggat.
