# eRisalah

Sistem web yang dibina dengan CodeIgniter 4 dan MySQL. Dokumen ini ialah peraturan rasmi pembangunan sistem. Baca dahulu sebelum menulis kod, dan kemas kini dokumen ini apabila sesuatu keputusan berubah.

**Dokumen:** [Keperluan sistem](docs/requirements.md) | [Aliran proses mengikut peranan](docs/process-flow.md) | [Pelan pembangunan dan status semasa](docs/planning.md)

> **WAJIB:** Setiap perubahan mesti mengikut lima langkah dalam [2.8 Aliran kerja perubahan](#28-aliran-kerja-perubahan-wajib). Deploy ke Live Server tanpa kebenaran adalah dilarang.

## 1. Teknologi

| Perkara | Pilihan |
|---|---|
| Bahasa (localhost) | PHP 8.4 (`C:\erisalah-server\php`), sama seperti Live |
| Bahasa (Live) | PHP 8.4.25, Ubuntu. Kod mesti serasi dengan PHP 8.4 |
| Framework | CodeIgniter 4, versi 4.7 ke atas |
| Pangkalan data (localhost) | MySQL 8.0.46, port 3307, pemacu `MySQLi`, sama seperti Live |
| Pangkalan data (Live) | MySQL 8.0.46, Ubuntu 22.04. SQL mesti serasi dengan MySQL 8.0 |
| Pelayan tempatan | `php spark serve`, port 8085 |
| Pengurus pakej | Composer |
| Kod QR | `bacon/bacon-qr-code` (melalui Composer) |
| Antara muka | CSS dan JavaScript sendiri, tanpa pustaka luar. Gaya diilhamkan oleh demo Tixia; kod dan aset Tixia tidak digunakan |

## 2. Peraturan pembangunan

### 2.1 Struktur

```text
erisalah/
├── app/
│   ├── Config/          Konfigurasi, Routes, Filters
│   ├── Controllers/     Terima permintaan, pulangkan respons
│   ├── Models/          Semua akses pangkalan data
│   ├── Database/
│   │   ├── Migrations/  Struktur jadual
│   │   └── Seeds/       Data awal
│   ├── Filters/         Semakan log masuk dan peranan
│   └── Views/
│       ├── layouts/     Rangka utama halaman
│       ├── partials/    Header, sidebar, footer, mesej
│       └── <module>/    Paparan setiap modul
├── public/              Satu-satunya folder yang boleh dicapai pelayar
│   └── assets/          css, js, img
├── writable/            Log, cache, sesi, muat naik
├── tests/
├── docs/                requirements.md, process-flow.md dan planning.md
├── .env                 Tetapan tempatan (jangan kongsi)
└── README.md
```

- Jangan ubah folder `vendor/`. Perubahan akan hilang apabila Composer dikemas kini.
- Controller mesti ringkas. Query diletakkan dalam Model, bukan dalam Controller atau View.
- View hanya untuk paparan.

### 2.2 Bahasa dan penamaan

- **Kod dalam Bahasa Inggeris:** nama fail, class, method, pemboleh ubah, class CSS, route, jadual, lajur dan komen.
- **Antara muka sistem dwibahasa, English dan Bahasa Melayu:** menu, tajuk, label, butang, status, mesej dan ralat.
- Jangan tulis teks antara muka terus dalam kod. Letakkan dalam `app/Language/en/App.php` dan `app/Language/ms/App.php` dengan kunci yang sama, dan panggil dengan `lang()`. Kandungan yang ditaip pengguna tidak diterjemah.
- **Dokumentasi ini dan perbualan** dalam Bahasa Melayu.

| Perkara | Format | Contoh |
|---|---|---|
| Controller | PascalCase | `Letters.php` |
| Model | PascalCase + `Model` | `LetterModel.php` |
| Method dan pemboleh ubah | camelCase | `activeLetters()` |
| Fail view | snake_case | `letters/edit_form.php` |
| Jadual dan lajur | snake_case | `letters`, `received_date` |
| Kunci utama | `id` | `id` |
| Kunci asing | `<entity>_id` | `letter_id` |
| URL | huruf kecil, sengkang | `/incoming-letters` |
### 2.3 Pangkalan data

- Nama pangkalan data: `erisalah_db`. Untuk ujian automatik: `erisalah_db_test`. Set aksara: `utf8mb4`, collation `utf8mb4_unicode_ci`.
- Semua perubahan struktur dibuat melalui migration, bukan terus dalam phpMyAdmin.
- Migration yang telah dijalankan di pelayan lain tidak boleh diubah. Cipta migration baharu.
- Setiap jadual utama mempunyai `id`, `created_at` dan `updated_at`. Tambah `deleted_at` jika rekod perlu boleh dipulihkan.
- Gunakan enjin InnoDB dan kunci asing bagi jadual yang berkait.
- Jangan gunakan ciri khusus MariaDB, contohnya `INSERT ... RETURNING`, `CREATE SEQUENCE`, jenis lajur `UUID` atau collation `uca1400`. Live menggunakan MySQL 8.0.
- Pindahkan struktur ke Live melalui migration, bukan fail dump.
- Gunakan Query Builder atau query binding. Jangan cantum input pengguna ke dalam SQL.

### 2.4 Routes

- Semua route ditakrif dalam `app/Config/Routes.php`. Auto-routing dimatikan.
- `GET` untuk paparan sahaja. Simpan, kemas kini dan padam menggunakan `POST`, `PUT` atau `DELETE`.
- Halaman yang memerlukan log masuk dikumpulkan dalam group yang mempunyai filter.

### 2.5 Template dan paparan

- Setiap halaman menggunakan layout utama melalui `extend()` dan `section()`.
- Bahagian yang berulang diletakkan dalam `partials/`. Jangan salin kod yang sama ke banyak halaman.
- CSS, JS dan imej disimpan dalam `public/assets/` dan dipanggil dengan `base_url()`.
- Elakkan CSS dan JS terus dalam view.
- Data contoh surat keluar berada dalam `app/Libraries/SampleData.php` dan mesti diganti dengan `LetterModel` apabila modul surat keluar dibina.
- Jangan salin fail, ikon atau logo daripada template berbayar tanpa lesen.
- Paparan mesti berfungsi pada telefon dan komputer.

### 2.6 Keselamatan

- Semua output data dalam view menggunakan `esc()`.
- CSRF diaktifkan, dan setiap borang mengandungi `csrf_field()`.
- Semua input disahkan di pelayan, walaupun sudah disahkan dengan JavaScript.
- Kata laluan disimpan dengan `password_hash()` dan disemak dengan `password_verify()`.
- Kebenaran pengguna disemak di pelayan. Menyembunyikan butang tidak mencukupi.
- Muat naik disahkan dari segi jenis dan saiz, dinamakan semula, dan disimpan dalam `writable/uploads/`.
- Semua bacaan surat masuk bermula dengan `LetterModel::incomingFor()`, yang menapis mengikut jabatan dan tahap Sulit.
- Had PDF ialah 20 MB. PHP di pelayan mesti ada `upload_max_filesize` sekurang-kurangnya 20M dan `post_max_size` sekurang-kurangnya 25M; semak di Live sebelum deploy.
- Kata laluan dan kunci hanya disimpan dalam `.env`.
- Pelayan sebenar mesti menggunakan `CI_ENVIRONMENT = production` dan HTTPS.
- Setiap laluan baharu mesti disenaraikan bersama peranan yang dibenarkan dalam `tests/feature/AccessTest.php`. Ujian gagal jika ada laluan yang tertinggal.
- Content Security Policy hanya membenarkan fail daripada sistem sendiri. Jangan tulis `style="..."`, `onclick="..."` atau `<script>` dalam view; gunakan `public/assets/`.
- Token CSRF disimpan dalam sesi dan bertukar semasa log masuk, supaya borang dalam beberapa tab boleh digunakan serentak.

Senarai semak sebelum deploy ke Live:

- Web root ialah folder `public/`. Jika folder projek sendiri yang menjadi web root, `.htaccess` mesti berkuat kuasa (Apache dengan `AllowOverride All`). Nginx tidak membaca `.htaccess`, jadi `.env` dan PDF boleh terdedah.
- `.env` di Live: `CI_ENVIRONMENT = production`, `app.baseURL` bermula dengan `https://` dan `app.forceGlobalSecureRequests = true`. Kuki sesi hanya dihantar melalui HTTPS apabila `app.baseURL` ialah `https://`.
- Akaun MySQL sendiri untuk eRisalah, bukan `root`, dengan hak pada `erisalah_db` dan `erisalah_db_backup_check` sahaja.
- Tiada akaun demo atau kata laluan `123`.
- Cuba buka `/.env` dan `/.git/config` melalui pelayar; kedua-duanya mesti ditolak.

### 2.7 Kualiti kod

- Ikut piawaian PSR-12.
- Jangan gunakan ciri yang hanya ada dalam PHP 8.5, contohnya operator `|>`, `array_first()` dan `array_last()`. Live menggunakan PHP 8.4.
- Komen menerangkan sebab, bukan mengulang apa yang kod lakukan.
- Ralat direkod dengan `log_message()`. Jangan papar butiran ralat kepada pengguna.
- Buang `dd()`, `var_dump()` dan kod ujian sebelum sesuatu modul dianggap siap.

### 2.8 Aliran kerja perubahan (WAJIB)

Localhost → Git → README → Kebenaran → Live Server

**Langkah 1: Buat perubahan pada localhost dan pastikan bebas ralat**

- Semua permintaan dan perubahan **WAJIB** dibuat dan diuji pada localhost eRisalah (<http://localhost:8085/>) terlebih dahulu.
- Semak halaman yang berkaitan, konsol pelayar dan log dalam `writable/logs/`.
- Jangan teruskan ke Langkah 2 jika masih ada ralat.

**Langkah 2: Push kepada Git dan pastikan boleh revert**

- Repo: <https://github.com/malikmanan87/local_erisalah.git>
- **Dapatkan kelulusan pemilik sistem sebelum setiap push.**
- Repo mesti kekal *private* kerana README mengandungi maklumat pelayan.
- **Sebelum memulakan setiap perubahan**, cipta tag pemulihan `backup/pre-rbmXXX-YYYY-MM-DD` pada keadaan asal. Selepas push diluluskan, push tag itu juga dan sahkan ia wujud di GitHub sebelum deploy.
- Satu commit untuk satu perubahan, dengan mesej yang jelas, supaya mudah dipatah balik.
- Jika berlaku ralat, gunakan `git revert <id-commit>`. Jangan gunakan `git push --force`.
- Jangan commit `.env`, `vendor/`, atau kandungan log, cache, sesi dan muat naik dalam `writable/`.

**Langkah 3: Kemas kini setiap permintaan/perubahan dalam README.md**

- Rakam setiap permintaan atau perubahan dalam [6. Log perubahan](#6-log-perubahan) mengikut format **RBM-XXX**.
- Catat ID (RBM-XXX), modul terlibat, ringkasan impak dan nombor commit Git yang terhasil.
- ID bermula dari RBM-001, mengikut turutan, dan tidak boleh diguna semula. Penomboran ini berasingan daripada projek lain.
- Commit kod dahulu dengan ID dalam mesej, contohnya `RBM-XXX: Tambah halaman log masuk`. Kemudian catat nombor commit itu dalam log.
- Commit dan push fail dokumentasi ke GitHub, selepas mendapat kelulusan push (Langkah 2).

**Langkah 4: Dapatkan kebenaran untuk deploy**

- Sasaran: pelayan `10.0.20.105`, folder `/var/www/html/erisalah`, menggunakan rclone.
- Nyatakan perubahan dan fail yang terlibat, kemudian tanya: "Adakah anda membenarkan deploy ke Live Server? (YA/TIDAK)"
- **Langkah 4 dan Langkah 5 tidak boleh digabungkan.** Berhenti selepas bertanya dan tunggu jawapan **YA**. Ini terpakai kepada semua perubahan, termasuk pembetulan kecil dan hotfix.
- Kebenaran hanya sah untuk deploy yang ditanya. Deploy seterusnya memerlukan kebenaran baharu.

**Langkah 5: Deploy hanya selepas kebenaran diberikan**

- Hanya jika jawapan ialah **YA**, arahan rasmi `rclone copy` dipaparkan dan dijalankan ke Live Server.
- Jika jawapan bukan **YA**, jangan jalankan sebarang arahan ke Live Server.
- Jalankan `rclone copy` **sekali sahaja**. Jangan jalankan `rclone check`, dry-run atau bandingan dengan Live sebelum atau selepas deploy, supaya sambungan SSH tidak disekat oleh pelayan. Nilai kejayaan deploy daripada output `rclone copy` itu sendiri.
- Selepas deploy, semak sistem di Live Server melalui pelayar dan rekod hasilnya dalam log perubahan.

**Jika berlaku ralat di Live selepas deploy**

1. Pemilik sistem meminta revert.
2. Kenal pasti commit yang menyebabkan ralat, kemudian `git revert` di localhost kepada keadaan sebelum perubahan itu.
3. Uji di localhost, kemudian deploy versi yang telah di-revert supaya Live pulih.
4. Baiki dan guna semula perubahan itu di localhost sahaja, sehingga bebas ralat.
5. Deploy semula ke Live mengikut Langkah 2 hingga 5.

- Tandakan setiap versi yang di-deploy dengan tag Git, contohnya `live-2027-01-15-1`, supaya keadaan sebelumnya mudah dikenal pasti.
- Push dan deploy semasa revert juga memerlukan kelulusan.
- `rclone copy` tidak memadam fail. Fail baharu daripada versi yang bermasalah perlu disenaraikan dan dibuang secara berasingan, dengan kelulusan.
- `git revert` tidak memulihkan pangkalan data. Buat sandaran Live (`php spark backup:create`) sebelum deploy yang mengandungi migration.

> **Arahan rclone: BELUM DITETAPKAN.** Arahan rasmi akan diberikan oleh pemilik sistem selepas sistem siap di localhost. Jangan reka atau jalankan arahan rclone sebelum itu.

## 3. Pelan pembangunan

Pelan, status setiap fasa dan perkara yang masih menunggu disimpan dalam [docs/planning.md](docs/planning.md). Kemas kini fail itu apabila sesuatu kerja siap.

## 4. Langkah membina setiap modul

1. Sahkan keperluan dan medan data.
2. Tulis migration, kemudian jalankan.
3. Bina Model bersama peraturan pengesahan.
4. Tambah route dan filter.
5. Bina Controller.
6. Bina View menggunakan layout utama.
7. Uji: data betul, data salah, dan pengguna tanpa kebenaran.
8. Ikut aliran kerja 2.8, kemudian tandakan siap dalam [docs/planning.md](docs/planning.md).

## 5. Persekitaran tempatan

eRisalah menggunakan persekitaran sendiri dalam `C:\erisalah-server`. Ia berasingan daripada XAMPP, yang masih digunakan oleh projek lain.

| Perkara | eRisalah | XAMPP |
|---|---|---|
| PHP | 8.4 | 8.2 |
| Port pangkalan data | 3307 | 3306 |
| Alamat web | <http://localhost:8085/> | <http://localhost/> |

- Jangan gunakan `C:\xampp\php\php.exe` untuk projek ini.
- PHP 8.5 disimpan dalam `C:\erisalah-server\php-8.5` sekiranya Live dinaik taraf nanti.
- MariaDB 12.3 dalam `C:\erisalah-server\mariadb` tidak lagi digunakan.
- Apache XAMPP masih menggunakan PHP 8.2, jadi jangan buka sistem melalui `http://localhost/erisalah/`.

### phpMyAdmin

Buka <http://localhost/phpmyadmin/> dan pilih pelayan **eRisalah (3307)**. Gunakan untuk melihat data sahaja; struktur jadual diubah melalui migration.

### Mula dan henti

- Mula: `C:\erisalah-server\mula.bat`
- Henti: tekan `Ctrl+C`, kemudian jalankan `C:\erisalah-server\henti.bat`

### Tetapan `.env`

Salin `env` kepada `.env`, kemudian isi:

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8085/'

database.default.hostname = 127.0.0.1
database.default.database = erisalah_db
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3307

database.tests.hostname = 127.0.0.1
database.tests.database = erisalah_db_test
database.tests.username = root
database.tests.password =
database.tests.DBDriver = MySQLi
database.tests.DBPrefix =
database.tests.port = 3307
```

Akaun `root` tanpa kata laluan hanya untuk komputer tempatan. MySQL ini hanya menerima sambungan dari komputer yang sama.

### Arahan

Jalankan dalam folder projek:

```powershell
$env:Path = "C:\erisalah-server\php;$env:Path"
php C:\erisalah-server\composer\composer.phar install
php spark migrate
php spark db:seed DemoSeeder      # akaun demo, localhost sahaja
php vendor\bin\phpunit --no-coverage
```

### Sandaran

```powershell
php spark backup:create                                   # sandaran baharu
php spark backup:verify                                   # semak sandaran terkini
php spark backup:restore <nama> --confirm erisalah_db     # pulihkan
```

Tetapan dalam `.env`:

```ini
backup.directory = C:/erisalah-server/backups/erisalah
backup.binaries = C:/erisalah-server/mysql/bin
backup.keep = 30
```

- Satu sandaran mengandungi seluruh pangkalan data, semua PDF dan logo. PDF disalin sekali sahaja kerana failnya tidak pernah berubah.
- Hanya 30 salinan pangkalan data terkini disimpan; yang lebih lama dipadam secara automatik. Salinan PDF tidak dipadam.
- `backup:verify` memuatkan sandaran ke dalam pangkalan data sementara `<nama>_backup_check` dan menyemak setiap PDF. Akaun MySQL sistem memerlukan kebenaran untuk mencipta dan membuang pangkalan data itu.
- `backup:restore` **menggantikan seluruh pangkalan data**. Hentikan penggunaan sistem dahulu. Ia menyemak sandaran, kemudian menyimpan keadaan semasa sebelum menggantikannya. Sandaran yang rosak ditolak.
- Sandaran mengandungi surat Sulit. Simpan di luar folder web dan hadkan aksesnya. Salin juga ke komputer atau cakera lain, kerana sandaran pada pelayan yang sama hilang jika pelayan itu rosak.
- Kegagalan direkod dalam `writable/logs`.

Di Live, selepas deploy, arahan ini dijadualkan melalui cron menggunakan akaun yang sama dengan pelayan web:

```cron
30 2 * * * cd /var/www/html/erisalah && php spark backup:create
30 3 * * 0 cd /var/www/html/erisalah && php spark backup:verify
```

### Akaun

- Akaun demo localhost: ID `admin`, kata laluan `123` (Super Admin). Akaun lain seperti `jtm.admin`, `jtm.head`, `jtm.officer` dan `jtm.viewer` menggunakan kata laluan yang sama; begitu juga `hr.*`.
- Halaman log masuk memaparkan butang **Log masuk demo** bagi setiap peranan. Butang hanya muncul dalam mod `development` dan apabila dibuka dari komputer yang sama.
- **Akaun demo tidak boleh wujud di Live.** `DemoSeeder` enggan berjalan dalam mod `production`.
- Super Admin pertama di Live: `php spark admin:create <id> "<nama>"`. Arahan ini memaparkan kata laluan sementara yang wajib ditukar semasa log masuk pertama.

## 6. Log perubahan

Rekod baharu ditambah di bawah. Status: **DALAM PROSES**, **SELESAI (Localhost)**, **LIVE** atau **REVERT**.

| No. RBM | Tarikh | Permintaan / perubahan | Modul / fail terlibat | Ringkasan impak | Status | No. commit Git |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **RBM-001** | 2026-12-31 | Cipta README sebagai peraturan pembangunan | `README.md` | Peraturan, pelan dan langkah pembangunan ditetapkan | **SELESAI (Localhost)** | `ede3528` |
| **RBM-002** | 2026-12-31 | Pasang PHP 8.5, MariaDB 12.3 dan Composer berasingan daripada XAMPP | `C:\erisalah-server` (luar Git) | eRisalah ada persekitaran sendiri; projek lain tidak terjejas | **SELESAI (Localhost)** | Tiada (luar Git) |
| **RBM-003** | 2026-12-31 | Tambah aliran kerja wajib lima langkah | `README.md` | Setiap perubahan melalui localhost, Git, README, kebenaran dan deploy | **SELESAI (Localhost)** | `ede3528` |
| **RBM-004** | 2026-12-31 | Push memerlukan kelulusan dan repo kekal private | `README.md` | Tiada push tanpa kelulusan pemilik sistem | **SELESAI (Localhost)** | `ede3528` |
| **RBM-005** | 2026-12-31 | Pasang dan konfigurasi CodeIgniter 4.7.7 | `app/Config/App.php`, `Database.php`, `Filters.php`, `.env` (luar Git) | Rangka sistem berfungsi; CSRF aktif; zon masa Kuala Lumpur | **SELESAI (Localhost)** | `ede3528` |
| **RBM-006** | 2026-12-31 | Sekat capaian fail sensitif melalui pelayar | `.htaccess` | `.env`, `vendor/` dan `.git/` tidak boleh dibaca melalui Apache | **SELESAI (Localhost)** | `ede3528` |
| **RBM-007** | 2026-12-31 | Tambah cara kerja revert jika berlaku ralat di Live | `README.md` | Live boleh dipulihkan kepada keadaan sebelum ralat | **SELESAI (Localhost)** | `ede3528` |
| **RBM-008** | 2026-12-31 | Kunci pakej Composer kepada PHP 8.4.25 | `composer.json`, `composer.lock` | Pakej yang dipasang serasi dengan Live | **SELESAI (Localhost)** | `ede3528` |
| **RBM-009** | 2026-12-31 | Tukar PHP localhost daripada 8.5 kepada 8.4 | `C:\erisalah-server\php` (luar Git), `README.md` | Ujian localhost menggunakan siri PHP yang sama dengan Live | **SELESAI (Localhost)** | `ede3528` |
| **RBM-010** | 2026-12-31 | Guna format RBM-XXX untuk log perubahan | `README.md` | Setiap perubahan boleh dijejak melalui ID dan nombor commit | **SELESAI (Localhost)** | `ede3528` |
| **RBM-011** | 2026-12-31 | Guna tiga peraturan IDAM: tag pemulihan, pemisahan Langkah 4 dan 5, `rclone copy` sekali sahaja | `README.md` | Revert lebih mudah; tiada deploy tanpa YA; risiko SSH disekat berkurang | **SELESAI (Localhost)** | `ede3528` |
| **RBM-012** | 2026-12-31 | Rekod versi pangkalan data Live dan peraturan keserasian SQL | `README.md` | SQL yang ditulis di localhost mesti boleh berjalan pada MySQL 8.0 | **SELESAI (Localhost)** | `a0f1f6f` |
| **RBM-013** | 2026-12-31 | Tukar pangkalan data localhost daripada MariaDB 12.3 kepada MySQL 8.0.46 | `C:\erisalah-server\mysql`, `mula.bat`, `henti.bat` (luar Git), `README.md` | SQL diuji pada versi yang sama dengan Live; tiada data terlibat | **SELESAI (Localhost)** | `9973afe` |
| **RBM-014** | 2026-12-31 | Bina template eRisalah (surat masuk/keluar) berdasarkan gaya demo Tixia | `app/Controllers`, `app/Views`, `app/Libraries/SampleData.php`, `app/Helpers/display_helper.php`, `app/Config/Routes.php`, `public/assets`, `tests/feature` | Papan pemuka, senarai, borang, butiran dan log masuk boleh dilihat; data contoh, belum menyimpan | **SELESAI (Localhost)** | `4e3381a` |
| **RBM-015** | 2026-12-31 | Tukar peraturan penamaan: kod dan nama fail dalam Bahasa Inggeris | `README.md` (2.2) | Penamaan seragam; teks paparan kekal Bahasa Melayu | **SELESAI (Localhost)** | `3b5adcc` |
| **RBM-016** | 2026-12-31 | Tukar antara muka sistem kepada Bahasa Inggeris | `app/Views`, `app/Controllers`, `app/Helpers`, `app/Libraries`, `public/assets/js/app.js`, `tests/feature`, `README.md` (2.2) | Menu, label, status, mesej dan data contoh dalam Bahasa Inggeris | **SELESAI (Localhost)** | `04fbc37`, `b4e6f7b` |
| **RBM-017** | 2026-12-31 | Rekod keperluan sistem dan cadangan reka bentuk, termasuk komunikasi antara jabatan | `docs/requirements.md`, `README.md` | Skop, peranan, aliran surat dan jadual tersedia untuk pengesahan sebelum kod ditulis | **SELESAI (Localhost)** | `0ab63d9` |
| **RBM-018** | 2026-12-31 | Kalendar bermula pada hari Ahad | `app/Helpers/display_helper.php`, `app/Views/partials/calendar.php`, `tests/unit/DisplayHelperTest.php` | Susunan hari Ahad hingga Sabtu pada dashboard | **SELESAI (Localhost)** | `363135f` |
| **RBM-020** | 2026-12-31 | Tukar nama pangkalan data kepada `erisalah_db` | `.env` (luar Git), `README.md` | Pangkalan data lama masih kosong, jadi tiada data dipindahkan | **SELESAI (Localhost)** | `e1b5775` |
| **RBM-019** | 2026-12-31 | Bina jadual asas, log masuk dengan ID pengguna, peranan, pengurusan jabatan dan pengguna; akaun demo | `app/Database`, `app/Models`, `app/Controllers/Auth.php`, `app/Controllers/Admin`, `app/Filters`, `app/Commands`, `app/Views`, `tests` | Semua halaman memerlukan log masuk; Super Admin mendaftar jabatan dan pengguna; modul surat masih data contoh | **SELESAI (Localhost)** | `5193f6c` |
| **RBM-021** | 2026-12-31 | Sistem dwibahasa, English dan Bahasa Melayu | `app/Language`, `app/Filters/LocaleFilter.php`, `app/Controllers/Language.php`, `app/Views`, `public/assets` | Bahasa ditukar dengan butang EN/BM dan disimpan pada akaun; satu commit dengan RBM-019 kerana fail yang sama terlibat | **SELESAI (Localhost)** | `5193f6c` |
| **RBM-022** | 2026-12-31 | Pendaftaran surat masuk sebenar: rekod, PDF, nombor pendaftaran dan audit | `app/Controllers/IncomingLetters.php`, `app/Models/LetterModel.php`, `app/Models/AttachmentModel.php`, `app/Libraries/LetterFiles.php`, `app/Database/Migrations`, `app/Views/incoming_letters`, `app/Views/dashboard`, `app/Language`, `tests` | Admin Jabatan mendaftar surat; akses dihadkan mengikut jabatan dan tahap Sulit; dashboard menggunakan rekod sebenar; surat keluar masih data contoh | **SELESAI (Localhost)** | `a4a91d2` |
| **RBM-023** | 2026-12-31 | Tambah pelayan eRisalah (3307) dalam phpMyAdmin | `C:\xampp\phpMyAdmin\config.inc.php` (luar Git) | `erisalah_db` boleh dilihat dalam phpMyAdmin; pelayan 3306 kekal pilihan asal; sandaran `config.inc.php.bak-2026-12-31` | **SELESAI (Localhost)** | Tiada (luar Git) |
| **RBM-024** | 2026-12-31 | Had kemas kini surat masuk, batal dan guna semula nombor, serta semakan, pemulangan dan pengagihan oleh Ketua Jabatan | `app/Libraries/LetterWorkflow.php`, `app/Controllers/LetterReviews.php`, `app/Controllers/IncomingLetters.php`, `app/Models`, `app/Database/Migrations`, `app/Views/incoming_letters`, `app/Language`, `tests`, `docs/requirements.md` | Surat boleh dibetulkan sehingga Ketua membuat keputusan; sejarah perubahan disimpan; surat boleh diagihkan kepada pegawai. Mengandungi migration; sandaran localhost dibuat dahulu | **SELESAI (Localhost)** | `135a2e8` |
| **RBM-025** | 2026-12-31 | Asingkan pelan daripada README | `docs/planning.md`, `README.md` | README untuk peraturan dan log; pelan dan status dalam `docs/planning.md` | **SELESAI (Localhost)** | `b1609ee` |
| **RBM-026** | 2026-12-31 | Admin Jabatan mengurus pengguna jabatannya sendiri | `app/Controllers/Admin/Users.php`, `app/Config/Routes.php`, `app/Views/admin/users`, `app/Views/partials/sidebar.php`, `app/Language`, `tests`, `docs` | Admin Jabatan mendaftar dan mengurus Pegawai dan Pemerhati jabatannya; akaun Ketua dan Admin kekal di bawah Super Admin | **SELESAI (Localhost)** | `b23f951` |
| **RBM-027** | 2026-12-31 | Log masuk pantas bagi setiap peranan | `app/Libraries/DemoAccounts.php`, `app/Controllers/Auth.php`, `app/Views/auth`, `app/Database/Seeds/DemoSeeder.php`, `app/Language`, `tests` | Butang demo di halaman log masuk; hanya dalam mod development dan dari komputer yang sama | **SELESAI (Localhost)** | `ae5d5ec` |
| **RBM-028** | 2026-12-31 | Tindakan pegawai, tanda lewat dan arkib surat masuk | `app/Controllers/LetterProgress.php`, `app/Libraries/LetterWorkflow.php`, `app/Models`, `app/Database/Migrations`, `app/Views/incoming_letters`, `app/Views/dashboard`, `app/Language`, `tests`, `docs` | Pegawai melapor status, catatan dan PDF; status surat mengikut semua pegawai; Admin mengarkibkan surat yang selesai. Mengandungi migration; sandaran localhost dibuat dahulu | **SELESAI (Localhost)** | `3aba5e6` |
| **RBM-029** | 2026-12-31 | Halaman lambat dan fon bertukar semasa dimuat | `app/Views/partials/head.php`, `public/assets/css/app.css`; di luar Git: `C:\erisalah-server\php\php.ini` | Fon dimuat awal supaya tidak bertukar; OPcache dihidupkan pada PHP eRisalah di localhost, sandaran `php.ini.bak-2026-12-31-rbm029`. Di Live, OPcache perlu disemak semasa deploy | **SELESAI (Localhost)** | `291b78e` |
| **RBM-030** | 2026-12-31 | Ketua Jabatan membuka semula tugasan pegawai yang tersilap ditandakan Selesai | `app/Libraries/LetterWorkflow.php`, `app/Controllers/LetterReviews.php`, `app/Models`, `app/Views/incoming_letters/assignments.php`, `app/Language`, `tests`, `docs` | Tugasan boleh dibuka semula dengan sebab sehingga surat diarkibkan; surat kembali kepada Dalam tindakan. Tiada migration | **SELESAI (Localhost)** | `0a6b7e8` |
| **RBM-031** | 2026-12-31 | Surat keluar: draf, kelulusan Ketua Jabatan, nombor, rekod penghantaran dan arkib | `app/Controllers/OutgoingLetters.php`, `app/Controllers/OutgoingReviews.php`, `app/Libraries/OutgoingWorkflow.php`, `app/Models`, `app/Database/Migrations`, `app/Views/outgoing_letters`, `app/Views/dashboard`, `app/Language`, `tests`, `docs` | Halaman contoh diganti dengan surat keluar sebenar; nombor dijana selepas kelulusan. Mengandungi migration; sandaran localhost dibuat dahulu | **SELESAI (Localhost)** | `bcf4fec` |
| **RBM-032** | 2026-12-31 | Mulakan penghantaran surat antara jabatan | `Deliveries`, `DeliveryWorkflow`, `LetterRecipientModel`, migration `AddDeliveryToRecipients`, surat masuk dan surat keluar, papan pemuka, dokumen | Surat keluar yang dihantar kepada jabatan berdaftar muncul dalam *Untuk diterima* jabatan itu. Adminnya menerima surat (nombor surat masuk dan salinan PDF sendiri) atau menolak dengan sebab. Pengirim nampak status setiap jabatan. Perlu `php spark migrate` | **SELESAI (Localhost)** | `814789e` |
| **RBM-033** | 2026-12-31 | Tetapan supaya setiap jabatan menentukan format no. pendaftaran dan no. rujukan sendiri, dan nombor auto yang masih boleh diubah | `app/Controllers/Settings.php`, `app/Controllers/LetterRenumbering.php`, `app/Libraries/LetterNumbers.php`, `app/Libraries/NumberFormat.php`, `app/Models`, `app/Database/Migrations`, `app/Views/settings`, `app/Views/letters`, `app/Language`, `tests`, `docs` | Menu Tetapan untuk Admin Jabatan: format, digit, nombor seterusnya, mula semula tahunan dan tempoh tindakan. Nombor surat sedia ada tidak berubah. Mengandungi migration; sandaran localhost dibuat dahulu | **SELESAI (Localhost)** | `398f686` |
| **RBM-034** | 2026-12-31 | Tetapan sistem untuk Super Admin | `app/Controllers/Admin/SystemSettings.php`, `app/Controllers/Logo.php`, `app/Libraries/SystemSettings.php`, `app/Libraries/LogoFile.php`, `app/Libraries/LetterFiles.php`, `app/Database/Migrations`, `app/Views`, `app/Language`, `tests`, `docs` | Nama organisasi, logo, bahasa asal, saiz maksimum PDF dan tetapan permulaan jabatan baharu. Jabatan sedia ada tidak berubah. Mengandungi migration; sandaran localhost dibuat dahulu | **SELESAI (Localhost)** | `87409ad` |
| **RBM-035** | 2026-12-31 | Pegawai boleh menugaskan pegawai lain atau pemerhati; pemerhati boleh mengemas kini catatan | `app/Controllers/LetterDelegations.php`, `app/Controllers/ReadsAssignment.php`, `app/Controllers/LetterProgress.php`, `app/Libraries/LetterWorkflow.php`, `app/Models`, `app/Database/Migrations`, `app/Views`, `app/Language`, `tests`, `docs` | Pegawai asal kekal bertanggungjawab dan hanya selesai selepas semua yang ditugaskannya selesai. Pemerhati yang ditugaskan boleh membuka surat Sulit itu. Tugasan sedia ada tidak berubah. Mengandungi migration; sandaran localhost dibuat dahulu | **SELESAI (Localhost)** | `5a50f7a` |
| **RBM-036** | 2026-12-31 | Balasan surat antara jabatan yang dipautkan kepada surat asal | `app/Controllers/OutgoingLetters.php`, `app/Controllers/IncomingLetters.php`, `app/Controllers/Deliveries.php`, `app/Libraries`, `app/Models`, `app/Database/Migrations`, `app/Views`, `app/Language`, `tests`, `docs` | Butang balas mengisi borang surat keluar daripada surat asal. Kedua-dua jabatan melihat rantaian surat dan balasan melalui suratnya sendiri. Surat sedia ada tidak berubah. Mengandungi migration; sandaran localhost dibuat dahulu | **SELESAI (Localhost)** | `7f7ecb3` |
| **RBM-037** | 2026-12-31 | Notifikasi dalam sistem dan peringatan tarikh akhir | `app/Libraries/Notifications.php`, `app/Controllers/Notifications.php`, `app/Models/NotificationModel.php`, `app/Libraries`, `app/Filters/AuthFilter.php`, `app/Database/Migrations`, `app/Views`, `app/Language`, `tests`, `docs` | Loceng dan halaman notifikasi untuk setiap langkah surat, serta peringatan 3 hari dan 1 hari sebelum tarikh akhir dan apabila lewat, tanpa tugas berjadual. Data sedia ada tidak berubah. Mengandungi migration; sandaran localhost dibuat dahulu | **SELESAI (Localhost)** | `6e2e29c` |
| **RBM-038** | 2026-12-31 | Pemerhati hanya boleh memberi remark dan PDF, tanpa mengubah status tindakan | `app/Libraries/LetterWorkflow.php`, `app/Controllers/LetterProgress.php`, `app/Controllers/IncomingLetters.php`, `app/Models/LetterAssignmentModel.php`, `app/Views/incoming_letters`, `app/Language`, `tests`, `docs` | Status surat ditentukan oleh pegawai sahaja. Pegawai tidak perlu menunggu pemerhati untuk menandakan Selesai. Catatan sedia ada kekal. Tiada migration | **SELESAI (Localhost)** | `2e9e521` |
| **RBM-039** | 2026-12-31 | Ketua Jabatan boleh menukar pegawai bagi tugasan yang belum selesai | `app/Libraries/LetterWorkflow.php`, `app/Libraries/Notifications.php`, `app/Controllers/LetterReviews.php`, `app/Controllers/Admin/Users.php`, `app/Models`, `app/Views/incoming_letters`, `app/Language`, `tests`, `docs` | Catatan, dokumen dan tugasan di bawah bahagian itu kekal. Ketua diberitahu apabila pegawai tidak lagi boleh bertindak. Data sedia ada tidak berubah. Tiada migration | **SELESAI (Localhost)** | `d7b8f08` |
| **RBM-040** | 2026-12-31 | PDF dipaparkan dalam modal supaya tidak perlu membuka tab lain | `app/Views/partials/pdf_viewer.php`, `app/Views/layouts/main.php`, `app/Views/letters`, `app/Views/incoming_letters`, `app/Views/deliveries`, `app/Language`, `public/assets`, `docs` | Semua PDF dibuka di atas halaman semasa, dengan pilihan tab baharu. Pada telefon pautan dibuka seperti biasa. Kebenaran dan rekod bukaan tidak berubah. Tiada migration | **SELESAI (Localhost)** | `27e33f0` |
| **RBM-041** | 2026-12-31 | Carian penuh, laporan dan eksport ke Excel | `app/Controllers/Reports.php`, `app/Controllers/LetterExports.php`, `app/Controllers/ReadsLetterFilters.php`, `app/Libraries/Spreadsheet.php`, `app/Models`, `app/Views/reports`, `app/Views/letters`, `app/Config/Routes.php`, `app/Language`, `public/assets`, `tests`, `docs` | Tapisan baharu pada kedua-dua senarai surat, dan menu Laporan untuk Admin Jabatan, Ketua Jabatan dan Super Admin. Hanya surat yang boleh dibuka oleh pengguna disertakan. Live memerlukan sambungan PHP `zip`. Tiada migration | **SELESAI (Localhost)** | `80d7a29` |
| **RBM-042** | 2026-12-31 | Pemangku Ketua semasa Ketua Jabatan tiada | `app/Controllers/ActingHeads.php`, `app/Models/ActingHeadModel.php`, `app/Models/UserModel.php`, `app/Models/LetterModel.php`, `app/Models/LetterHistoryModel.php`, `app/Libraries`, `app/Views/acting_heads`, `app/Views`, `app/Config/Routes.php`, `app/Database/Migrations`, `app/Language`, `tests`, `docs` | Pegawai yang dilantik mendapat kuasa Ketua, termasuk surat Sulit, untuk tempoh yang ditetapkan sahaja. Migration: jadual `acting_heads` dan lajur `letter_history.acting`. Data sedia ada tidak berubah | **SELESAI (Localhost)** | `b81f6ca` |
| **RBM-043** | 2026-12-31 | Dokumen aliran proses sistem yang melibatkan semua peranan | `docs/process-flow.md`, `docs/requirements.md`, `docs/planning.md`, `README.md` | Aliran surat masuk, surat keluar dan antara jabatan dengan gambar rajah. Super Admin hanya dalam bahagian persediaan. Dokumen sahaja, tiada perubahan kod | **SELESAI (Localhost)** | `0d5df1c` |
| **RBM-044** | 2026-12-31 | Sandaran berkala pangkalan data dan fail | `app/Commands`, `app/Libraries/Backup.php`, `app/Config/Backup.php`, `app/Config/Services.php`, `tests/feature/BackupTest.php`, `.gitignore`, `README.md`, `docs` | Tiga arahan: `backup:create`, `backup:verify`, `backup:restore`; 30 salinan terkini disimpan. Tetapan `backup.*` ditambah dalam `.env` localhost. Tiada migration; jadual automatik dipasang di Live nanti | **SELESAI (Localhost)** | `bc6d391` |
| **RBM-045** | 2026-12-31 | Label dengan kod QR untuk surat kertas | `app/Controllers/LetterLabels.php`, `app/Libraries/QrCode.php`, `app/Database/Migrations`, `app/Views/letters/label.php`, `composer.json`, `tests/feature/LetterLabelsTest.php`, `docs` | Label boleh dicetak daripada butiran surat; imbasan membuka surat selepas log masuk dan mengikut kebenaran. Satu migration dan pakej `bacon/bacon-qr-code` | **SELESAI (Localhost)** | `627ed72` |
| **RBM-046** | 2026-12-31 | Semakan keselamatan dan ujian semua peranan | `app/Config`, `app/Controllers`, `app/Models`, `app/Views`, `app/Language`, `public/assets/css/app.css`, `tests/feature/AccessTest.php`, `README.md` (2.6), `docs` | Admin Jabatan tidak lagi boleh mengambil alih akaun pemangku Ketua; pengepala keselamatan dan Content Security Policy dihidupkan; kuki sendiri, jadi pengguna perlu log masuk semula sekali; borang dalam beberapa tab boleh digunakan. Baris RBM-045 yang tertinggal turut ditambah. Tiada migration | **SELESAI (Localhost)** | `9b85884` |
| **RBM-047** | 2026-12-31 | Kemaskan susun atur dashboard, butiran surat, borang, laporan dan menu lain | `app/Views`, `public/assets/css/app.css`, `app/Language`, `docs/planning.md` | Graf dan status 60/40; butiran surat dan PDF 65/35; Assignment dan History 60/40; borang lebar penuh; laporan lebih padat. Satu lajur pada tablet dan telefon. Paparan sahaja, tiada migration | **SELESAI (Localhost)** | `2df60fd` |

