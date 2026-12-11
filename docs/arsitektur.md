# Arsitektur Sistem Portal Berita Kampus (Kasus 10)

## 1. Konteks

Portal Berita Kampus merupakan sistem informasi berbasis web yang digunakan oleh perguruan tinggi swasta (PTS) untuk mengelola, menerbitkan, dan menyajikan artikel berita serta dokumentasi foto kegiatan kampus secara terpusat. Sistem ini melayani tiga kelompok pengguna utama, yaitu Pembaca Publik yang mengakses berita, Penulis/Redaksi yang memproduksi dan memperbarui konten berita, serta Admin yang mengelola operasional dan kesehatan layanan. Penulis dan redaksi membutuhkan proses pembaruan berita serta unggah foto yang cepat dan tersimpan persisten agar informasi akademik maupun kegiatan kampus selalu mutakhir. Karena karakteristik aksesnya bersifat *read-heavy* dan dapat mengalami lonjakan trafik mendadak (*viral spike*) saat satu berita penting dibagikan secara luas, sistem dirancang menggunakan model deployment **Public Cloud** agar tetap responsif, aman, dan andal.

## 2. Referensi

- [docs/kebutuhan.md](kebutuhan.md)
- [docs/keputusan.md](keputusan.md)
- [docs/adr/](adr/)

## 3. Diagram C4 Level 1 — Context Diagram

```mermaid
flowchart LR
    Pembaca["Pembaca Publik"]
    Redaksi["Penulis/Redaksi"]
    Admin["Admin"]
    Portal["Portal Berita Kampus"]
    Eksternal["Layanan Pemantauan Eksternal"]

    Pembaca -->|"Membaca berita dan foto"| Portal
    Redaksi -->|"Menulis dan memperbarui berita"| Portal
    Admin -->|"Memantau dan mengelola operasional"| Portal
    Portal -.->|"Status kesehatan sistem"| Eksternal

    classDef kita fill:#0B1250,stroke:#0B1250,color:#fff
    class Portal kita
    style Eksternal stroke-dasharray: 5 5
```

## 4. Diagram C4 Level 2 — Container Diagram

**Model Deployment:** Public Cloud

```mermaid
flowchart LR
    Pembaca["Pembaca Publik"]
    Redaksi["Penulis/Redaksi"]
    Admin["Admin"]

    subgraph RenderSingapore["Render - singapore"]
        Apache["Apache Container"]
        Web["Web App Laravel"]
        Worker["Queue Worker"]
    end

    DB["Neon PostgreSQL (aws-ap-southeast-1)"]
    Storage["Supabase Storage (ap-southeast-1)"]

    Pembaca -->|"HTTPS"| Apache
    Redaksi -->|"HTTPS"| Apache
    Admin -->|"HTTPS"| Apache

    Apache -->|"HTTPS"| Web

    Web -->|"SQL, TLS"| DB
    Worker -->|"SQL, TLS"| DB

    Web -->|"API, HTTPS"| Storage
    Worker -->|"API, HTTPS"| Storage
```

## 5. Alur Sistem

- **Permintaan Pembaca Publik:** Permintaan pembaca untuk melihat daftar atau detail artikel berita masuk melalui `HTTPS` ke **Apache Container**, lalu diteruskan ke **Web App Laravel** di **Render (singapore)** untuk mengambil data artikel dari **Neon PostgreSQL (`aws-ap-southeast-1`)** melalui `SQL, TLS` dan foto berita dari **Supabase Storage (`ap-southeast-1`)** melalui `API, HTTPS`.
- **Publikasi & Pembaruan Berita oleh Penulis/Redaksi:** Penulis/Redaksi masuk ke aplikasi melalui `HTTPS`, menulis atau memperbarui artikel berita, serta mengunggah foto liputan yang disimpan secara persisten di **Supabase Storage** (`API, HTTPS`) sementara teks dan metadatanya dicatat di **Neon PostgreSQL** (`SQL, TLS`).
- **Pemrosesan Latar Belakang (Asinkron):** Tugas non-kritis dan pemrosesan latar belakang dimasukkan oleh **Web App Laravel** ke antrean pada **Neon PostgreSQL** (`SQL, TLS`), kemudian diambil dan dijalankan oleh **Queue Worker** di **Render (singapore)** yang juga berkomunikasi dengan **Supabase Storage** (`API, HTTPS`) bila diperlukan.
- **Pengelolaan & Pemantauan oleh Admin:** **Admin** mengakses panel aplikasi dan endpoint kesehatan sistem melalui `HTTPS` ke **Apache Container** dan **Web App Laravel**, sedangkan layanan pemantauan eksternal memeriksa status ketersediaan sistem secara berkala tanpa menyentuh database secara langsung.
