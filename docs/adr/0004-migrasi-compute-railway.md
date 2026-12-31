# 0004 · Migrasi Compute Produksi dari Render ke Railway (PaaS Kontainer)

**Status:** Diterima · **Tanggal:** 2026-12-31  
**Penyusun:** Davin Putra Fibrian (`25161562074` · Lead Architect)  
**Rujukan:** [ADR 0001](0001-pilihan-compute.md) · [docs/pengujian.md](../pengujian.md) · [docs/keamanan.md](../keamanan.md)

## Konteks

Pada [ADR 0001](0001-pilihan-compute.md), tim memilih **Render Web Service** (region `singapore`) sebagai platform PaaS kontainer utama. Namun, saat implementasi deployment produksi pada Praktikum 10 ([docs/pengujian.md](../pengujian.md)), proses aktivasi layanan **Render Free terblokir oleh kewajiban verifikasi kartu kredit/debit**. Akibatnya, aplikasi belum memiliki URL publik HTTPS permanen hingga Praktikum 11.

Untuk memenuhi persyaratan keamanan produksi Praktikum 12 ([docs/keamanan.md](../keamanan.md)) sekaligus kewajiban **URL demo live HTTPS** pada presentasi UAS tanpa melanggar batas anggaran tim mahasiswa (`$0` / kredit trial gratis tanpa gesek kartu kredit), tim memerlukan alternatif PaaS kontainer OCI yang kompatibel langsung dengan `web/Dockerfile`, healthcheck `/health`, dan PostgreSQL 17 tanpa mengubah kode aplikasi.

## Keputusan

Tim memindahkan layanan compute produksi Portal Berita Kampus dari **Render** ke **Railway** (`https://tb-kel10-production.up.railway.app`, region **EU West**, 1 replica, healthcheck `/health` Passing, HTTPS otomatis dengan pengalihan `301`, serta variabel lingkungan & secret terkelola di dashboard Railway) sejak awal Praktikum 12.

Keputusan ini **mempertahankan paradigma arsitektur yang sama** dengan ADR 0001 (**Alternatif 1: PaaS Kontainer Terkelola** pada model **Public Cloud**), hanya mengganti vendor pelaksana compute agar layanan benar-benar berjalan live di internet.

## Alternatif yang Ditolak

| Alternatif | Alasan Ditolak |
|---|---|
| **Tetap menunggu Render Free** | Terhambat verifikasi kartu kredit/debit sehingga aplikasi tidak pernah mendapatkan URL publik HTTPS permanen untuk uji keamanan P12 dan demo live UAS. |
| **Menjalankan demo hanya lewat port forwarding GitHub Codespaces** | URL Codespaces bersifat sementara (berhenti otomatis saat idle 15 menit) dan tidak mencerminkan deployment produksi terkelola dengan HTTPS permanen dan secret produksi terpisah. |
| **Pindah ke IaaS VM (EC2/GCE) atau Managed Kubernetes (EKS/GKE)** | Membutuhkan kartu kredit untuk aktivasi akun cloud, biaya tetap lebih tinggi, serta overhead konfigurasi SSL/LB/patching yang tidak sebanding dengan ukuran tim 5 mahasiswa (konsisten dengan ADR 0001). |

## Konsekuensi

- **`(+)` Membuktikan portabilitas kontainer OCI secara nyata:** Migrasi dari rancangan Render ke Railway tidak memerlukan perubahan satu baris pun pada kode aplikasi Laravel maupun `web/Dockerfile` (mengonfirmasi strategi mitigasi *vendor lock-in* pada ADR 0001).
- **`(+)` URL demo live HTTPS aktif & terverifikasi:** Endpoint produksi `https://tb-kel10-production.up.railway.app` aktif dengan HTTPS dipaksa (`301`), healthcheck `/health` berstatus *Passing*, dan skor kepatuhan keamanan P12 mencapai **19/20 (95%)**.
- **`(+)` Pemisahan rahasia lab vs produksi terjaga:** Password database acak, `APP_KEY` produksi, dan kredensial object storage disimpan di *Environment Variables* Railway, tidak pernah masuk ke repositori Git.
- **`(-)` Latensi lintas wilayah sedikit lebih tinggi untuk pengguna Indonesia:** Instance Railway aktif berada di region **EU West** (bukan `singapore` seperti rancangan awal ADR 0003), sehingga RTT jaringan dari Indonesia lebih tinggi (`±180–250 ms` dibanding `±20–40 ms` ke Singapura). Trade-off ini diterima untuk lingkungan akademik/UAS karena kuota gratis tanpa kartu, dan dapat dipindahkan kembali ke region Asia Tenggara (`singapore` / `ap-southeast-1` / `ap-southeast-3`) saat masuk skala produksi kampus nyata.
- **`(-)` Keterbatasan kuota kredit trial & single replica:** Deployment saat ini berjalan `1 replica`; untuk beban produksi `10.000` pengguna/hari tetap dibutuhkan *horizontal scaling* (`2–4 replica`) dan lapisan CDN/cache HTTP untuk rute publik `/berita` dan `/tamu`.
