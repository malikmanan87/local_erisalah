# Aliran proses eRisalah

Dokumen ini menerangkan perjalanan surat dalam eRisalah: siapa bertindak, bila, dan apa yang berlaku seterusnya. Peraturan terperinci ada dalam [requirements.md](requirements.md).

Nama status dan butang ditulis seperti yang dipaparkan dalam sistem.

## 1. Peranan

| Peranan | Persediaan | Aliran surat |
|---|---|---|
| Super Admin | Daftar jabatan, Admin dan Ketua Jabatan; tetapan sistem | Tidak terlibat |
| Admin Jabatan | Daftar Pegawai dan Pemerhati; format nombor surat | Daftar dan terima surat masuk, betulkan, sedia dan hantar surat keluar, arkib |
| Ketua Jabatan | Lantik pemangku Ketua | Semak, agih dan pulangkan surat masuk; luluskan surat keluar |
| Pegawai | - | Ambil tindakan, tugaskan rakan sejabatan, sedia dan hantar surat keluar sendiri |
| Pemerhati | - | Beri remark apabila diminta |

**Super Admin tidak mempunyai tugas dalam aliran surat.** Dia boleh melihat surat Biasa, tetapi tidak surat Sulit, dan tidak boleh mengubah mana-mana surat. Dia hanya muncul dalam bahagian 2 di bawah.

**Pemangku Ketua** ialah pegawai yang dilantik untuk tempoh tertentu. Dalam semua aliran di bawah, "Ketua" bermaksud Ketua Jabatan atau pemangkunya.

## 2. Persediaan

Dibuat sekali bagi setiap jabatan, sebelum surat pertama didaftarkan.

```mermaid
flowchart TD
    A["<b>Super Admin</b><br/>Daftar jabatan"] --> B["<b>Super Admin</b><br/>Daftar Admin Jabatan<br/>dan Ketua Jabatan"]
    B --> C["<b>Admin Jabatan</b><br/>Daftar Pegawai dan Pemerhati"]
    B --> D["<b>Admin Jabatan</b><br/>Tetapkan format nombor<br/>dan tempoh tindakan"]
    C --> E(["Jabatan sedia digunakan"])
    D --> E
```

Jabatan hanya boleh menerima surat daripada jabatan lain jika ia aktif dan mempunyai sekurang-kurangnya seorang Admin dan seorang Ketua.

## 3. Surat masuk

```mermaid
flowchart TD
    A["<b>Admin</b><br/>Daftar surat dan muat naik PDF"] -->|Baharu| B["<b>Ketua</b><br/>Buka dan semak surat"]
    B -->|Dalam semakan| C{"Maklumat betul?"}
    C -->|Tidak: Dipulangkan| D["<b>Admin</b><br/>Betulkan dan hantar semula"]
    D -->|Baharu| B
    C -->|Ya| E["<b>Ketua</b><br/>Pilih pegawai, arahan<br/>dan tarikh akhir"]
    E -->|Telah diagihkan| F["<b>Pegawai</b><br/>Ambil tindakan dan lapor"]
    F -.->|Jika perlu| G["<b>Pegawai lain</b><br/>Buat bahagiannya dan lapor"]
    F -.->|Jika perlu| H["<b>Pemerhati</b><br/>Beri remark"]
    G -.-> F
    H -.-> F
    F --> I{"Semua pegawai selesai?"}
    I -->|Belum: Dalam tindakan<br/>atau Menunggu jawapan| F
    I -->|Ya: Selesai| J["<b>Admin</b><br/>Arkibkan surat"]
    J --> K(["Diarkibkan"])
```

1. **Admin** mendaftar surat dan memuat naik PDF. Nombor pendaftaran dijana secara automatik.
2. **Ketua** membuka surat. Semakan bermula pada saat itu.
3. **Ketua** memilih satu:
   - mengagihkan surat kepada seorang atau lebih pegawai, dengan arahan dan tarikh akhir; atau
   - memulangkannya kepada Admin dengan catatan. Selepas Admin menyimpan pembetulan, surat kembali kepada Ketua.
4. **Pegawai** mengambil tindakan dan melapor: Dalam tindakan, Menunggu jawapan atau Selesai. Catatan wajib; PDF boleh dilampirkan.
5. **Pegawai** boleh menugaskan rakan sejabatan jika perlu:
   - **Pegawai lain** membuat bahagiannya sendiri. Pegawai asal kekal bertanggungjawab, dan hanya boleh memilih Selesai selepas mereka selesai.
   - **Pemerhati** hanya memberi remark, dengan PDF jika perlu. Dia tidak mengubah status, dan tidak perlu ditunggu.
6. Surat menjadi Selesai apabila semua pegawai selesai. Ketua dan Admin diberitahu.
7. **Admin** mengarkibkan surat.

## 4. Surat keluar

"Penyedia" ialah Admin atau Pegawai yang membuat draf. Admin juga boleh menguruskan draf Biasa yang disediakan oleh Pegawai.

```mermaid
flowchart TD
    A["<b>Penyedia</b><br/>Sediakan draf, PDF dan penerima"] -->|Draf| B["<b>Penyedia</b><br/>Hantar untuk kelulusan"]
    B -->|Menunggu kelulusan| C{"<b>Ketua</b><br/>Luluskan?"}
    C -->|Tidak: Dipulangkan| D["<b>Penyedia</b><br/>Betulkan draf"]
    D --> B
    C -->|Ya: Diluluskan<br/>Nombor surat dijana| E["<b>Penyedia atau Admin</b><br/>Hantar surat"]
    E -->|Dihantar| F{"Penerima"}
    F -->|Jabatan berdaftar| G["Terus ke jabatan penerima<br/>(bahagian 5)"]
    F -->|Pihak luar| H["Dihantar di luar sistem;<br/>tarikh dan cara direkod"]
    G --> I["<b>Penyedia atau Admin</b><br/>Arkibkan surat"]
    H --> I
    I --> J(["Diarkibkan"])
```

1. **Penyedia** membuat draf, memuat naik PDF dan memilih penerima: jabatan berdaftar, pihak luar, atau kedua-duanya.
2. **Penyedia** menghantar draf untuk kelulusan. Selagi Ketua belum membuat keputusan, penyedia boleh menariknya balik.
3. **Ketua** meluluskan, atau memulangkannya dengan catatan. **Semua surat keluar perlu diluluskan.** Nombor surat dijana semasa kelulusan.
4. **Penyedia atau Admin** menghantar surat. Salinan bertandatangan boleh dimuat naik pada masa ini.
5. **Penyedia atau Admin** mengarkibkan surat.

## 5. Surat dan balasan antara jabatan

Contoh: Jabatan A menghantar surat kepada Jabatan B, dan Jabatan B membalas.

```mermaid
sequenceDiagram
    participant A as Jabatan A
    participant S as eRisalah
    participant B as Admin Jabatan B
    participant K as Ketua dan Pegawai B
    A->>S: Hantar surat yang telah diluluskan
    S->>B: Surat muncul dalam "Untuk diterima"
    alt Surat betul
        B->>S: Terima surat, nombor Jabatan B dijana
        S-->>A: Status: Diterima
        S->>K: Aliran surat masuk biasa (bahagian 3)
        K->>S: Sediakan balasan, diluluskan oleh Ketua B
        S->>A: Balasan sampai, dipautkan kepada surat asal
    else Tersilap jabatan
        B->>S: Tolak surat dengan sebab
        S-->>A: Status: Ditolak, bersama sebab
    end
```

- Balasan ialah surat keluar biasa, jadi ia juga perlu diluluskan oleh Ketua (bahagian 4).
- Balasan disediakan oleh Admin, atau pegawai yang ditugaskan untuk surat itu.
- Jabatan A hanya melihat status penghantaran. Arahan, catatan dan nama pegawai Jabatan B tidak dipaparkan.
- Menghantar balasan tidak menutup tugasan. Pegawai masih perlu memilih Selesai.

## 6. Keadaan khas

| Keadaan | Siapa | Apa yang berlaku |
|---|---|---|
| Tersilap daftar surat masuk | Admin | Batalkan dengan sebab, sebelum Ketua mengagihkan surat. Rekod kekal; nombornya boleh digunakan semula |
| Draf surat keluar tidak diperlukan | Penyedia atau Admin | Batalkan dengan sebab, semasa Draf atau Dipulangkan |
| Tersilap agih | Ketua | Tarik balik tugasan, selagi belum ada pegawai bertindak |
| Pegawai bercuti, berpindah atau tidak aktif | Ketua | Tukar pegawai. Catatan dan dokumen diambil alih oleh pegawai baharu |
| Bahagian tersilap ditanda Selesai | Ketua | Buka semula dengan sebab, sebelum surat diarkibkan |
| Kesilapan ditemui selepas surat keluar diluluskan | Ketua | Batalkan kelulusan, sebelum surat dihantar. Nombor surat dikekalkan |
| Kesilapan ditemui selepas surat keluar dihantar | Penyedia | Sediakan surat baharu. Surat yang telah dihantar tidak boleh diubah |
| Ketua tiada | Ketua, atau Super Admin | Lantik pegawai sebagai pemangku Ketua untuk tempoh tertentu |
| Pemangku menyediakan surat keluar sendiri | Ketua | Pemangku tidak boleh meluluskan surat sendiri, jadi surat itu menunggu Ketua |
| Surat kertas perlu dikaitkan dengan rekod | Sesiapa yang boleh membuka surat | Cetak label QR dan lekatkan pada surat. Imbasan membuka rekod selepas log masuk |
| Tarikh akhir hampir atau sudah lewat | Sistem | Peringatan kepada pegawai 3 hari dan 1 hari sebelumnya, dan selepas lewat. Ketua juga diberitahu tentang surat yang lewat |

Surat tidak pernah dipadam.

## 7. Siapa bertindak seterusnya

### Surat masuk

| Status | Menunggu | Tindakan seterusnya |
|---|---|---|
| Baharu | Ketua | Buka surat |
| Dalam semakan | Ketua | Agihkan atau pulangkan |
| Dipulangkan | Admin | Betulkan dan hantar semula, atau batalkan |
| Telah diagihkan | Pegawai | Mula bertindak |
| Dalam tindakan | Pegawai | Selesaikan bahagian masing-masing |
| Menunggu jawapan | Pihak luar | Pegawai mengemas kini status selepas jawapan diterima |
| Selesai | Admin | Arkibkan |
| Diarkibkan, Dibatalkan | - | Tiada |

### Surat keluar

| Status | Menunggu | Tindakan seterusnya |
|---|---|---|
| Draf | Penyedia | Hantar untuk kelulusan, atau batalkan |
| Menunggu kelulusan | Ketua | Luluskan atau pulangkan |
| Dipulangkan | Penyedia | Betulkan dan hantar semula, atau batalkan |
| Diluluskan | Penyedia atau Admin | Hantar surat |
| Dihantar | Penyedia atau Admin | Arkibkan |
| Diarkibkan, Dibatalkan | - | Tiada |

### Penghantaran kepada jabatan lain

| Status | Menunggu | Tindakan seterusnya |
|---|---|---|
| Belum diterima | Admin jabatan penerima | Terima atau tolak |
| Diterima | Jabatan penerima | Aliran surat masuk biasa |
| Ditolak | Penyedia | Semak sebab; sediakan surat baharu jika perlu |
| Selesai | - | Tiada |
