# Keperluan dan reka bentuk eRisalah

Ringkasan aliran mengikut peranan, dengan gambar rajah: [process-flow.md](process-flow.md). Kemas kini kedua-duanya apabila aliran berubah.

**Status:** cadangan, menunggu pengesahan pemilik sistem. Bahagian yang ditanda *(cadangan)* belum disahkan.

Sumber: dokumen keperluan pemilik sistem (5 muka surat) dan keputusan pada 2026-12-31.

## 1. Keputusan yang disahkan

| Perkara | Keputusan |
|---|---|
| Nama sistem | eRisalah |
| Skop | Surat masuk dan surat keluar dibina sekali |
| Pendaftaran surat masuk | Admin Jabatan sahaja; Super Admin tidak mendaftar surat |
| Pemilihan penerima tugasan | Ketua Jabatan memilih pegawai; pegawai boleh menugaskan pegawai lain atau pemerhati jabatannya (bahagian 3.3) |
| Penerima tugasan | Boleh lebih daripada seorang; status dijejak bagi setiap penerima |
| Tahap kerahsiaan | Biasa dan Sulit |
| Log masuk | Akaun khas eRisalah. Super Admin mencipta semua akaun; Admin Jabatan mencipta Pegawai dan Pemerhati jabatannya sahaja |
| Notifikasi | Dalam sistem dahulu, e-mel kemudian |
| Pengguna | Seorang pengguna untuk satu jabatan sahaja |
| Jabatan | Sedia untuk semua jabatan; jabatan mesti didaftarkan dahulu |
| Antara jabatan | Jabatan berdaftar boleh berkomunikasi melalui sistem |
| Surat keluar | Perlu kelulusan Ketua Jabatan sebelum dihantar |
| Unit | Tiada unit di bawah jabatan |
| Surat Sulit | Super Admin tidak boleh membukanya |
| Kemas kini surat | Dibenarkan sehingga Ketua Jabatan membuat keputusan (bahagian 3.1) |
| Guna semula nombor | Nombor surat yang dibatalkan boleh dipilih semula, tidak automatik (bahagian 3.2) |
| Format nombor | Setiap jabatan menetapkan formatnya sendiri (bahagian 3.4). Format asal: `JTM/IN/2026/0001` dan `JTM/OUT/2026/0001` |
| ID log masuk | ID pengguna, bukan e-mel; e-mel adalah pilihan |
| Bahasa | Dwibahasa: English dan Bahasa Melayu |
| Pangkalan data | `erisalah_db` |

## 2. Peranan

| Peranan | Kod | Kebenaran |
|---|---|---|
| Super Admin | `super_admin` | Urus jabatan, pengguna dan tetapan. Tidak membuka kandungan surat Sulit |
| Admin Jabatan | `department_admin` | Urus Pegawai dan Pemerhati jabatannya; akaun Ketua dan Admin di bawah Super Admin sahaja. Daftar surat, terima surat antara jabatan, arkib rekod jabatan |
| Ketua Jabatan | `department_head` | Semak, agih, luluskan surat keluar, pantau |
| Pegawai | `officer` | Ambil tindakan ke atas surat yang ditugaskan, tugaskan pula kepada pegawai lain atau pemerhati, sediakan draf surat keluar |
| Viewer | `viewer` | Lihat surat Biasa jabatannya. Bagi surat yang ditugaskan kepadanya, termasuk Sulit: tulis remark dan lampirkan PDF sahaja. Tidak boleh mengubah status tindakan atau menugaskan orang lain |

- Lebih daripada seorang boleh memegang peranan Ketua Jabatan dalam satu jabatan. Untuk ketiadaan sementara, pemangku Ketua dilantik (bahagian 2.1).
- Setiap jabatan hanya melihat rekodnya sendiri. Semakan ini dibuat di pelayan bagi setiap permintaan.
- Surat Sulit hanya dilihat oleh pendaftar, Ketua Jabatan dan mereka yang ditugaskan.
- Jabatan boleh menerima surat hanya jika ia aktif dan mempunyai sekurang-kurangnya seorang Admin dan seorang Ketua Jabatan *(cadangan)*.

### 2.1 Pemangku Ketua

- Ketua Jabatan melantik seorang pegawai aktif jabatannya dengan hari pertama dan hari terakhir, maksimum satu tahun. Super Admin boleh melantik bagi mana-mana jabatan. Admin Jabatan dan pemangku tidak boleh melantik.
- Hanya seorang boleh memangku pada satu masa. Kuasa bermula dan tamat secara automatik, dan boleh ditamatkan awal.
- Pemangku menggunakan akaunnya sendiri dan mempunyai kuasa Ketua, termasuk surat Sulit, laporan dan notifikasi Ketua. Tugasnya sebagai pegawai kekal. Ketua masih boleh bertindak.
- Akaun pegawai yang sedang atau akan memangku hanya boleh diurus oleh Super Admin. Admin Jabatan tidak boleh mengubahnya atau menetapkan semula kata laluannya sehingga pelantikan tamat, kerana akaun itu boleh membuka surat Sulit.
- Pemangku tidak boleh meluluskan, memulangkan atau membatalkan kelulusan surat keluar yang disediakannya sendiri.
- Selepas tamat, akses kepada surat Sulit kembali seperti biasa. Kuasa juga terhenti jika akaun dinyahaktifkan, bertukar peranan atau berpindah jabatan.
- Tindakan sebagai pemangku ditanda dalam sejarah surat. Pelantikan dan penamatan direkod dalam `audit_logs`.

## 3. Aliran surat masuk

1. Admin mendaftar surat dan memuat naik PDF. Nombor pendaftaran dijana, contohnya `JTM/IN/2026/0001`.
2. Ketua Jabatan menerima notifikasi dan menyemak surat.
3. Ketua Jabatan memilih pegawai, memberi arahan dan menetapkan tarikh akhir, atau memulangkan surat kepada Admin dengan catatan.
4. Pegawai mengambil tindakan sendiri, atau menugaskan pegawai lain atau pemerhati. Setiap penerima menulis catatan dan memuat naik dokumen.
5. Surat selesai apabila semua pegawai yang ditugaskan selesai.
6. Admin mengarkibkan surat. Rekod surat tidak dipadam.

| Status | Kod | Maksud |
|---|---|---|
| New | `new` | Didaftarkan, belum dibuka oleh Ketua Jabatan |
| Under review | `under_review` | Sedang disemak oleh Ketua Jabatan |
| Returned | `returned` | Dipulangkan kepada Admin untuk dibetulkan |
| Distributed | `distributed` | Telah diserahkan kepada pegawai |
| In progress | `in_progress` | Pegawai sedang mengambil tindakan |
| Awaiting reply | `awaiting_reply` | Menunggu jawapan pihak luar |
| Completed | `completed` | Semua tindakan selesai |
| Archived | `archived` | Disimpan sebagai arkib |
| Cancelled | `cancelled` | Tersilap daftar; rekod dan sebab disimpan |

"Overdue" dikira daripada tarikh akhir dan tidak disimpan sebagai status.

### 3.1 Had kemas kini

| Status | Boleh kemas kini | Oleh siapa |
|---|---|---|
| New, Under review | Ya. Ketua melihat tanda jika surat berubah semasa semakan | Admin Jabatan |
| Returned | Ya. Simpan akan menghantar semula kepada Ketua | Admin Jabatan |
| Distributed | Tidak. Ketua boleh tarik balik jika belum ada pegawai bertindak | - |
| In progress dan seterusnya, Cancelled | Tidak | - |

- Jabatan pemilik dan nama pendaftar tidak boleh diubah. Nombor turutan boleh diubah dengan sebab (bahagian 3.4).
- PDF boleh diganti; PDF lama disimpan dan hanya dilihat oleh Admin dan Ketua Jabatan.
- Admin boleh menukar Biasa kepada Sulit. Hanya Ketua Jabatan boleh menukar Sulit kepada Biasa.
- PDF dibuka dalam tetingkap di atas halaman yang sama, dengan pilihan untuk membukanya di tab baharu. Pada telefon, atau pelayar tanpa pemapar PDF, pautan dibuka terus.
- Setiap perubahan direkod dengan nama, masa, nilai lama dan nilai baharu.
- Borang yang dibuka sebelum surat berubah akan ditolak, dan pengguna diminta menyemak semula.

### 3.2 Batal dan guna semula nombor

- Surat tidak dipadam. Admin membatalkannya bersama sebab, semasa ia masih boleh dikemas kini.
- Nombornya boleh dipilih semula semasa mendaftar surat lain dalam jabatan, jenis dan siri yang sama.
- Hanya satu surat aktif boleh memegang sesuatu nombor. Pangkalan data menguatkuasakannya.
- Surat baharu dipautkan kepada surat yang dibatalkan.

### 3.3 Tugasan, tindakan dan arkib

Penugasan oleh pegawai:

- Pegawai yang memegang surat boleh menugaskan pegawai atau pemerhati aktif jabatannya, dengan arahan dan tarikh akhir. Penerima yang sudah memegang surat itu tidak boleh dipilih lagi.
- Tarikh akhir tidak boleh melebihi tarikh akhir pegawai itu sendiri. Jika tarikhnya sudah lepas, hanya hari ini boleh dipilih.
- Pegawai asal kekal bertanggungjawab. Bahagiannya bertukar kepada In progress, dan hanya boleh ditanda Completed selepas semua pegawai yang ditugaskannya selesai. Pemerhati tidak perlu ditunggu.
- Pemerhati menulis remark, dengan PDF jika perlu, seberapa kali selagi bahagian pegawai yang menugaskannya masih dibuka. Remark tidak mengubah status surat atau tindakan.
- Pegawai kedua boleh menugaskan orang lain pula. Pemerhati tidak boleh.
- Pegawai boleh menarik balik tugasan yang diberinya selagi penerima belum bertindak.
- Rantaian tugasan dipaparkan kepada Admin, Ketua Jabatan dan semua yang ditugaskan.
- Apabila Ketua membuka semula bahagian seorang pegawai, bahagian pegawai di atasnya turut dibuka semula.

Pertukaran pegawai:

- Ketua Jabatan boleh menukar pegawai bagi bahagian yang belum selesai, dengan sebab dan tarikh akhir. Contohnya apabila pegawai bercuti, berpindah atau akaunnya dinyahaktifkan.
- Status, catatan, dokumen dan tugasan di bawah bahagian itu kekal dan diambil alih oleh pegawai baharu. Pegawai lama tidak lagi memegang surat itu.
- Pegawai baharu mesti aktif dalam jabatan yang sama. Pegawai yang sudah memegang surat itu hanya boleh dipilih jika tugasannya berada di bawah bahagian yang ditukar; kedua-dua bahagian kemudian digabungkan.
- Tarikh akhir bahagian yang diberi oleh pegawai lain tidak boleh melebihi tarikh akhir pegawai tersebut.
- Bahagian pegawai yang tidak lagi aktif, bertukar peranan atau berpindah jabatan ditanda, dan Ketua diberitahu.

Laporan dan arkib:

- Setiap pegawai yang ditugaskan melaporkan bahagiannya sendiri: In progress, Awaiting reply atau Completed. Catatan wajib; satu PDF boleh dilampirkan.
- Status surat mengikut semua pegawai yang ditugaskan: Completed jika semuanya selesai; Awaiting reply jika semua yang belum selesai sedang menunggu jawapan; selain itu In progress.
- Selepas memilih Completed, penerima tidak boleh melapor lagi, kecuali Ketua Jabatan membuka semula bahagiannya.
- Ketua Jabatan boleh membuka semula bahagian seorang penerima dengan sebab, selagi surat belum diarkibkan dan penerima itu masih aktif dalam jabatan. Surat kembali kepada In progress; tarikh akhir tidak berubah.
- Catatan dan dokumen tindakan hanya dilihat oleh Admin, Ketua Jabatan dan mereka yang ditugaskan.
- Surat ditanda Overdue apabila tarikh akhir telah lepas dan masih ada penerima yang belum selesai.
- Hanya Admin Jabatan boleh mengarkibkan surat, dan hanya selepas ia Completed.

### 3.4 Tetapan jabatan dan nombor surat

Admin Jabatan mengurus tetapan jabatannya sendiri melalui menu Settings.

| Tetapan | Asal | Catatan |
|---|---|---|
| Format no. pendaftaran surat masuk | `{DEPT}/IN/{YEAR}/{NO}` | Mesti ada `{NO}` sekali sahaja |
| Format no. pendaftaran surat keluar | `{DEPT}/OUT/{YEAR}/{NO}` | Mesti berbeza daripada format surat masuk |
| Format no. rujukan surat keluar | Kosong | Jika diisi, no. rujukan dicadangkan dalam draf dan boleh diubah |
| Bilangan digit | 4 | 3 hingga 6; tidak digunakan untuk no. rujukan |
| Mula semula setiap tahun | Ya | Jika ya, format no. pendaftaran mesti ada `{YEAR}` |
| Nombor seterusnya | Automatik | Boleh diubah untuk menyambung buku daftar terdahulu |
| Tempoh tindakan biasa | 7 hari | Tarikh akhir yang dicadangkan kepada Ketua Jabatan |

- Tetapan baharu digunakan untuk surat baharu sahaja. Setiap perubahan direkod dalam `audit_logs`.
- Nombor turutan pada satu surat boleh diubah dengan sebab: surat masuk oleh Admin Jabatan sehingga Ketua membuat keputusan; surat keluar oleh Admin atau Ketua Jabatan selepas diluluskan dan sebelum dihantar.
- Nombor yang sudah digunakan ditolak, termasuk nombor surat yang dibatalkan. Nombor yang melangkau siri memerlukan pengesahan.
- Nombor automatik menyambung daripada nombor tertinggi.

### 3.5 Tetapan sistem

Super Admin mengurus tetapan seluruh sistem melalui menu Settings.

| Tetapan | Asal | Catatan |
|---|---|---|
| Nama organisasi | Kosong | Dipaparkan pada halaman log masuk dan di bawah setiap halaman |
| Logo | Ikon eRisalah | PNG atau JPG, maksimum 1 MB; SVG tidak diterima atas sebab keselamatan |
| Bahasa asal | English | Untuk pengguna yang belum memilih bahasa |
| Saiz maksimum PDF | 20 MB | Tidak boleh melebihi had `upload_max_filesize` dan `post_max_size` pelayan |
| Tetapan untuk jabatan baharu | Seperti bahagian 3.4 | Disalin semasa jabatan didaftarkan; jabatan sedia ada tidak berubah |

Setiap perubahan direkod dalam `audit_logs`.

## 4. Aliran surat keluar

1. Admin Jabatan atau Pegawai menyediakan draf, memuat naik PDF dan memilih penerima: jabatan berdaftar, pihak luar, atau kedua-duanya.
2. Penyedia menghantar draf untuk kelulusan.
3. Ketua Jabatan meluluskan, atau memulangkan draf dengan catatan.
4. Nombor surat keluar dijana semasa kelulusan, contohnya `JTM/OUT/2026/0001`.
5. Penyedia atau Admin merekod tarikh dan cara penghantaran. Salinan bertandatangan boleh dimuat naik pada masa ini.
6. Surat yang telah dihantar diarkibkan.

Jabatan berdaftar menerima surat terus melalui sistem (bahagian 5). Tarikh dan cara penghantaran hanya diisi jika ada penerima di luar sistem.

| Status | Kod | Boleh kemas kini | Tindakan seterusnya |
|---|---|---|---|
| Draft | `draft` | Ya | Hantar untuk kelulusan, atau batal |
| Pending approval | `pending_approval` | Tidak | Ketua meluluskan atau memulangkan; penyedia boleh menarik balik |
| Returned | `returned` | Ya | Betulkan dan hantar semula, atau batal |
| Approved | `approved` | Tidak | Rekod penghantaran; Ketua boleh membatalkan kelulusan |
| Sent | `sent` | Tidak | Arkib. Pembetulan dibuat melalui surat baharu |
| Archived | `archived` | Tidak | - |
| Cancelled | `cancelled` | Tidak | Nombornya, jika ada, boleh digunakan semula |

### 4.1 Peraturan surat keluar

- Surat diurus oleh penyedianya atau Admin Jabatan. Hanya penyedia boleh menarik balik surat yang menunggu kelulusan.
- Jika kelulusan dibatalkan, surat mengekalkan nombornya untuk kelulusan seterusnya.
- Nombor surat keluar yang dibatalkan boleh dipilih oleh Ketua Jabatan semasa meluluskan surat lain dalam tahun yang sama.
- Tarikh hantar mesti antara tarikh kelulusan dan hari ini.
- Sebelum diluluskan, surat Biasa hanya dilihat oleh penyedia, Admin dan Ketua Jabatan. Selepas itu semua pengguna jabatan boleh melihatnya.
- Surat Sulit hanya dilihat oleh penyedia dan Ketua Jabatan.
- PDF yang diganti disimpan dan hanya dilihat oleh penyedia, Admin dan Ketua Jabatan.
- Hanya jabatan yang aktif serta mempunyai Admin dan Ketua Jabatan boleh dipilih sebagai penerima.

## 5. Komunikasi antara jabatan

1. Jabatan A menghantar surat keluar kepada Jabatan B.
2. Surat muncul dalam kotak "To receive" Admin Jabatan B, bersama PDF. Tiada imbasan atau kemasukan data semula.
3. Admin Jabatan B menerima surat. Sistem mencipta rekod surat masuk milik Jabatan B dengan nombor pendaftarannya sendiri. Admin juga boleh menolak surat yang tersilap jabatan, dengan sebab.
4. Surat itu mengikut aliran surat masuk biasa dalam Jabatan B.
5. Jabatan B membalas dengan surat keluar yang dipautkan kepada surat asal, jadi kedua-dua jabatan melihat rantaian surat dan balasan (bahagian 5.1).

Had maklumat:

- Jabatan A hanya melihat status penghantaran: Not received yet, Received, Rejected (dengan sebab) atau Completed. Arahan, catatan dan nama pegawai Jabatan B tidak dipaparkan.
- Tahap Sulit dibawa bersama surat dan tidak boleh diturunkan oleh jabatan penerima.
- Sebelum diterima, surat Sulit boleh dibuka oleh semua Admin jabatan penerima. Selepas itu peraturan surat masuk biasa digunakan.
- Jabatan B menyimpan salinan PDF sendiri. No. rujukan, tarikh surat, pengirim, perkara dan PDF tidak boleh diubah; kategori, keutamaan dan tarikh terima boleh.
- Surat tidak boleh dihantar jika jabatan penerima tidak lagi aktif atau tiada Admin dan Ketua Jabatan.
- Komunikasi dibuat melalui surat rasmi dan balasan, bukan ruang sembang, supaya setiap urusan mempunyai rekod.

### 5.1 Balasan

- Balasan disediakan oleh Admin Jabatan atau pegawai yang ditugaskan, selepas surat diagihkan dan sebelum ia diarkibkan.
- Perkara, keutamaan, kerahsiaan dan penerima diisi daripada surat asal dan boleh diubah. Balasan kepada surat Sulit mesti Sulit.
- Balasan mengikut aliran surat keluar biasa, termasuk kelulusan Ketua Jabatan.
- Apabila jabatan asal menerima balasan, ia dipautkan secara automatik kepada surat yang dihantarnya dahulu. Balasan seterusnya menyambung rantaian yang sama.
- Setiap jabatan melihat rantaian melalui suratnya sendiri. Surat yang tidak boleh dibuka oleh pengguna tidak dipaparkan.
- Balasan tidak mengubah status tugasan; penerima tugasan menandakan bahagiannya sendiri.
- Surat masuk daripada pihak luar juga boleh dibalas. Surat luar yang didaftarkan sebagai jawapan kepada surat keluar belum boleh dipautkan.

### 5.2 Notifikasi

Loceng memaparkan bilangan notifikasi yang belum dibaca. Bilangan dikemas kini apabila halaman dibuka.

| Penerima | Diberitahu apabila |
|---|---|
| Ketua Jabatan | Surat masuk menunggu semakan; surat keluar menunggu kelulusan; tindakan surat jabatan lewat; pegawai tidak lagi boleh bertindak; semua tindakan selesai |
| Admin Jabatan | Surat dipulangkan; surat daripada jabatan lain menunggu diterima; surat ditolak oleh jabatan penerima; semua tindakan selesai |
| Pegawai dan pemerhati | Surat ditugaskan; bahagian pegawai dibuka semula atau diserahkan kepada orang lain; tugasan hampir tarikh akhir atau lewat |
| Pegawai yang menugaskan | Pegawai yang ditugaskannya selesai; pemerhati memberi remark |
| Penyedia surat keluar | Surat diluluskan, dipulangkan atau ditolak; balasan sampai |

- Peringatan bermula 3 hari dan 1 hari sebelum tarikh akhir, dan selepas ia lewat. Ia disemak sekali sehari apabila pengguna membuka sistem, jadi tiada tugas berjadual diperlukan.
- Hanya mereka yang boleh membuka surat itu diberitahu. Perkara surat Sulit tidak dipaparkan dalam notifikasi.
- Orang yang membuat tindakan tidak diberitahu tentang tindakannya sendiri.
- Membuka surat menandakan notifikasinya sudah dibaca. Jika tugas sudah diselesaikan oleh orang lain, notifikasinya turut ditanda dibaca.
- Notifikasi dipadam apabila tugasan ditarik balik.

### 5.3 Carian, laporan dan eksport

- Senarai surat ditapis mengikut carian, status, julat tarikh, kategori dan keutamaan. Surat masuk juga boleh ditapis mengikut surat yang lewat. Julat tarikh menggunakan tarikh terima bagi surat masuk dan tarikh surat bagi surat keluar.
- Admin dan Ketua Jabatan boleh menapis mengikut orang yang ditugaskan atau penyedia. Pegawai dan pemerhati hanya boleh menapis surat mereka sendiri, kerana mereka tidak melihat tugasan orang lain. Super Admin menapis mengikut jabatan.
- Senarai boleh dieksport ke Excel (`.xlsx`) dengan tapisan yang sama, maksimum 5,000 surat setiap fail. Nama pegawai hanya disertakan untuk Admin dan Ketua Jabatan.
- Laporan disediakan untuk Admin Jabatan, Ketua Jabatan dan Super Admin: bilangan surat mengikut bulan dan status bagi satu tahun, dan surat yang lewat sekarang bersama orang yang ditunggu. Laporan juga boleh dieksport.
- Senarai, laporan dan eksport hanya mengandungi surat yang boleh dibuka oleh pengguna itu. Oleh itu jumlah Admin tidak termasuk surat Sulit yang tidak didaftarkannya.
- Setiap eksport direkod dalam `audit_logs` dengan bilangan surat. Teks dalam fail tidak boleh berjalan sebagai formula.

### 5.4 Sandaran

- Pangkalan data, PDF dan logo disandarkan bersama melalui satu arahan. 30 salinan pangkalan data terkini disimpan.
- Sandaran disemak dengan memuatkannya ke dalam pangkalan data sementara dan membandingkan setiap PDF dengan `sha256` asalnya.
- Pemulihan memerlukan nama pangkalan data sebagai pengesahan, dan keadaan semasa disandarkan dahulu.
- Arahan hanya boleh dijalankan pada pelayan, bukan melalui laman web. Cara guna: [README, bahagian Sandaran](../README.md#sandaran).

### 5.5 Label QR

- Setiap surat yang mempunyai nombor pendaftaran, kecuali yang dibatalkan, mempunyai label untuk dicetak dan dilekatkan pada surat kertas. Sesiapa yang boleh membuka surat boleh mencetak labelnya.
- Label memaparkan nombor pendaftaran, kod jabatan dan tarikh sahaja. Perkara dan pengirim tidak dicetak.
- Selepas diimbas, pengguna perlu log masuk dan terus dibawa ke surat itu. Kod tidak memberi akses tambahan; kod yang tidak sah dan surat yang tidak boleh dilihat mendapat jawapan yang sama.
- Jika label surat keluar diimbas oleh jabatan penerima, salinan surat masuk jabatan itu dibuka. Sebelum surat diterima, Admin Jabatan penerima dibawa ke halaman penerimaan.
- Pautan mengandungi alamat web sistem (`app.baseURL`). Label yang telah dicetak tidak berfungsi jika alamat itu ditukar.

## 6. Medan surat masuk

| Medan | Lajur | Wajib |
|---|---|---|
| No. pendaftaran (dijana) | `registration_no` | Ya |
| No. rujukan surat | `reference_no` | Ya |
| Tarikh surat | `letter_date` | Ya |
| Tarikh penerimaan | `received_date` | Ya |
| Daripada | `sender_name` atau `sender_department_id` | Ya |
| Perkara | `subject` | Ya |
| Kategori: Information, Action, Invitation, Complaint, Other | `category` | Ya |
| Keutamaan: Normal, Urgent, Immediate | `priority` | Ya |
| Kerahsiaan: Normal, Confidential | `confidentiality` | Ya |
| Lampiran PDF, maksimum 20 MB atau had dalam tetapan sistem | jadual `attachments` | Ya |

Pegawai, arahan dan tarikh akhir diisi oleh Ketua Jabatan semasa pengagihan.

## 7. Jadual pangkalan data *(cadangan)*

| Jadual | Kegunaan | Lajur utama |
|---|---|---|
| `departments` | Jabatan berdaftar | `code` (unik), `name`, `is_active` |
| `users` | Akaun pengguna | `department_id`, `name`, `username` (unik), `email` (unik, pilihan), `password_hash`, `role`, `is_active`, `must_change_password`, `locale` |
| `system_settings` | Tetapan sistem, satu baris | `organization_name`, `logo_file`, `default_locale`, `max_file_mb` dan tetapan untuk jabatan baharu |
| `department_settings` | Tetapan setiap jabatan | `department_id`, `incoming_format`, `outgoing_format`, `reference_format`, `number_digits`, `restart_yearly`, `due_days` |
| `letters` | Surat masuk dan keluar, dimiliki oleh satu jabatan | `department_id`, `direction`, `registration_no`, `running_no`, `number_base`, `number_year`, medan bahagian 6, `sent_date`, `sent_method`, `status`, `version`, `cancel_reason`, `replaces_letter_id`, `reply_to_letter_id`, `created_by`, `reviewed_by`, `public_token` |
| `acting_heads` | Pelantikan pemangku Ketua | `department_id`, `user_id`, `starts_on`, `ends_on`, `appointed_by`, `ended_at`, `ended_by` |
| `letter_recipients` | Penerima surat keluar | `letter_id`, `department_id` atau `external_name`, `status`, `incoming_letter_id`, `reject_reason`, `handled_by`, `handled_at` |
| `letter_assignments` | Tugasan setiap pegawai atau pemerhati | `letter_id`, `parent_id` (tugasan pegawai yang memberinya; kosong jika daripada Ketua), `officer_id` (penerima), `assigned_by`, `instruction`, `due_date`, `status`, `completed_at` |
| `letter_history` | Sejarah perubahan surat | `letter_id`, `user_id`, `action`, `acting`, `note`, `changes` |
| `assignment_updates` | Catatan dan perubahan status | `assignment_id`, `user_id`, `note`, `status` |
| `attachments` | Maklumat fail | `letter_id`, `assignment_update_id`, `original_name`, `stored_name`, `size`, `sha256`, `uploaded_by`, `replaced_at` |
| `notifications` | Notifikasi dalam sistem | `user_id`, `department_id`, `letter_id`, `type`, `path`, `due_date`, `read_at` |
| `audit_logs` | Sejarah: daftar, lihat, agih, kemas kini, muat turun | `user_id`, `department_id`, `action`, `subject_type`, `subject_id`, `details`, `ip_address` |
| `number_sequences` | Nombor siri setiap jabatan, jenis dan tahun; tahun 0 untuk siri yang tidak bermula semula | `department_id`, `direction`, `year`, `last_number` |

- Setiap jabatan mempunyai rekod surat sendiri, jadi satu surat antara jabatan menjadi satu rekod keluar dan satu rekod masuk yang dipautkan melalui `letter_recipients`.
- Nombor dijana dalam transaksi supaya dua pendaftaran serentak tidak mendapat nombor yang sama.
- PDF disimpan dalam `writable/uploads/` dan hanya dihantar selepas semakan kebenaran.
- Kod QR mengandungi pautan dengan `public_token` rawak, yang dijana apabila label pertama kali dibuka. Pautan itu tetap memerlukan log masuk.

## 8. Urutan pembinaan

1. Jadual, log masuk, peranan, pengurusan jabatan dan pengguna. **Siap di localhost.**
2. Pendaftaran surat masuk, lampiran PDF, nombor pendaftaran dan audit. **Siap di localhost.**
3. Semakan, pengagihan dan tindakan pegawai. **Siap di localhost.**
4. Surat keluar dan kelulusan. **Siap di localhost.**
5. Penghantaran, penerimaan dan balasan antara jabatan. **Siap di localhost.**
6. Notifikasi, peringatan (3 hari dan 1 hari sebelum tarikh akhir) dan surat lewat. **Siap di localhost.**
7. Carian penuh, dashboard mengikut peranan, laporan dan eksport. **Siap di localhost.**
8. Sandaran pangkalan data dan fail. **Siap di localhost.**
9. Label dengan kod QR. **Siap di localhost.**
10. E-mel peringatan.

Sandaran dan e-mel peringatan memerlukan tugas berjadual (cron) di Live.
