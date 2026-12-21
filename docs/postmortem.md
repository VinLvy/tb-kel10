# Postmortem Latihan Insiden (E.2): Gangguan Database (`db`) pada `app-25161562074`

> **Kelompok:** 10 (`tb-kel10`) · **Kasus 10:** Portal Berita Kampus  
> **Layanan Terdampak:** `app-25161562074` (stack lokal Docker Compose + OpenTelemetry/LGTM)  
> **Tingkat Keparahan (E.2):** `SEV-2`  
> **Tanggal Dokumen:** `2026-12-21` · **Status:** Draf PR · **Pendekatan:** *Blameless* (tanpa menyalahkan individu)

> **Catatan Etika & Keamanan:** Dokumen ini berfokus pada perilaku sistem, prosedur, dan alur respons tim—bukan kesalahan individu. Tidak ada *password*, token, *deploy hook URL*, atau *connection string* yang dicantumkan.

---

## 1. Ringkasan Insiden & Dampak

Pada latihan respons insiden terstruktur **Bagian E.2** (lanjutan verifikasi alert **D.2**), simulasi penghentian container database PostgreSQL tunggal (`db`) dilakukan saat beban trafik berjalan pada layanan `app-25161562074`. Gangguan ini menyebabkan permintaan yang bergantung pada database—termasuk endpoint kesiapan `/health` (`SELECT 1`) dan rute aplikasi utama—gagal mengembalikan status `200` (respons `503`/error `5xx`) hingga container `db` dinyalakan kembali, lalu metrik error keluar dari jendela evaluasi `1m` sehingga alert kembali `Normal`.

### Acuan SLO, Error Budget & Dampak Terukur

| Indikator | Nilai Terverifikasi | Keterangan |
|---|---|---|
| **SLO Availability (acuan P11)** | **≥ 99,5% per 30 hari** | Periode 30 hari = `43.200 menit` *(catatan: pada desain awal [docs/kebutuhan.md](kebutuhan.md#L177) ditargetkan `99,9%` / `~43,2 menit/bulan`; evaluasi D.2–E.2 ini memakai baseline P11 `99,5%`)* |
| **Error Budget (30 hari)** | **216 menit** | `(1 − 0,995) × 43.200 menit = 216 menit` |
| **Error rate `[1h]` setelah D.2** | **54,8%** (`0,548`) | Terukur pada kueri `traces_spanmetrics_calls_total` jendela `[1h]` pasca-latihan D.2 |
| **Burn rate setelah D.2** | **109,6** | `0,548 ÷ 0,005 = 109,6` (`1` = habis tepat di akhir 30 hari) |
| **Estimasi habis error budget** | **~6,57 jam** (`±6 jam 34 menit`) | `720 jam ÷ 109,6 ≈ 6,57 jam` apabila laju error `[1h]` bertahan konstan |
| **Ambang *page* (burn rate 14,4×)** | **7,2%** (`0,072`) | `14,4 × (1 − 0,995) = 0,072`; nilai `54,8%` melampaui ambang *page* sebesar **7,61×** |
| **Dampak Latihan 2 (E.2 — `SEV-2`)** | **82 detik** (`db` mati) / **135 detik** (total sampai `Normal`) | Setara **1,37 menit** (`0,63%` dari budget `216 menit`) gangguan `db`, atau **2,25 menit** (`1,04%` dari budget `216 menit`) hingga alert & `/health` pulih penuh |

*Dampak pengguna/layanan:* Pada produksi, skenario serupa akan membuat pembaca tidak dapat memuat halaman/API dinamis yang membutuhkan database dan memicu halaman ramah `503` selama database tidak tersedia. Karena ini merupakan latihan lokal di lingkungan lab, tidak ada data pengguna sungguhan atau data pribadi yang hilang maupun terdampak.

*Alasan penetapan `SEV-2` pada E.2:* Layanan utama mengalami kegagalan fungsional signifikan (`error rate 5xx > 5%` dan `/health` gagal saat `db` mati), namun cakupan terjadi pada lingkungan simulasi terisolasi tanpa kerusakan/kebocoran data permanen serta dapat dipulihkan cepat lewat langkah mitigasi standar.

---

## 2. Tabel 5 — Perbandingan Latihan 1 (D.2) vs Latihan 2 (E.2)

Aturan alert yang diuji adalah `error rate 5xx > 5%` (evaluasi tiap `10s`, *pending period* `30s`, `noDataState: OK/Normal`) sebagaimana didefinisikan di [observability/alert-rules.yaml](../observability/alert-rules.yaml).

| Latihan | `db` dihentikan | Pending | Alerting (Firing) | `db` dinyalakan | Normal | Gangguan → Firing |
|---|---|---|---|---|---|---|
| **1 (D.2)** | `18:32:37` | `18:32:50` (`A=0.090014`)\* | `18:33:40` (`A=0.982948`) | `18:34:19` | `18:35:20` (`A=0.000000`) | **63 detik** |
| **2 (E.2)** | `20:34:25` | `20:34:40` (`A=0.252280, C=1.000000`) | `20:35:10` (`A=0.888494, C=1.000000`) | `20:35:47` | `20:36:40` (`A=0.000000, C=0.000000`) | **45 detik** |

\* *Catatan Latihan 1 (D.2):* Status sempat masuk `Pending` pada `18:32:50` (`13 detik` setelah `db` dihentikan, `A=0.090014`), kemudian turun sesaat ke `Normal` (*nodata*) pada `18:33:00`, dan masuk `Pending` kembali pada `18:33:10` (`A=0.480873`). Transisi `Pending` (`18:33:10`) → `Alerting` (`18:33:40`) berlangsung tepat `30 detik` sesuai *pending period*, sehingga total gangguan → `Firing` menjadi **63 detik** (durasi `db` mati `102 detik`, dan `db` dinyalakan → `Normal` `61 detik`, total `163 detik`).

### Perbandingan Singkat D.2 vs E.2

- **Waktu deteksi ke `Firing` lebih cepat 18 detik:** turun dari **63 detik** (D.2) menjadi **45 detik** (E.2) karena pada E.2 tidak terjadi fluktuasi *nodata* sesaat di tengah *pending period*.
- **Konsistensi *pending period*:** pada kedua latihan, interval dari `Pending` stabil menuju `Alerting (Firing)` konsisten tepat **30 detik** (`18:33:10 → 18:33:40` pada D.2 dan `20:34:40 → 20:35:10` pada E.2).
- **Waktu pemulihan pasca-`start db`:** alert kembali `Normal` dalam **61 detik** pada D.2 (`18:34:19 → 18:35:20`) dan **53 detik** pada E.2 (`20:35:47 → 20:36:40`), selaras dengan jendela *rolling rate* `[1m]` pada kueri Prometheus.

---

## 3. Tabel 6 — Linimasa Latihan Insiden E.2 (WIB)

Seluruh jam dicatat dalam zona waktu WIB (`Asia/Jakarta`). Sumber waktu menggunakan `date +%T` di terminal untuk aksi container, catatan pesan triase tim, serta tab **History** Grafana untuk transisi status alert.

| Jam (WIB) | Kejadian | Keputusan / Tindakan | Peran |
|---|---|---|---|
| `20:34:25` | Container `db` dihentikan (`date +%T`) saat beban aktif | Gangguan simulasi dimulai tanpa memberi tahu jam pasti ke tim respons | Notulis (Fasilitator) |
| `20:34:40` | Alert berubah **Pending** di History Grafana (`A=0.252280, C=1.000000`) | Sistem mendeteksi lonjakan error rate `5xx > 5%` dan memulai hitung mundur *pending period* `30s` | Sistem (Grafana) / Tim Respons |
| `20:35:10` | Alert berubah **Alerting / Firing** di History Grafana (`A=0.888494, C=1.000000`) | Status gangguan terkonfirmasi setelah `30s` berturut-turut di atas ambang `0.05` | Sistem (Grafana) / Tim Respons |
| `20:35:22` | Pesan triase & keputusan tingkat insiden | Menetapkan tingkat insiden **`SEV-2`**, memulai koordinasi pemulihan, dan mengarahkan eksekusi mitigasi `db` | IC (merangkap Komunikasi) |
| `20:35:47` | Container `db` dinyalakan kembali (`date +%T`) | Eksekusi mitigasi menghidupkan layanan database (`docker compose start db`) | Operasi |
| `20:36:40` | `/health` kembali `200` dan alert kembali **Normal** di History Grafana (`A=0.000000, C=0.000000`) | Layanan diverifikasi pulih dan insiden ditutup setelah error keluar dari jendela `[1m]` | Operasi & Sistem (Grafana) |

### Ringkasan Durasi Deteksi, Mitigasi, dan Lama Dampak (E.2)

| Metrik Durasi | Rentang Waktu | Durasi (Detik) | Durasi (Menit) |
|---|---|---|---|
| **Waktu deteksi (`db stop` → `Pending`)** | `20:34:25` → `20:34:40` | **15 detik** | `0,25 menit` |
| **Waktu deteksi (`db stop` → `Firing`)** | `20:34:25` → `20:35:10` | **45 detik** | `0,75 menit` |
| **Waktu mitigasi (`Firing` → `start db`)** | `20:35:10` → `20:35:47` | **37 detik** | `0,62 menit` |
| **Lama dampak gangguan `db` (`stop` → `start db`)** | `20:34:25` → `20:35:47` | **82 detik** | `1,37 menit` |
| **Lama alert aktif (`Firing` → `Normal`)** | `20:35:10` → `20:36:40` | **90 detik** | `1,50 menit` |
| **Total waktu sampai `Normal` (`stop` → `Normal` & `/health 200`)** | `20:34:25` → `20:36:40` | **135 detik** | `2,25 menit` |

---

## 4. Root Cause & Faktor Pendukung

### Akar Masalah (*Root Cause*)

Arsitektur layanan bergantung pada **satu instance database PostgreSQL (`db`) tunggal** tanpa *failover* otomatis maupun mekanisme pemulihan mandiri ketika layanan dihentikan secara eksplisit:

1. ***Single Point of Failure* (SPOF) pada `db`:** Pada [docker-compose.yml](../docker-compose.yml#L68-L78), hanya tersedia satu service `db` (`postgres:17-alpine`) tanpa replika standby, *multi-AZ*, atau *managed failover*. Ketika `db` berhenti, seluruh koneksi baca/tulis aplikasi ke PostgreSQL langsung terputus.
2. **Tidak ada restart otomatis untuk penghentian eksplisit:** Kebijakan `restart: unless-stopped` di Docker Compose hanya memulai ulang container jika proses *crash* secara tak terduga, **bukan** saat container dihentikan lewat perintah `docker compose stop db`. Pemulihan sepenuhnya menunggu intervensi manual operator (`docker compose start db`).
3. **Ketergantungan sinkron rute & healthcheck terhadap DB:** Endpoint kesiapan `/health` pada [SehatController.php](../web/app/Http/Controllers/SehatController.php#L21-L30) menjalankan `DB::select('SELECT 1')`, dan rute aplikasi berbasis sesi/database langsung mengembalikan `503` ketika koneksi gagal (diperlukan sebagai sinyal *readiness* yang jujur, namun ikut menaikkan error rate `5xx` pada span server di [observability/alert-rules.yaml](../observability/alert-rules.yaml#L4-L6) tanpa lapisan *cache fallback* untuk halaman publik baca-saja).

### Faktor Pendukung

- **Ketiadaan notifikasi *contact point* aktif di lab:** Pada stack lokal `otel-lgtm`, *contact point* Grafana masih `empty`, sehingga deteksi bergantung pada pengamatan aktif antarmuka Grafana oleh tim.
- **Sensitivitas kueri jendela `[1m]` terhadap *nodata* sesaat:** Pada Latihan 1 (D.2), kekosongan sampel sementara selama proses *flush* metrik span sempat memicu status `Normal` (*nodata*) pada `18:33:00`, yang memperpanjang waktu `Pending → Firing` dari 30 detik efektif menjadi 63 detik sejak gangguan.
- **Tidak ada sinkronisasi jam otomatis lintas kanal komunikasi:** Pesan triase dicatat lewat chat manual sementara metrik dan perubahan status alert tercatat di History Grafana, membuka potensi selisih detik/zona waktu bila lingkungan tidak sama-sama memakai `Asia/Jakarta` (WIB).

---

## 5. Yang Berjalan Baik & Area Perbaikan

### Yang Berjalan Baik

- **Deteksi dan konfirmasi alert konsisten & cepat:** Alert `error rate 5xx > 5%` berhasil mendeteksi gangguan dalam `15 detik` (`Pending`) dan masuk `Firing` dalam `45 detik` pada E.2 (lebih cepat dari target SLO latihan `≤ 2 menit` pada modul P11).
- **Koordinasi peran dan triase jelas:** Keputusan **`SEV-2`** ditetapkan `12 detik` setelah `Firing` (`20:35:10 → 20:35:22`), diikuti aksi mitigasi `start db` `25 detik` kemudian (`20:35:47`)—total waktu mitigasi `37 detik` dari alert `Firing`.
- **Degradasi ramah & verifikasi pemulihan akurat:** Aplikasi mengembalikan respons `503` (bukan *hang* tanpa batas) selama `db` mati, lalu `/health` kembali `200` bertepatan dengan status alert `Normal` di `20:36:40` (`A=0.000000, C=0.000000`).
- **Disiplin pencatatan *blameless*:** Data `date +%T`, tangkapan layar History Grafana, dan hasil kueri `[1h]` (`54,8%`, burn rate `109,6`) tersimpan lengkap untuk evaluasi teknis tanpa menyalahkan individu.

### Area Perbaikan

- **Sinkronisasi jam chat vs History Grafana:** Pencatatan manual di grup chat berisiko mengalami selisih waktu (*clock drift* / jeda mengetik / perbedaan zona waktu UTC vs WIB) dibanding log `date +%T` di terminal dan tab **History** Grafana. Perlu standar format timestamp WIB seragam (`TZ=Asia/Jakarta`) dan aturan menjadikan terminal `date +%T` serta **History Grafana** sebagai *single source of truth* saat menghitung MTTD/MTTR, sementara chat digunakan sebagai catatan keputusan triase.
- **Ketahanan terhadap *nodata* sesaat pada evaluasi alert (D.2):** Pada D.2, sempat terjadi status `Normal` (*nodata*) di `18:33:00` di antara dua status `Pending`. Perlu tinjauan keselarasan *scrape/flush* interval OTel–Tempo–Prometheus dan dokumentasi perilaku `noDataState: OK` agar tim tidak keliru mengira gangguan sudah pulih hanya karena satu siklus evaluasi kosong.
- **Ketergantungan manual pada *single `db`* dan ketiadaan *contact point*:** Belum ada mekanisme *auto-failover*/auto-healing DB di lingkungan lab maupun integrasi *contact point* eksternal (mis. webhook/email/Telegram) untuk alerting proaktif tanpa harus terus memantau layar Grafana.
- **Ketersediaan dokumen runbook & tautan referensi:** Aturan alert saat ini masih menunjuk placeholder `docs/runbook.md` (belum tersedia di branch `main` pada saat PR ini dibuat), sehingga tautan `runbook_url` harus disinkronkan setelah PR runbook masuk `main`.

---

## 6. Action Items

Berikut 3 tindak lanjut konkret untuk menurunkan risiko berulang dan mempercepat respons insiden berikutnya:

| No | Tindakan Konkret | Penanggung Jawab (Peran) | Target |
|---|---|---|---|
| **1** | **Standarkan sinkronisasi waktu & templat catatan insiden di `docs/runbook.md`:** Wajibkan `TZ=Asia/Jakarta` (WIB) di setiap terminal/sesi latihan, tetapkan aturan rujukan waktu utama (terminal `date +%T` + **History Grafana** untuk metrik, chat untuk keputusan triase/SEV), serta perbarui `runbook_url` di [observability/alert-rules.yaml](../observability/alert-rules.yaml#L43) agar mengarah ke berkas runbook yang sudah di-merge di `main`. | Pemilik Runbook & Observabilitas (`Anggota 3` & `Lead/Davin`) | **1 minggu** (PR `a3/runbook` & pembaruan `alert-rules.yaml` sebelum evaluasi akhir) |
| **2** | **Evaluasi mitigasi *single `db`* & ketahanan baca publik:** Dokumentasikan strategi *managed DB failover*/backup-restore (`pg_dump`/`pg_restore`) untuk skenario produksi serta uji penyerapan *cache* reverse proxy Nginx (`deploy/compose/lb.yml`) pada rute baca grup `publik` agar lonjakan atau gangguan singkat DB tidak langsung meneruskan seluruh trafik ke PostgreSQL. | Lead Arsitektur & Infrastruktur (`Davin` & `Anggota 3`) | **Fase 5–7** (sebelum gladi final & `docs/evaluasi.md`) |
| **3** | **Tinjau sensitivitas alert *nodata* & opsi *contact point* notifikasi:** Lakukan pengecekan ulang stabilitas transisi `Pending → Firing` agar tidak mengalami *flap* `Normal` (*nodata*) seperti pada D.2 (evaluasi kesesuaian jendela `[1m]` vs `[2m]` / `keep_firing_for`), dan siapkan panduan konfigurasi *contact point* (webhook/email) untuk lingkungan non-lab/staging di `observability/` atau `docs/runbook.md`. | Lead Observabilitas (`Davin`) & Pemilik Dokumentasi (`Anggota 1`) | **2 minggu** (pada iterasi observabilitas berikutnya) |
