# Panduan Lengkap Helpagen

Dokumen ini adalah peta kerja untuk memahami kode Helpagen pada snapshot repository saat ditulis. Helpagen adalah aplikasi Laravel 12 untuk pengajuan pekerjaan pengembangan/dukungan, pengelolaan staff, penjadwalan jam efektif, dan pelacakan progres.

> Panduan mengikuti implementasi aktual yang ada di repository. Bila aturan produk di `AGENTS.md` berbeda dari kode (khususnya nama/angka klasifikasi dan fitur permintaan), perbedaan tersebut dicatat di bagian **Catatan kesesuaian**. `.env`, kredensial, `vendor/`, `node_modules/`, cache, dan keluaran build sengaja tidak didokumentasikan isi per isinya karena bukan kode aplikasi dan berkas konfigurasi privat tidak boleh disalin ke panduan.

## 1. Teknologi dan cara aplikasi dijalankan

- Backend: PHP 8.2+, Laravel 12, Eloquent ORM, Blade, Laravel Breeze.
- Frontend: Blade, Tailwind CSS, Alpine.js, Vite, Axios bootstrap.
- Database: Laravel mendukung driver dari konfigurasi, project requirement menyebut MySQL database `helpagen`.
- Zona waktu aplikasi: `Asia/Jakarta` dari `config/app.php` (dapat dioverride lewat `APP_TIMEZONE`).
- Perintah lokal: `composer run dev` menyalakan server Laravel, queue listener, log viewer, Vite, dan scheduler. `npm run build` membuat aset produksi. `composer test` menjalankan test suite. `php artisan holidays:sync [tahun]` menyinkronkan libur; `php artisan tasks:auto-deduct` menjalankan satu siklus pengurangan jam.
- Scheduler di `routes/console.php` menjalankan `tasks:auto-deduct` setiap jam pada rentang 09:00–16:00 waktu Jakarta dan menghindari overlap. Pada server produksi scheduler Laravel tetap perlu dipicu scheduler sistem (`schedule:run`) atau dijalankan worker `schedule:work`.

## 2. Peta arsitektur dan aliran request

```text
Browser
  -> routes/web.php / routes/auth.php
  -> middleware auth + role
  -> Controller (validasi, otorisasi, transaksi)
  -> Model/Eloquent + Service
  -> MySQL
  -> Blade view + komponen
```

`routes/web.php` mengarahkan portal admin, staff, customer, profil, dan input dokumen. `RoleMiddleware` membatasi role di server; menyembunyikan tombol di Blade bukan kontrol keamanan. Controller memvalidasi data dan relasi kepemilikan. `WorkHourCalculator` adalah pusat estimasi kalender/jam. `TaskActivityLogger` membuat catatan linimasa. Command scheduler mengubah status/progres otomatis. View menerima data dari controller dan merender HTML; Alpine.js hanya menangani interaksi antarmuka seperti modal dan filter.

## 3. Struktur berkas dan penjelasan

### 3.1 Root, bootstrap, dan konfigurasi

- `AGENTS.md` — aturan proyek, kebutuhan produk, skema data dan workflow untuk agen/pengembang berikutnya. Ini juga mencatat akun demo. Bila kebutuhan berubah permanen, instruksi meminta file ini diselaraskan.
- `artisan` — entry point CLI Laravel (`php artisan ...`).
- `composer.json` — versi PHP/framework, autoload PSR-4, paket dev, serta skrip `setup`, `dev`, dan `test`. `composer.lock` mengunci versi dependency PHP; jangan edit manual kecuali mengelola dependency.
- `package.json` — skrip Vite `dev`/`build` dan dependency frontend. `package-lock.json` mengunci dependency npm.
- `bootstrap/app.php` — konfigurasi bootstrap Laravel 12: daftar route web/console, health endpoint `/up`, dan alias middleware `role` ke `RoleMiddleware`.
- `bootstrap/providers.php` — provider aplikasi yang didaftarkan (saat ini `AppServiceProvider`).
- `app/Providers/AppServiceProvider.php` — tempat registrasi layanan dan boot global; saat ini belum mengandung logika.
- `config/app.php` — nama, environment, debug, URL, timezone, locale, key, cipher, maintenance mode. Zona waktu default Jakarta.
- `config/auth.php` — guard, provider user, reset password dan konfigurasi autentikasi Laravel.
- `config/database.php` — koneksi database dan opsi driver. Nilai mesin lokal ada di `.env`, bukan panduan ini.
- `config/cache.php` — driver cache; dipakai antara lain untuk cache peta estimasi klasifikasi.
- `config/session.php` — penyimpanan dan umur session login.
- `config/queue.php` — konfigurasi queue Laravel.
- `config/mail.php` — konfigurasi transport email/reset password.
- `config/logging.php` — channel dan tujuan log aplikasi.
- `config/filesystems.php` — disk penyimpanan file; upload dokumen memakai storage Laravel.
- `config/services.php` — URL API libur nasional dari `INDONESIAN_HOLIDAYS_API_URL` (default endpoint Cloudflare Pages).
- `phpunit.xml` — konfigurasi PHPUnit dan environment khusus test.
- `.editorconfig` — encoding, newline, indentasi, dan format editor.
- `.gitattributes`, `.gitignore` — perilaku Git, file yang tidak dilacak, termasuk file lokal/generate.
- `vite.config.js` — plugin Laravel Vite dan entry `resources/css/app.css`, `resources/js/app.js`.
- `tailwind.config.js` — jalur pemindaian template dan plugin Tailwind forms.
- `postcss.config.js` — plugin PostCSS untuk Tailwind dan autoprefixer.
- `README.md` — masih README bawaan Laravel, belum menjadi dokumentasi khusus Helpagen; panduan ini memberi dokumentasi produk.

### 3.2 Routing dan keamanan

- `routes/web.php` — route utama. `/` membuka `welcome`; kelompok `auth` menyediakan dashboard redirect berdasar role, profil, dan modul dokumen. Prefix `/admin`, `/staff`, `/customer` memakai `auth` serta `role:<role>`. Nama route seperti `admin.tasks.assign` menjadi kontrak yang dipakai Blade.
- `routes/auth.php` — route Breeze untuk login, registrasi, lupa/reset password, verifikasi email, konfirmasi password, update password, dan logout. Login memakai throttling dari `LoginRequest`.
- `routes/console.php` — command `inspire` bawaan dan jadwal `tasks:auto-deduct` setiap jam, jam 09–16 Jakarta, dengan `withoutOverlapping()`.
- `app/Http/Middleware/RoleMiddleware.php` — membaca user login dan daftar role yang diizinkan; user tanpa sesi atau role tidak cocok ditolak (403).

### 3.3 Controller HTTP

#### Controller admin

- `app/Http/Controllers/Admin/DashboardController.php` — menghitung ringkasan tugas pending/aktif/review, daftar tugas review terbaru, jumlah staff/customer/proyek/kategori/libur serta beban antrian aktif masing-masing staff. Hasil dikirim ke `admin.dashboard`.
- `app/Http/Controllers/Admin/CategoryController.php` — daftar/pencarian/paginasi kategori, tambah/edit dengan validasi nama unik, dan hapus hanya jika kategori belum dipakai staff/proyek/tugas.
- `app/Http/Controllers/Admin/StaffController.php` — daftar staff dengan pencarian/filter kategori; tambah/edit nama, email, password opsional, keanggotaan multi kategori, dan `daily_effective_hours`; setelah kapasitas harian diedit, jadwal seluruh task aktif staff dihitung ulang. Penghapusan staff mengembalikan task belum selesai ke pending; kolom `category_id` menjadi mirror kategori pertama sementara filter utama memakai pivot `category_user`.
- `app/Http/Controllers/Admin/HolidayController.php` — kalender bulan dan daftar libur, filter pencarian/tahun, CRUD libur manual, serta tombol sync yang menjalankan `holidays:sync` untuk tahun Jakarta saat ini. Setiap perubahan kalender memicu hitung ulang tanggal jadwal staff aktif dengan kapasitas sisa hari ini dan daftar libur terbaru.
- `app/Http/Controllers/Admin/WorkHourController.php` — membaca/mengubah estimasi jam per klasifikasi lewat `ClassificationEstimate`. Nilai dimasukkan sebagai jam dan menit; controller memvalidasi angka, menyimpan seluruh mapping dalam transaksi, lalu menghapus cache estimasi. Perhitungan kapasitas efektif bulanan tersedia pada `WorkHourCalculator::getMonthlyEffectiveHours()`, tetapi tidak ditampilkan oleh controller halaman ini.
- `app/Http/Controllers/Admin/TaskAssignmentController.php` — tabel semua tugas dengan filter status/pencarian/sort, kandidat staff sesuai kategori, preview estimasi jadwal JSON, serta penugasan transaksi. Assignment hanya berlaku untuk pending tanpa staff; klasifikasi dan kompatibilitas kategori dicek ulang di server. Tugas langsung berstatus `in_progress`, log assignment dibuat, dan claim sementara dibersihkan. Event `work_started` baru dicatat ketika task benar-benar mendapat giliran kerja.

#### Controller staff

- `app/Http/Controllers/Staff/TaskController.php` — portal staff. `index()` memberi statistik; `tasks()` menampilkan tugas pending kategori staff; `progress()` menampilkan tugas milik staff di status aktif/review/selesai. `accept()` mencatat claim, menunggu 250 ms, lalu mengunci task dan menentukan pemenang dari claim paling awal; claim di milidetik yang sama dipecahkan berdasarkan beban jam aktif terkecil lalu user ID. Pemenang masuk ke antrean aktif; event mulai kerja dicatat ketika task mendapat giliran. `show()` mengizinkan detail hanya untuk staff pemilik tugas. `updatePriority()` mengubah prioritas pada tugas aktif. `storeActivityLog()` menerima waktu dan pesan update bertanggal; `submitForReview()` menghitung jam aktual, mengosongkan sisa dan mengubah status; `complete()` mengakhiri review dan dapat menyelesaikan proyek jika semua task selesai. Mutasi penting dibungkus transaksi dan memeriksa kepemilikan lagi.

#### Controller customer

- `app/Http/Controllers/Customer/CustomerRequestController.php` — membangun form beserta preview estimasi untuk kategori/klasifikasi. `store()` memvalidasi identitas dan pilihan pengajuan, memastikan proyek modifikasi milik customer, membuat/memperbarui proyek serta task awal, menyimpan kategori dari proyek, token idempotensi, lampiran/module bila dipilih dan log `submitted`. `index()` hanya mengambil tugas milik customer, memuat relasi timeline, filter, status dan estimasi untuk dashboard/tracking.

#### Controller umum dan autentikasi

- `app/Http/Controllers/Controller.php` — kelas dasar controller Laravel.
- `app/Http/Controllers/ProfileController.php` — halaman edit profil, update menggunakan `ProfileUpdateRequest`, hapus akun setelah konfirmasi password; logout dan hapus data sesi terkait.
- `app/Http/Controllers/ModuleDocumentController.php` — daftar/upload/update/hapus file dokumen modul serta stream file privat. `authorizeDocument()` menerapkan role/ownership sebelum akses file; validasi tipe/ukuran mencegah file sembarang.
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php` — tampilkan/login/logout, autentikasi dari `LoginRequest`, regenerasi session, redirect dashboard.
- `app/Http/Controllers/Auth/RegisteredUserController.php` — halaman dan aksi registrasi Breeze; buat akun customer sesuai validasi implementasi.
- `app/Http/Controllers/Auth/PasswordResetLinkController.php` — kirim email tautan reset password.
- `app/Http/Controllers/Auth/NewPasswordController.php` — validasi token dan simpan password baru.
- `app/Http/Controllers/Auth/PasswordController.php` — ubah password user login.
- `app/Http/Controllers/Auth/ConfirmablePasswordController.php` — minta dan periksa ulang password untuk aksi sensitif.
- `app/Http/Controllers/Auth/EmailVerificationPromptController.php` — arahkan user terverifikasi atau tampilkan halaman pemberitahuan verifikasi.
- `app/Http/Controllers/Auth/VerifyEmailController.php` — menandai email terverifikasi melalui link bertanda tangan.
- `app/Http/Controllers/Auth/EmailVerificationNotificationController.php` — kirim ulang notifikasi verifikasi dengan pembatasan request.

### 3.4 Service dan command: mekanisme bisnis

- `app/Services/WorkHourCalculator.php` — sumber utama perhitungan jam/tanggal. `rescheduleStaffQueue()` dan `rescheduleAllStaffQueues()` menyusun ulang tanggal semua task aktif dengan sisa jam saat ini; keduanya dipakai setelah perubahan antrean, kapasitas staff, atau kalender libur. `hoursForClassification()` mengambil mapping dinamis model klasifikasi. `calculateSchedule()` menjumlahkan `remaining_hours` task pending/in-progress staff di semua kategori; task review/selesai tidak menambah antrian. `calculate()` memakai kapasitas sisa hari ini dari waktu Jakarta saat hitung (sebelum 08:00 kapasitas penuh; pukul 16:00 atau sesudahnya mulai hari kerja berikutnya), menggeser jam antrean, membawa kapasitas sisa ke task berikutnya, lalu melompati weekend dan tanggal dalam `holidays`. `customerEstimate()` dan `previewCategoryEstimate()` menghasilkan rentang estimasi bagi customer dengan memperhitungkan beban staff yang cocok dan tugas pending tanpa staff. `getMonthlyEffectiveHours()` menghitung weekday bulan itu dikurangi hari libur, dikali jam efektif harian. `effectiveHoursBetween()` membatasi durasi ke 08:00–16:00 dan mengecualikan akhir pekan/libur, lalu mempro-ratakan menurut kapasitas staff. `actualHoursForTask()` menentukan rentang dari event `work_started` ke `review_requested`/`completed`.
- `app/Services/TaskActivityLogger.php` — satu pintu untuk membuat `task_activity_logs`; menyimpan actor nullable, jenis, pesan dan waktu Jakarta jika tidak diberi waktu eksplisit. Digunakan controller dan command agar timeline punya format konsisten.
- `app/Console/Commands/AutoDeductTaskHours.php` — command `tasks:auto-deduct`. Hanya beroperasi pada slot 09–16 hari kerja. Memilih staff dengan task `in_progress`; dalam transaksi dan lock staff/task, mencegah pengulangan slot jam yang sama lewat automatic `work_logs`. Kapasitas per slot adalah `daily_effective_hours / 8` jam, dialirkan berurutan ke task. Catatan otomatis masuk ke work log dan timeline; task yang habis pindah ke `in_review` (tidak otomatis completed), actual hours disimpan. Proyek ditandai selesai bila seluruh task completed.
- `app/Console/Commands/SyncHolidaysCommand.php` — command `holidays:sync {year?}`. Mencoba API utama, memilih hanya hari nasional valid untuk tahun diminta, lalu fallback ke kalender GitHub bila request/format/data valid gagal. Data di-upsert berdasarkan tanggal agar tidak duplikat. HTTP timeout/retry dan tahun diperiksa.

### 3.5 Model Eloquent dan hubungan

- `app/Models/User.php` — model autentikasi, mass assignment/casts password dan jam harian; relasi kategori many-to-many, proyek customer, task yang ditugaskan dan work log. Event model menyinkronkan kategori legacy `category_id` ke pivot bila kolom lama berubah.
- `app/Models/Category.php` — kategori layanan; relasi staff pivot, proyek dan task.
- `app/Models/Project.php` — proyek milik customer dan satu kategori, mempunyai banyak task.
- `app/Models/Task.php` — entitas kerja dan konstanta lifecycle `pending`, `in_progress`, `in_review`, `completed`. Hook saving mengisi estimate/remaining hours dari klasifikasi dan jadwal staff, menjaga jam tersisa ketika estimate berubah, mengosongkan tanggal jika unassigned; relasi project/category/module/document/staff/logs dan label status.
- `app/Models/Holiday.php` — tanggal libur dengan cast tanggal.
- `app/Models/WorkLog.php` — catatan konsumsi jam tugas (tanggal, jam, notes) dan relasi staff/task.
- `app/Models/TaskActivityLog.php` — event timeline dengan label manusiawi, timestamp cast dan relasi actor/task.
- `app/Models/ClassificationEstimate.php` — nilai jam yang dapat diedit untuk klasifikasi; `hoursMap()` membaca cache satu jam dan menyediakan nilai default bila belum tersimpan.
- `app/Models/Module.php` — daftar nama modul fitur.
- `app/Models/ModuleDocument.php` — dokumen yang diunggah user, nama asli/path dan relasi uploader.

### 3.6 Request validation dan view component PHP

- `app/Http/Requests/Auth/LoginRequest.php` — validasi email/password, throttling login, autentikasi dan key pembatasan berdasarkan email/IP.
- `app/Http/Requests/ProfileUpdateRequest.php` — aturan update nama/email dan pengecualian unique untuk user yang sedang login.
- `app/View/Components/AppLayout.php` — komponen layout untuk halaman setelah login, merender `layouts.app`.
- `app/View/Components/GuestLayout.php` — komponen layout halaman guest/auth, merender `layouts.guest`.

### 3.7 Blade views: halaman dan bagian UI

Layout dan halaman dasar:

- `resources/views/layouts/app.blade.php` — kerangka halaman login: head/Vite, navigasi, header slot, konten utama.
- `resources/views/layouts/guest.blade.php` — kerangka layar login/registrasi tanpa navigasi portal.
- `resources/views/layouts/navigation.blade.php` — navigasi bersama dan menu responsif; link portal dibuat berdasar role.
- `resources/views/welcome.blade.php` — landing page publik.
- `resources/views/dashboard.blade.php` — fallback dashboard setelah redirect role; biasanya mengarahkan atau memberi tautan portal.

Admin:

- `resources/views/admin/dashboard.blade.php` — ringkasan metrik admin dan beban staff/review.
- `resources/views/admin/categories/index.blade.php` — daftar, filter, tambah/edit/hapus kategori.
- `resources/views/admin/staff/index.blade.php` — daftar staff, form data, multi-select kategori, kapasitas jam harian, edit/hapus.
- `resources/views/admin/holidays/index.blade.php` — kalender dan tabel libur; form manual, filter, navigasi bulan/tahun dan tombol sync.
- `resources/views/admin/work-hours/index.blade.php` — konfigurasi estimasi jam per klasifikasi dan tampilan kapasitas aktual bulan berjalan.
- `resources/views/admin/tasks/index.blade.php` — board lintas kategori, detail/aktivitas dan assignment task pending; preview AJAX dapat menampilkan tanggal untuk kandidat staff.
- `resources/views/admin/partials/sidebar.blade.php` — sidebar navigasi admin.

Staff:

- `resources/views/staff/dashboard.blade.php` — kartu statistik tugas tersedia, antrean sendiri, review dan selesai.
- `resources/views/staff/tasks/index.blade.php` — halaman daftar tugas masuk atau tugas milik staff, dengan filter/sort, accept, aksi status, detail dan log.
- `resources/views/staff/tasks/show.blade.php` — detail internal milik staff yang ditugaskan: konteks proyek, timeline, form update dengan waktu, submit review/complete sesuai status.
- `resources/views/staff/partials/sidebar.blade.php` — navigasi dashboard, tugas masuk, progres.
- `resources/views/staff/partials/task-detail-modal.blade.php` — modal detail yang dipakai beberapa daftar (juga dipakai customer untuk detail pengajuan).
- `resources/views/staff/partials/task-log-modal.blade.php` — modal linimasa log aktivitas.

Customer dan dokumen:

- `resources/views/customer/form.blade.php` — form pengajuan, pilihan kategori/jenis proyek dan klasifikasi, field tambahan request serta opsi dokumen/module; menampilkan preview estimasi.
- `resources/views/customer/requests.blade.php` — daftar pengajuan milik customer, pencarian/filter/sort, status, estimasi dan modal timeline/tracking di halaman yang sama.
- `resources/views/module-documents/index.blade.php` — pengelolaan input modul dan upload dokumen oleh user yang berhak.

Profil dan autentikasi:

- `resources/views/profile/edit.blade.php` — komposisi halaman pengaturan profil.
- `resources/views/profile/partials/update-profile-information-form.blade.php` — form nama/email.
- `resources/views/profile/partials/update-password-form.blade.php` — form password.
- `resources/views/profile/partials/delete-user-form.blade.php` — konfirmasi hapus akun.
- `resources/views/auth/login.blade.php`, `register.blade.php`, `forgot-password.blade.php`, `reset-password.blade.php`, `confirm-password.blade.php`, `verify-email.blade.php` — layar Breeze untuk autentikasi/reset/verifikasi.

Blade components yang dipakai ulang di `resources/views/components/`:

- `application-logo.blade.php` — logo aplikasi.
- `primary-button.blade.php`, `secondary-button.blade.php`, `danger-button.blade.php` — gaya tombol berdasarkan aksi.
- `text-input.blade.php`, `input-label.blade.php`, `input-error.blade.php` — field form dan pesan validasi.
- `nav-link.blade.php`, `responsive-nav-link.blade.php` — link navigasi desktop/mobile dengan status aktif.
- `dropdown.blade.php`, `dropdown-link.blade.php` — menu dropdown Alpine.
- `modal.blade.php` — modal reusable.
- `flash-messages.blade.php` — pesan sukses/error/info dari session.
- `auth-session-status.blade.php` — status session auth seperti email reset terkirim.

### 3.8 Frontend source dan public

- `resources/css/app.css` — directive Tailwind dan style global aplikasi.
- `resources/js/app.js` — entry frontend, memuat bootstrap dan Alpine.
- `resources/js/bootstrap.js` — konfigurasi Axios/CSRF dan bootstrap module.
- `public/index.php` — front controller HTTP Laravel.
- `public/robots.txt` — aturan crawler.
- `public/favicon.ico` — favicon.
- `public/build/` (jika terbentuk) — output Vite; bukan sumber yang diedit manual.

### 3.9 Database migrations, factory, dan seeder

Semua migration dijalankan berurutan menurut timestamp; jangan hapus tiga migration Laravel inti users/cache/jobs.

- `database/migrations/0001_01_01_000000_create_users_table.php` — users dan autentikasi; kemudian kolom role, kapasitas harian/legacy category ditambahkan oleh perubahan terkait.
- `database/migrations/0001_01_01_000000_create_categories_table.php` — kategori layanan (dibuat sebelum FK kategori lain).
- `database/migrations/0001_01_01_000001_create_cache_table.php` — cache database Laravel.
- `database/migrations/0001_01_01_000002_create_jobs_table.php` — jobs, batches, failed jobs.
- `2026_12_02_000001_create_holidays_table.php` — tanggal dan deskripsi libur unik.
- `2026_12_02_000002_create_projects_table.php` — customer, kategori dan data proyek.
- `2026_12_02_000003_create_tasks_table.php` — task, klasifikasi, staff, status, estimasi dan tanggal.
- `2026_12_02_000004_add_in_review_status_to_tasks.php` — memperluas status task agar mendukung review.
- `2026_12_02_000004_create_work_logs_table.php` — pencatatan jam tugas.
- `2026_12_02_000005_create_task_claims_table.php` — claim sementara unik task/staff dengan requested timestamp presisi mikrodetik.
- `2026_12_03_000001_create_task_activity_logs_table.php` — timeline event, actor nullable dan waktu.
- `2026_12_03_000002_start_previously_assigned_pending_tasks.php` — data lama yang telah assigned tetapi pending disesuaikan ke mekanisme mulai kerja langsung, termasuk event relevan.
- `2026_12_03_000003_add_actual_hours_to_tasks.php` — kolom durasi aktual.
- `2026_12_04_000001_add_submission_token_to_tasks_table.php` — token untuk mencegah pengajuan ganda saat form dikirim ulang.
- `2026_12_04_000002_add_priority_to_task_activity_logs_table.php` — penambahan skema terkait evolusi prioritas aktivitas.
- `2026_12_04_000003_move_priority_to_tasks_table.php` — memindahkan nilai prioritas ke task.
- `2026_12_07_000001_create_modules_and_extend_customer_requests.php` — tabel modules dan kolom tambahan permintaan customer (jenis/tingkat kebutuhan dan relasi modul sesuai migration).
- `2026_12_08_000001_expand_task_classifications.php` — mengubah/menyediakan klasifikasi minor, standar, besar.
- `2026_12_08_000001_make_staff_categories_many_to_many.php` — tabel pivot `category_user`, backfill kategori legacy staff.
- `2026_12_08_000002_create_classification_estimates_table.php` — nilai estimasi klasifikasi yang dapat dikonfigurasi.
- `2026_12_08_000003_create_module_documents_table.php` — metadata dokumen modul.
- `2026_12_08_000004_add_module_document_to_tasks_table.php` — FK dokumen pada task.
- `database/factories/UserFactory.php` — data user acak untuk test/factory; state `unverified()` menghasilkan user tanpa verifikasi email.
- `database/seeders/DatabaseSeeder.php` — membuat kategori WiFi/Web Development/Jaringan, akun demo admin/staff/customer dengan password `password`, dan beberapa libur 2026.

> Nama file migration `2026_12_08_000001_*` berulang untuk dua migration. Artisan tetap menjalankannya berdasar urutan berkas; bila membuat migration baru, gunakan timestamp unik untuk menjaga urutan deterministik.

### 3.10 Test suite

Test berfungsi sebagai contoh perilaku yang seharusnya bertahan saat kode berubah. Belum dijalankan khusus untuk pembuatan dokumen ini.

- `tests/TestCase.php` — base Laravel test case.
- `tests/Unit/WorkHourCalculatorTest.php` — uji kalkulasi antrean, weekend/libur dan klasifikasi tak dikenal.
- `tests/Unit/ExampleTest.php` — test contoh bawaan.
- `tests/Feature/AutoDeductTaskHoursTest.php` — deduksi per jam, carry capacity, weekend/libur, review saat nol dan idempotensi slot.
- `tests/Feature/SyncHolidaysCommandTest.php` — sumber utama, fallback GitHub, filter tahun dan upsert.
- `tests/Feature/ServicePortalsTest.php` — portal customer/admin/staff, ownership proyek, assignment kategori, claim arbitration, siklus review/selesai, timeline, estimasi dan kapasitas bulan.
- `tests/Feature/ProfileTest.php` — akses/update/hapus profil dan password.
- `tests/Feature/ExampleTest.php` — smoke test bawaan.
- `tests/Feature/Auth/AuthenticationTest.php` — render/login/logout dan password salah.
- `tests/Feature/Auth/RegistrationTest.php` — tampilan dan proses registrasi.
- `tests/Feature/Auth/PasswordResetTest.php` — permintaan link, layar dan reset token.
- `tests/Feature/Auth/PasswordUpdateTest.php` — update password dan konfirmasi.
- `tests/Feature/Auth/PasswordConfirmationTest.php` — konfirmasi password valid/tidak valid.
- `tests/Feature/Auth/EmailVerificationTest.php` — layar, verifikasi signed URL, hash tidak valid.

## 4. Mekanisme bisnis lengkap

### Pengajuan customer sampai task terbentuk

Customer login masuk portal dan membuat pengajuan. Controller memvalidasi token UUID, data kontak dan pilihan proyek. Untuk proyek baru sistem menentukan kategori terpilih lalu membuat project dan task awal. Untuk modifikasi server mengambil project dari daftar milik customer yang sedang login dan mewarisi kategorinya; nilai project/category dari browser tidak dipercaya tanpa cek kepemilikan. Task menyimpan klasifikasi, tipe, informasi permintaan dan log `submitted`. Token mencegah submit ulang membuat duplikat.

### Klasifikasi, antrean dan tanggal estimasi

Task menyimpan estimate awal dan remaining hours berdasarkan mapping klasifikasi di `ClassificationEstimate`. Staff hanya punya satu antrean jam lintas semua kategori yang dikuasainya. Hanya task berstatus pending/in-progress yang dihitung; task review/completed tidak menahan slot. Sistem menjadwalkan antrean secara berurutan, memakai sisa kapasitas dari hari terakhir untuk task berikutnya, melewati Sabtu/Minggu serta record holidays. Penugasan atau perubahan klasifikasi memicu pembaruan tanggal melalui hook `Task` dan `WorkHourCalculator`.

### Assignment admin dan accept staff

Admin dapat assign hanya task pending yang belum memiliki staff. Controller mengunci task/staff dan mengecek kategori pivot; penugasan mengubah task ke `in_progress` dan mencatat assignment; event mulai kerja baru ditulis ketika kapasitas staff benar-benar dialokasikan ke task. Staff melihat task pending dari kategori yang dimiliki. Saat beberapa staff mengklaim task dekat waktunya, sistem memberi jeda arbitrasi 250 ms, membaca claims pertama, lalu bila timestamp sama sampai milidetik memilih beban aktif terendah (jumlah remaining pending+in-progress), terakhir ID user terendah. Transaksi/row lock membuat hanya satu pemenang dan semua claims task dibersihkan setelah keputusan.

### Progres otomatis, update manual, dan timeline

Scheduler memanggil command pada jam 09–16; setiap tick mewakili satu jam kerja yang sudah berlalu (tick 09:00 mencatat interval 08:00–09:00). Hari non-kerja dilewati. Kapasitas staff per tick dinormalisasi: `daily_effective_hours / 8`. Command menggunakan transaksi dan work log di slot jam itu untuk idempotensi, mengalirkan kapasitas ke task aktif dalam urutan start date/id. Setiap pengurangan mencatat `work_logs` serta event `auto_progress`. Saat remaining mencapai nol status menjadi `in_review`, actual duration tersimpan, dan event review dibuat. Staff dapat menambahkan update bertimestamp sendiri selama status in-progress; event muncul di tracking customer.

Durasi aktual dihitung dari event `work_started` saat task benar-benar mulai mendapat giliran sampai event `review_requested` atau `completed`, hanya pada jam 08:00–16:00 weekday yang bukan libur. Auto-deduct membuat event mulai berdasarkan pembagian kapasitas dalam slot, termasuk saat satu task selesai di tengah slot dan kapasitas tersisa mengalir ke task berikutnya. Staff tidak dapat menambahkan update atau mengajukan review selama masih ada task lebih awal di antreannya. Submit review lebih awal tetap mencatat durasi berjalan, set remaining 0, dan memindahkan task ke review. Penyelesaian akhir hanya oleh staff yang ditugaskan, setelah review; saat semua task project complete, project berubah completed. Timeline menggunakan actor nullable sehingga event sistem tampil sebagai Sistem.

### Libur dan kapasitas bulan

Admin dapat memasukkan hari libur manual atau sinkronisasi. Command utama mengambil endpoint Cloudflare berdasarkan tahun, mengimpor hanya flag nasional yang valid dan fallback ke GitHub bila gagal atau tidak ada baris yang sah. `upsert` berdasarkan tanggal menghindari duplikasi. Kalkulator kapasitas bulanan mengurangi weekend dan hari libur tersimpan dari hari kalender bulan itu, lalu mengalikan jam efektif harian staff. Perubahan jam harian staff atau kalender libur menghitung ulang `start_date` serta `estimated_end_date` seluruh antrean aktif berdasarkan `remaining_hours` saat itu.

## 5. Catatan kesesuaian implementasi dengan aturan produk

Bagian ini penting karena kode aktif berkembang dan tidak identik dengan semua kalimat di `AGENTS.md`:

1. Klasifikasi kode aktif adalah `minor`, `standar`, `besar`; nilai default saat ini 80, 160, 240 jam. Aturan produk di `AGENTS.md` menyebut `minor`=80 dan `major`=240. Controller assignment dan halaman konfigurasi juga menerima standar/besar. Perlu keputusan pengembangan untuk menyatukan nomenklatur/angka; jangan menganggap `major` sudah menjadi klasifikasi aktif.
2. Form customer aktual punya field tambahan seperti `request_kind` regular/urgent, identitas pengaju, unit/kontak, serta module/document. Ini tambahan di atas alur ringkas new program/modification.
3. Halaman request hanya menawarkan proyek customer berstatus completed untuk modifikasi (sesuai query `form()` saat ini). Cocokkan kebutuhan produk jika modifikasi seharusnya bisa pada proyek aktif.
4. Staff board dipisah ke halaman tugas masuk dan progress. Dashboard controller task masuk hanya mengisi `incomingTasks`; daftar tugas milik staff disajikan oleh route progress.
5. Seeder aktual hanya membuat kategori WiFi, Web Development, Jaringan; belum ada Database. Akun demo ada sesuai yang didefinisikan seeder; role customer default registrasi perlu diperiksa sebelum mengubah aturan akses.
6. Scheduler mengeksekusi setiap jam dalam rentang 09 sampai 16. Menjalankan scheduler merupakan tanggung jawab konfigurasi runtime; hanya mendefinisikan schedule tidak otomatis membuat cron di host.
7. Pada halaman admin, konfigurasi jam klasifikasi dinamis tersimpan di tabel khusus; ini lebih fleksibel dari nilai tetap pada ketentuan awal.

## 6. Skema relasi secara ringkas

```text
users (role)
  | customer_id                    staff_id
  v                                  v
projects ---- category ---- category_user ---- users(staff)
  |
  +---- tasks ---- work_logs
          |  \---- task_activity_logs ---- users(actor)
          |  \---- modules / module_documents
          +---- task_claims (sementara)

holidays -> dipakai kalkulator dan auto-deduct
classification_estimates -> jam estimasi tiap klasifikasi
```

## 7. Panduan perubahan kode

- Perubahan endpoint: edit `routes/web.php`, lalu controller dan view terkait; pertahankan middleware role dan named route.
- Perubahan aturan jam/tanggal: pusatkan di `WorkHourCalculator`, bukan menyalin rumus di Blade/controller.
- Perubahan status/timeline: gunakan konstanta `Task`, cek pemilik task pada server, simpan perubahan dalam transaksi dan catat lewat `TaskActivityLogger`.
- Perubahan skema: buat migration baru dengan timestamp unik, foreign key/index/unique sesuai relasi, jangan menghapus migration Laravel users/cache/jobs.
- Perubahan klasifikasi: selaraskan migration, `ClassificationEstimate`, controller, view, validasi, seeder/test dan dokumentasi.
- Perubahan UI: edit Blade di `resources/views`, style/JS di `resources/css`/`resources/js`, lalu build Vite.
- Rahasia dan koneksi mesin lokal tetap di `.env`; jangan masukkan nilai tersebut ke dokumentasi atau Git.
- Bila mengubah migration/seeder, aturan repository meminta menjalankan migrate fresh hanya setelah database target dipastikan database development yang benar karena perintah menghapus seluruh tabel.

## 8. Cara membaca alur paling cepat

1. Mulai dari `routes/web.php` untuk URL dan proteksi role.
2. Ikuti controller yang dituju untuk validasi dan query.
3. Buka model terkait untuk field, relasi, casts dan hook.
4. Untuk penjadwalan baca `WorkHourCalculator`; untuk log baca `TaskActivityLogger`.
5. Buka Blade yang dikembalikan controller untuk tampilan dan interaksi.
6. Untuk perubahan otomatis lihat `routes/console.php` dan command terkait.
7. Lihat migration untuk sejarah bentuk tabel, seeder untuk akun demo dan test untuk contoh perilaku.




