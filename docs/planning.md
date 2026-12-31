# Pelan pembangunan eRisalah

**Status semasa:** Fasa 5. Surat masuk, surat keluar dan penghantaran dan balasan antara jabatan, dan tetapan siap di localhost; notifikasi, carian, laporan, eksport, sandaran dan label QR juga siap; seterusnya e-mel.

Peraturan pembangunan: [README.md](../README.md). Keperluan sistem: [requirements.md](requirements.md).

Fasa dibuat mengikut urutan. Fasa seterusnya bermula selepas fasa semasa disemak dan dipersetujui.

## Fasa 0: Peraturan
- [x] Cipta `README.md`
- [x] Semak dan sahkan peraturan

## Fasa 1: Pemasangan
- [x] Pasang PHP 8.4, MySQL 8.0.46 dan Composer secara berasingan daripada XAMPP
- [x] Semak versi PHP di Live (8.4.25)
- [x] Semak versi pangkalan data di Live (MySQL 8.0.46)
- [ ] Semak sambungan PHP (termasuk `zip` untuk eksport Excel) dan pelayan web di Live
- [x] Pasang CodeIgniter 4.7.7 dalam folder `erisalah`
- [x] Cipta pangkalan data `erisalah_db`
- [x] Sediakan Git, `.gitignore` dan sambungan ke repo GitHub
- [x] Sediakan `.env` (URL, pangkalan data, mod pembangunan)
- [x] Pastikan halaman utama dan sambungan pangkalan data berfungsi

## Fasa 2: Template
- [x] Terima contoh template
- [x] Kenal pasti warna, fon, susun atur dan komponen
- [x] Bina layout utama dan partials
- [x] Bina halaman contoh: papan pemuka, senarai, borang, butiran, log masuk
- [x] Semak pada telefon dan komputer
- [ ] Pengesahan template oleh pemilik sistem

## Fasa 3: Keperluan dan reka bentuk data
- [x] Senaraikan modul dan peranan pengguna
- [x] Reka jadual dan hubungan (cadangan)
- [ ] Pengesahan reka bentuk oleh pemilik sistem
- [x] Tulis migration dan seeder untuk jabatan, pengguna dan audit
- [x] Tulis migration untuk jadual surat, lampiran dan nombor siri
- [x] Tulis migration untuk tugasan dan sejarah surat
- [x] Tulis migration untuk catatan dan dokumen pegawai
- [x] Tulis migration untuk penerima surat keluar
- [x] Tulis migration untuk notifikasi

## Fasa 4: Log masuk dan kawalan akses
- [x] Log masuk dan log keluar
- [x] Filter log masuk dan peranan
- [x] Pengurusan jabatan dan pengguna
- [x] Admin Jabatan mengurus Pegawai dan Pemerhati jabatannya (RBM-026)

## Fasa 5: Modul utama
Bina satu modul pada satu masa, mengikut [langkah membina modul](../README.md#4-langkah-membina-setiap-modul).

- [x] Pendaftaran surat masuk, PDF, nombor pendaftaran dan audit
- [x] Kemas kini, batal dan guna semula nombor surat masuk (RBM-024)
- [x] Semakan, pemulangan dan pengagihan oleh Ketua Jabatan (RBM-024)
- [x] Tindakan pegawai, tanda lewat dan arkib (RBM-028)
- [x] Buka semula tugasan oleh Ketua Jabatan (RBM-030)
- [x] Surat keluar, kelulusan dan had kemas kini (RBM-031)
- [x] Penghantaran, penerimaan dan penolakan antara jabatan (RBM-032)
- [x] Tetapan jabatan: format nombor, nombor seterusnya, tempoh tindakan, dan ubah nombor surat (RBM-033)
- [x] Tetapan sistem untuk Super Admin (RBM-034)
- [x] Penugasan oleh pegawai kepada pegawai lain atau pemerhati, dan catatan pemerhati (RBM-035)
- [x] Balasan yang dipautkan kepada surat asal (RBM-036)
- [x] Notifikasi dan peringatan dalam sistem (RBM-037)
- [x] Pemerhati hanya memberi remark, tanpa mengubah status (RBM-038)
- [x] Tukar pegawai bagi tugasan yang belum selesai (RBM-039)
- [x] PDF dipaparkan dalam tetingkap di halaman yang sama (RBM-040)
- [x] Carian penuh, laporan dan eksport ke Excel (RBM-041)
- [x] Pemangku Ketua semasa Ketua tiada (RBM-042)
- [x] Dokumen aliran proses mengikut peranan (RBM-043)
- [x] Sandaran, semakan dan pemulihan pangkalan data dan fail (RBM-044)
- [x] Label dengan kod QR untuk surat kertas (RBM-045)
- [x] Susun atur dua lajur dan borang lebar penuh pada semua menu (RBM-047)
- [ ] E-mel peringatan

## Fasa 6: Ujian dan pelancaran
- [x] Uji setiap halaman dan tindakan bagi semua peranan, dan semakan keselamatan (RBM-046)
- [ ] Lengkapkan senarai semak deploy di Live dalam [keselamatan 2.6](../README.md#26-keselamatan)
- [ ] Jadualkan sandaran harian dan semakan mingguan di Live, dan salin ke komputer lain
- [ ] Tetapkan alamat web Live yang muktamad sebelum label QR sebenar dicetak
- [ ] Terima arahan rasmi rclone daripada pemilik sistem
- [ ] Dapatkan kebenaran (**YA**) dan deploy ke `10.0.20.105` mengikut [README 2.8](../README.md#28-aliran-kerja-perubahan-wajib)

## Menunggu daripada pemilik sistem

- Pengesahan template
- Format nombor sebenar setiap jabatan, untuk diisi dalam menu Settings
- Senarai jabatan sebenar
- Semakan Live: sambungan PHP, Apache atau Nginx, dan had muat naik PHP
- Arahan rasmi rclone, selepas sistem siap di localhost
