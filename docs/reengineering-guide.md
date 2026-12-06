# Panduan Re-engineering RecipeManager

Panduan ini menjelaskan **apa saja yang di-re-engineer**, **kenapa**, dan **bagaimana mengerjakannya**. Gambaran arsitektur sebelum/sesudah ada di [architecture-reengineering.md](architecture-reengineering.md); acuan tampilan ada di [Figma](https://www.figma.com/design/2DC9bIPRwr1bEOTOzCo0Nz/Untitled?node-id=0-1).

**Acuan kode.** Semua pekerjaan berbasis branch **`release-version`**, dan semua PR diarahkan ke sana. `main` 3 commit lebih maju; perubahan itu di luar cakupan (lihat risiko di [architecture-reengineering.md](architecture-reengineering.md) bagian 7).

**Pembingkaian.** Tahap 0 dan 1 adalah **re-engineering**: memperbaiki struktur dan kemampuan dipelihara tanpa mengubah perilaku. Tahap 2 dan 3 adalah **evolusi** di atas fondasi itu: perubahan kebutuhan (bahasa) dan peningkatan tampilan serta fitur dashboard.

## Daftar isi

1. [Aturan umum](#1-aturan-umum)
   - [1.1 Risiko dan rollback](#11-risiko-dan-rollback)
   - [1.2 Menjalankan dengan Laragon](#12-menjalankan-dengan-laragon)
2. [Tahap 0: Baseline dan perbaikan kualitas](#2-tahap-0-baseline-dan-perbaikan-kualitas)
3. [Tahap 1: Refactor](#3-tahap-1-refactor)
4. [Tahap 2: Bahasa English dan Indonesia](#4-tahap-2-bahasa-english-dan-indonesia)
5. [Tahap 3: Redesain UI sesuai Figma](#5-tahap-3-redesain-ui-sesuai-figma)
6. [Checklist](#6-checklist)

## 1. Aturan umum

- **Lingkungan:** DDEV adalah standar proyek (AGENTS.md): `ddev artisan`, `ddev composer`, `ddev npm`. Anggota yang memakai Laragon mengikuti [§1.2](#12-menjalankan-dengan-laragon); hasil akhir tetap divalidasi CI dengan MariaDB.
- **Setelah setiap perubahan:** jalankan ketiga perintah di bawah. Kalau ada yang gagal, perbaiki lalu ulang dari awal.

  ```bash
  ddev composer test
  ddev composer pint
  ddev composer phpstan
  ```

  `composer pint` **memperbaiki file secara otomatis**. Sesudahnya periksa `git status` dan batalkan (`git restore <file>`) perubahan pada file yang bukan bagian item yang sedang dikerjakan.

- **Tidak ada package baru** dan **tidak ada lapisan baru** (`app/Actions`, repository). Logika dipindah ke model atau service yang sudah ada.
- **Foto resep tetap di disk privat `recipes`**, dilayani lewat route `recipes.photo`. Jangan pindahkan ke `public/`.
- **Setiap perubahan fungsional wajib punya test** di `tests/Feature`, memakai factory.
- **Satu item, satu commit.** Kode item (misalnya `R3`) ditulis di pesan commit, dengan kalimat yang spesifik, misalnya `R3: pindahkan syncAlternatives ke Ingredient`. Hindari pesan seperti `update` atau `fix bug`.
- **Tulis dampak sebelum mengubah.** Untuk tiap item, catat di deskripsi PR: file dan pemanggil yang terdampak, test yang relevan, dan risikonya (lihat baris **Dampak** pada tiap item).
- **Urutan tahap tidak boleh dibalik:** 0 → 1 → 2 → 3. Refactor membuat layout dan komponen Blade yang jadi fondasi redesain.

| Tahap | Mengubah perilaku? | Mengubah tampilan? | Jenis perubahan (EPL 1) |
|---|---|---|---|
| 0. Baseline & kualitas | Tidak (CI dan setup baru) | Tidak | Korektif dan preventif |
| 1. Refactor | Tidak (kecuali R4, perbaikan bug) | Tidak | Preventif (R4 korektif) |
| 2. Bahasa | Ya | Teks saja | Adaptif |
| 3. Redesain UI | Sedikit (dashboard) | Ya | Perfektif |

### 1.1 Risiko dan rollback

| Risiko | Pencegahan | Pemulihan |
|---|---|---|
| Perilaku berubah tanpa disengaja | Test penjaga dijalankan sebelum dan sesudah tiap item | `git revert <commit item>` (satu item satu commit memungkinkan ini) |
| Data pengguna berubah (L6) | Backup sebelum menjalankan migration di lingkungan berisi data: `ddev export-db --file=backup.sql.gz` (Laragon: export lewat HeidiSQL) | Pulihkan dari backup; migration tidak dapat membalik nilai lama secara otomatis |
| Kode gagal test ter-deploy | Job `deploy` memakai `needs: quality` (Q5) | Revert commit, lalu deploy ulang |
| Konflik file bersama (`AppPanelProvider.php`, `vite.config.js`, `resources/css/app.css`) | Satu pemilik per file; sinkron dengan `release-version` secara berkala | Resolusi merge terkontrol |

### 1.2 Menjalankan dengan Laragon

**Persiapan (sekali saja)**

1. Buka Laragon, klik **Start All**.
2. Lewat tombol **Database** (HeidiSQL), buat:
   - database `recipemanager` untuk aplikasi;
   - database `db_testing` untuk test;
   - user MySQL `db` dengan password `db` yang punya akses penuh ke `db_testing`.
3. Tambahkan baris `127.0.0.1 db` ke file hosts (Laragon → Menu → Tools → Edit hosts).

   Dengan langkah 2 dan 3, setelan database di `phpunit.xml` (host `db`, user `db`, database `db_testing`) bisa dipakai **tanpa mengubah file itu**.
4. Isi `.env` lokal (tidak di-commit):

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=recipemanager
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. Jalankan `php artisan key:generate` (bila `APP_KEY` kosong), `php artisan migrate --seed`, lalu `npm run build`.

**Perintah setara**

| DDEV | Laragon |
|---|---|
| `ddev composer test` | `composer test` |
| `ddev composer pint` | `composer pint` |
| `ddev composer phpstan` | `composer phpstan` |
| `ddev artisan <perintah>` | `php artisan <perintah>` |
| `ddev npm run build` | `npm run build` |
| `ddev export-db --file=backup.sql.gz` | Export database lewat HeidiSQL (tombol **Database** di Laragon) |

**Catatan**

- **Jangan pakai `npm run dev` atau `composer dev`.** `vite.config.js` mengambil alamat aset dari `DDEV_PRIMARY_URL`; tanpa DDEV, browser mencoba memuat CSS/JS dari `undefined:5173` sehingga tampilan rusak. Pakai `npm run build` dan pastikan tidak ada file `public/hot`.
- **Akses aplikasi:** `php artisan serve`, lalu buka `http://127.0.0.1:8000`.
- **Data demo:** `php artisan migrate:fresh --seed` mengisi data sesuai Figma: 12 resep Indonesia (4 dengan foto), cookbook "Family Sunday" (publik), "Lebaran table" dan "Weeknight dinners" (privat), serta 3 undangan pending. Akun: `ratna@example.com`, `dimas@example.com`, `sari@example.com`, dan admin dari `MAIL_FROM_ADDRESS`; semua berpassword `password`. Isi resep ada di `database/seeders/data/recipes.php`, fotonya di `database/seeders/photos/`. Seeder aman dijalankan ulang tanpa menggandakan data.
- **Email:** dengan `MAIL_MAILER=log`, email undangan ditulis ke `storage/logs/laravel.log`.
- **MySQL vs MariaDB:** Laragon memakai MySQL 8, sedangkan DDEV dan CI memakai MariaDB. Bila sebuah test hanya gagal di salah satu, catat di deskripsi PR; CI menjadi acuan akhir.

## 2. Tahap 0: Baseline dan perbaikan kualitas

**Tujuan:** titik awal hijau dan bisa dipasang ulang dari nol, supaya setiap kerusakan sesudahnya pasti berasal dari perubahan kita, dan CI menjaga semuanya.

| # | Pekerjaan | File | Jenis |
|---|---|---|---|
| Q1 | Jalankan `ddev composer test` dan `ddev composer phpstan`, catat angkanya, serta kumpulkan data prioritas (LOC dan churn file kandidat) ke `architecture-reengineering.md` bagian 3.2, 3.3, dan 6, serta baris Q1–Q2 di peta perubahan (bagian 5) | — | Preventif |
| Q2 | Perbaiki semua test gagal dan error PHPStan | sesuai hasil Q1 | Korektif |
| Q3 | Migration portabel | `database/migrations/2021_01_26_184911_add_author_id_to_ratings_table.php` | Korektif |
| Q4 | `.env.example` selaras DDEV | `.env.example` | Korektif |
| Q5 | CI untuk test, Pint, dan PHPStan; deploy hanya jalan kalau lulus | `.forgejo/workflows/tests.yml` (baru), `.forgejo/workflows/deploy.yml` | Preventif |

### Q1. Baseline dan dasar prioritas

Catat angka awal di branch dasar **sebelum** mengubah apa pun:

```bash
ddev composer test
ddev composer phpstan

# file yang paling sering berubah (churn)
git log release-version --format= --name-only | sort | uniq -c | sort -rn | head -15

# ukuran file kandidat refactor
find app -name 'RecipeForm.php' -exec wc -l {} +
find app -name 'RecipeController.php' -exec wc -l {} +
wc -l resources/views/recipes/index.blade.php resources/views/recipes/show.blade.php
```

Angka LOC dan churn awal sudah tercatat di `architecture-reengineering.md` bagian 3.3; Q1 tinggal memastikan hasil test dan PHPStan, lalu memperbarui tabel bila ada yang berbeda. Prioritas R1–R8 mengikuti ukuran, kerumitan, dan frekuensi perubahan, bukan hanya kesan visual.

**Hasil Q1 menentukan besar Q2.** Jangan mulai Q2 atau tahap 1 sebelum hasil Q1 dibahas tim.

**Hasil Q1 (2026-12-06, Laragon, `release-version`):**

| Perintah | Hasil |
|---|---|
| `composer test` | 216 lulus, 0 gagal, 634 assertion, 53,03 detik |
| `composer phpstan` | 0 error (214 file) |

Angka awal tim (70 gagal, 163 lulus, 1 error PHPStan) tidak terulang di `release-version`; kemungkinan angka itu diambil dari `main` atau lingkungan lain.

### Q2. Memperbaiki test gagal dan error PHPStan

Menurut Q1, di Laragon tidak ada test gagal maupun error PHPStan, jadi Q2 tidak punya pekerjaan lokal. Yang tersisa: setelah Q5 jalan, pastikan hasil yang sama di CI (MariaDB). Kalau ada yang gagal di sana atau di DDEV, kerjakan per **penyebab**, bukan per test:

1. **Kelompokkan** test yang gagal dari keluaran `composer test` (pesan error yang sama biasanya satu penyebab). Simpan daftarnya di deskripsi PR Q2.
2. **Tentukan jenis tiap kelompok:**

   | Jenis | Contoh | Tindakan |
   |---|---|---|
   | Lingkungan | koneksi database, tabel tidak ada, `APP_KEY` kosong | Perbaiki setup (bukan kode); catat di §1.2 bila khusus Laragon |
   | Test usang | test masih mengharapkan fitur yang sudah dihapus (misalnya rating) atau teks lama | Sesuaikan atau hapus test, dengan alasan di pesan commit |
   | Bug nyata | kode aplikasi salah | Perbaiki kode; test tidak boleh diubah supaya lulus |

3. **Satu penyebab, satu commit**, misalnya `Q2: perbaiki factory Recipe yang masih memakai kolom user_id`.
4. **Jangan** mematikan test (`markTestSkipped`, menghapus assertion) hanya supaya hijau. Kalau terpaksa, tulis alasannya dan catat sebagai follow-up.
5. PHPStan: perbaiki error di kode. Menambah `ignoreErrors` di `phpstan.neon` hanya boleh dengan alasan tertulis.

Q2 selesai bila `composer test` 0 gagal dan `composer phpstan` 0 error. Catat angka akhirnya di tabel metrik `architecture-reengineering.md` bagian 6.

### Q3. Migration portabel

**Masalah.** Migration ini memakai `UPDATE ... INNER JOIN ... SET`, sintaks khusus MySQL/MariaDB, sehingga `migrate:fresh` gagal di SQLite.

**Solusi.** Ganti dengan subquery yang jalan di semua database:

```php
DB::statement('
    UPDATE ratings
    SET author_id = (SELECT authors.id FROM authors WHERE authors.user_id = ratings.user_id)
    WHERE EXISTS (SELECT 1 FROM authors WHERE authors.user_id = ratings.user_id)
');
```

Hasilnya sama. Database yang sudah pernah menjalankan migration ini tidak terpengaruh.

**Cek.** `ddev artisan migrate:fresh --seed` berhasil.

**Catatan implementasi.** Saat dicoba di SQLite, `migrate:fresh` juga gagal di migration lain, jadi cakupan Q3 diperluas:
- `UPDATE ... INNER JOIN` yang sama di `2025_12_29_172614_add_author_id_to_users_table.php` dan di `down()` empat migration `2025_12_29_*_drop_user_id_from_*` (memakai `MIN(...)` agar subquery selalu satu baris);
- `2025_12_26_172822_remove_slug_columns.php`: `dropUnique(['slug'])` sebelum `dropColumn`;
- `2026_09_12_120000_add_unique_index_to_recipe_tag_table.php`: `DROP TEMPORARY TABLE` menjadi `DROP TABLE`.

### Q4. `.env.example` selaras DDEV

Isi default diganti agar cocok dengan `.ddev/config.yaml` (project `RecipeManager`, MariaDB):

```dotenv
APP_NAME=RecipeManager
APP_URL=https://recipemanager.ddev.site

DB_CONNECTION=mariadb
DB_HOST=db
DB_PORT=3306
DB_DATABASE=db
DB_USERNAME=db
DB_PASSWORD=db
```

**Catatan Laragon.** Pengguna Laragon tidak memakai nilai ini di `.env` lokalnya (lihat §1.2). `.env.example` tetap mengikuti DDEV karena itu standar proyek.

**Catatan HTTP/HTTPS.** `APP_URL` memakai `https://` hanya jika sertifikat lokal DDEV sudah dipercaya (`mkcert -install`). Jika `ddev describe` hanya menampilkan URL `http://`, pakai `http://recipemanager.ddev.site` di `.env` lokal Anda (file `.env` tidak ikut di-commit). Pada kondisi HTTP, server Vite perlu `origin` dengan port HTTP `5172` (port 5173 hanya untuk HTTPS di router DDEV); jika halaman tampil tanpa CSS, perbaiki konfigurasi lokal ini dan jangan campur ke commit item.

### Q5. CI

- `.forgejo/workflows/tests.yml` berjalan di setiap push dan pull request, termasuk ke `release-version`:
  - `runs-on: docker` (sama dengan `deploy.yml`), dengan job berjalan di container image PHP 8.4 yang sudah berisi Composer dan ekstensi `pdo_mysql`, `intl`, `gd`, `zip`;
  - service MariaDB bernama `db` dengan database `db_testing`, user `db`, password `db`, supaya cocok dengan `phpunit.xml` tanpa override;
  - langkah: checkout → `composer install --no-interaction` → `cp .env.example .env` → `php artisan key:generate` → `composer test` → `./vendor/bin/pint --test` → `composer phpstan`.
  - Bila image PHP siap pakai tidak tersedia di runner, pakai image `php:8.4-cli` lalu pasang ekstensi dan Composer di langkah awal. Pastikan dulu image apa yang diizinkan runner Forgejo tim.
- `deploy.yml` mendapat job `quality` dengan langkah yang sama, dan job `deploy` diberi `needs: quality`, sehingga kode yang gagal test tidak pernah ter-deploy.
- **Catatan.** `deploy.yml` hanya berjalan saat push ke `main`. Selama re-engineering di `release-version`, gerbang yang aktif adalah `tests.yml`; `needs: quality` baru berpengaruh saat hasilnya digabung ke `main`.

## 3. Tahap 1: Refactor

| Kode | Item | File utama | Smell → refactoring | Test penjaga |
|---|---|---|---|---|
| R1 | Policy lookup bersama | `app/Policies/*Policy.php` | Duplicate Code → Extract Superclass (padanan) | `LookupResourceAuthorizationTest` |
| R2 | Visibilitas resep satu pintu | `RecipePolicy`, `RecipeController` | Duplicate Code → Extract Method (padanan) | `RecipeVisibilityTest`, `PublicRecipesViewTest` |
| R3 | Logika bahan ke model `Ingredient` | `RecipeForm`, `Ingredient`, `Recipe` | Large Class, Feature Envy → Move Method | `IngredientAlternativesTest`, `RecipeIngredientMoveTest` |
| R4 | Hapus foto setelah save (bug) | `EditRecipe`, `Recipe` | Perbaikan bug | test baru |
| R5 | Resolusi impor ke service | `ImportRecipe`, `RelationResolver` | Long Method → Extract Method (pindah ke service) | `RecipeJsonImportTest`, `ImportRecipePageTest` |
| R6 | Filter resep ke scope model | `RecipeController`, `Recipe` | Long Method → Extract Method | `PublicRecipesViewTest` |
| R7 | Pagination ke view | `RecipeController`, `recipes/index.blade.php` | Tanggung jawab bercampur → Move Method ke view (padanan) | `PublicRecipesViewTest` |
| R8 | Layout dan komponen Blade | `resources/views/recipes/*` | Duplicate Code → Extract layout dan komponen (padanan) | `PublicRecipesViewTest`, `PublicRecipeIngredientsTest`, `LocaleSwitchingTest` |

Jalankan test penjaga **sebelum** mengubah kode, lalu lagi sesudahnya. Bila perilaku yang dites ternyata tidak punya test, tulis test yang mencatat perilaku saat ini lebih dulu (characterization test), baru ubah kodenya.

### R1. Policy lookup bersama

**Masalah.** Lima policy (Category, Food, IngredientAttribute, Tag, Unit) isinya identik. Bedanya hanya relasi yang dicek saat menghapus, dan cek itu memuat seluruh relasi ke memori:

```php
return $user->admin && $tag->recipes->isEmpty(); // sebelum
```

**Solusi.** Buat kelas abstrak `app/Policies/LookupPolicy.php` berisi semua method. Subclass hanya mengisi `isInUse()` dengan satu query `EXISTS`:

```php
abstract class LookupPolicy
{
    abstract protected function isInUse(Model $model): bool;

    public function delete(User $user, Model $model): bool
    {
        return $user->admin && ! $this->isInUse($model);
    }
    // before, viewAny, view, create, update, restore, forceDelete dipindah apa adanya
}

class TagPolicy extends LookupPolicy
{
    protected function isInUse(Model $model): bool
    {
        // Tipe lain dianggap "masih dipakai" supaya tidak pernah ikut terhapus.
        return ! $model instanceof Tag || $model->recipes()->exists();
        // Category: recipes(); Food, Unit, IngredientAttribute: ingredients()
    }
}
```

- Nama kelas tidak berubah, jadi auto-discovery Laravel tetap jalan.
- **Wajib pakai `instanceof`.** `Model` tidak punya method `recipes()` atau `ingredients()`, jadi tanpa pengecekan tipe PHPStan akan menolak kodenya. Jangan mempersempit tipe parameter di subclass (`Tag $model`), karena itu melanggar aturan pewarisan PHP.

**Dampak.** Lima policy dan resource Filament yang memanggil otorisasi hapus. Risiko: aturan hapus berubah jika relasi yang dicek salah. Test: `LookupResourceAuthorizationTest`.

### R2. Visibilitas resep satu pintu

**Masalah.** `RecipeController::show()` dan `photo()` sama-sama menulis ulang aturan visibilitas:

```php
abort_unless(user()?->can('view', $recipe) ?? $recipe->isPublished(), 404); // sebelum
```

**Solusi.** `RecipePolicy::view(?User $user, Recipe $recipe)` menerima tamu (`null` → `$recipe->isPublished()`), lalu controller cukup memanggil:

```php
abort_unless(Gate::allows('view', $recipe), 404); // sesudah
```

Tetap **404**, bukan 403, supaya keberadaan resep privat tidak bocor.

**Dampak.** `show()`, `photo()`, dan semua pemanggil `view` pada resep. Risiko utama: resep privat atau fotonya terlihat tamu. Test: `RecipeVisibilityTest`, `PublicRecipesViewTest`.

### R3. Logika bahan ke model `Ingredient`

**Masalah.** `RecipeForm.php` (524 baris) berisi logika domain: `syncAlternatives()`, aksi pindah grup, dan `nextPositionIn()`. Logika ini tidak bisa dipakai ulang, tidak bisa dites tanpa form, dan berjalan tanpa transaksi.

**Solusi.**
- `Ingredient::syncAlternatives(array $rows)` dan `Ingredient::moveToGroup(?int $groupId)`, keduanya dalam `DB::transaction`.
- `Recipe::nextIngredientPosition(?int $groupId)`.
- Form hanya memanggil method tersebut. Aksi pindah grup tetap memvalidasi bahwa grup milik resep yang sama.

**Test baru** `tests/Feature/IngredientModelTest.php`: sync menambah/mengubah/menghapus alternatif dengan posisi berurutan; move ikut memindah alternatif dan posisi baru = terakhir + 1.

**Dampak.** Form resep di admin, model `Ingredient` dan `Recipe`. Risiko: urutan posisi dan alternatif bahan berubah; validasi "grup milik resep yang sama" hilang. Test: `IngredientAlternativesTest`, `RecipeIngredientMoveTest`, `IngredientModelTest`.

### R4. Hapus foto setelah save (perbaikan bug)

**Masalah.** `EditRecipe::mutateFormDataBeforeSave()` menghapus file foto **sebelum** resep tersimpan. Kalau save gagal, fotonya sudah terlanjur hilang.

**Solusi.**
- `mutateFormDataBeforeSave()` hanya menyimpan daftar foto yang dibuang ke `$this->removedPhotos`.
- `afterSave()` memanggil `Recipe::deletePhotoFiles($this->removedPhotos)`, yang menghapus file dari disk `recipes`.

**Test baru** dengan `Storage::fake('recipes')`: hapus satu dari dua foto. File itu hilang, foto lain tetap ada.

**Dampak.** Halaman edit resep dan disk `recipes`. Risiko: file tidak terhapus (sampah) bila `afterSave()` tidak terpanggil. Test: test baru di atas.

### R5. Resolusi impor ke service

**Masalah.** `ImportRecipe::import()` menerjemahkan pilihan di langkah "resolve" (pakai data yang ada, buat baru, atau kosongkan) dan mengecek hak membuat data. Itu aturan bisnis impor, bukan urusan halaman.

**Solusi.** `RelationResolver::applyDecisions(array $unresolved, array $choices, ?User $user): array` berisi loop tersebut, dipindah apa adanya. Halaman tinggal: validasi → parse → `applyDecisions()` → `RecipeImporter::import()` → notifikasi.

**Test baru:** id dipilih; buat baru; opsional kosong → `null`; wajib kosong → `ValidationException`; user tanpa hak → 403.

**Dampak.** Halaman impor di admin dan `RelationResolver`. Risiko: aturan hak membuat data (403) atau data opsional kosong berubah. Test: `RecipeJsonImportTest`, `ImportRecipePageTest`, dan test baru.

### R6. Filter resep ke scope model

**Masalah.** `RecipeController::index` (±90 baris) mencampur pembacaan input, query, sorting, dan pagination.

**Solusi.** `Recipe::scopeFilter(Builder $query, array $filters)` untuk quick, complexity, category, dan tags. Controller tinggal membaca dan memvalidasi input (whitelist sort dan complexity), lalu:

```php
Recipe::query()->with([...])->visibleTo(user())->search([...], $search)
    ->filter($filters)->orderBy($sortBy, $sortDirection)->paginate(15)->withQueryString();
```

**Dampak.** Halaman daftar resep (`/`) dan model `Recipe`. Risiko: nilai query string tidak valid (sort, complexity) masuk ke query; halaman di luar rentang. Test: `PublicRecipesViewTest`, ditambah kasus nilai tidak valid.

### R7. Pagination ke view

**Masalah.** Controller menghitung nomor halaman (`$paginationPages`), padahal itu urusan tampilan.

**Solusi.** Buat `resources/views/pagination/recipes.blade.php` dan panggil dengan `{{ $recipes->links('pagination.recipes') }}`. Perhitungan jendela (1, aktif ±2, terakhir, "…") dipindah **apa adanya**.

Jangan pakai `onEachSide` bawaan Laravel: di bawah ±12 halaman, Laravel menampilkan semua nomor sehingga tampilan berubah.

**Dampak.** Halaman daftar resep. Risiko: jendela nomor halaman berubah. Test: `PublicRecipesViewTest`.

### R8. Layout dan komponen Blade

**Masalah.** `recipes/index.blade.php` (297 baris) dan `recipes/show.blade.php` (340 baris) mengulang `<head>`, script dark mode, dan navbar. Baris 1–64 keduanya hampir identik.

**Solusi.**
- `resources/views/components/layouts/app.blade.php` dengan props `title` dan `width` (`max-w-6xl` untuk daftar, `max-w-5xl` untuk detail).
- Komponen: `<x-recipe-card>`, `<x-tag-badge>`, `<x-filter-chip>`, `<x-empty-state>`.
- Markup dipindah **tanpa diubah**. Redesain dilakukan di tahap 3, di atas komponen ini.

**Dampak.** Semua halaman publik (`recipes/index`, `recipes/show`). Risiko: skrip dark mode atau atribut `lang` hilang saat dipindah. Test: `PublicRecipesViewTest`, `PublicRecipeIngredientsTest`, `LocaleSwitchingTest`.

## 4. Tahap 2: Bahasa English dan Indonesia

**Tujuan:** aplikasi hanya mendukung `en` dan `id`. Bahasa Jerman dihapus.

| # | Pekerjaan | File |
|---|---|---|
| L1 | Ganti daftar bahasa menjadi `['en' => 'English', 'id' => 'Bahasa Indonesia']` | `config/app.php` (`locales`) |
| L2 | Hapus terjemahan Jerman | `lang/de.json`, `lang/vendor/filament-forms/de/` |
| L3 | Terjemahkan 145 kunci ke Indonesia | `lang/id.json` (kunci = teks English di `lang/en.json`) |
| L4 | Terjemahan komponen form Filament | `lang/vendor/filament-forms/id/components.php` |
| L5 | Pesan validasi/auth Laravel dalam Indonesia | `ddev artisan lang:publish`, lalu buat `lang/id/{validation,auth,passwords,pagination}.php` |
| L6 | User yang tersimpan dengan `locale = 'de'` dikosongkan | migration baru: `users.locale` `'de'` → `null` |
| L7 | Prompt impor AI dari Jerman ke English | `app/Services/RecipeImport/ImportPromptBuilder.php` |
| L8 | Dokumentasi impor ke English + ringkasan Indonesia | `docs/ai-recipe-import.md` |
| L9 | Label switcher "EN / ID" | `resources/views/partials/locale-switcher.blade.php`, `resources/views/filament/locale-switcher.blade.php` |
| L10 | Pencocokan bentuk jamak saat impor: aturan Jerman → English + Indonesia | `app/Services/RecipeImport/RelationResolver.php` |

**Catatan.**
- `SetLocale` tidak perlu diubah; ia sudah membaca `config('app.locales')`, termasuk preferensi bahasa browser.
- Teks bawaan Filament sudah punya terjemahan `id`.

### L6. Migration data `locale`

- Migration hanya mengubah baris yang `locale = 'de'` menjadi `null`; baris lain tidak disentuh.
- Perubahan ini **tidak dapat dibalik secara otomatis** karena nilai lama tidak disimpan. Tulis itu di komentar migration, dan isi `down()` dengan komentar yang sama (atau no-op), jangan menebak nilai lama.
- Sebelum menjalankannya di lingkungan yang berisi data: `ddev export-db --file=backup.sql.gz` (Laragon: export lewat HeidiSQL).
- Test: pengguna dengan `locale = 'de'` menjadi `null`, pengguna `en` tetap.

### L10. Pencocokan bentuk jamak saat impor

**Masalah.** `RelationResolver::numberForms()` mencocokkan nama bahan dengan aturan jamak bahasa Jerman (`Ei` ↔ `Eier`, akhiran `er`, `en`, `e`, `n`). Setelah aplikasi hanya English dan Indonesia, aturan ini tidak lagi berguna.

**Solusi.** Ganti dengan aturan English dan Indonesia:

| Bahasa | Contoh | Aturan |
|---|---|---|
| English | `eggs` → `egg`, `tomatoes` → `tomato`, `berries` → `berry` | buang `s` / `es`; `ies` → `y`; tambah `s` / `es` |
| Indonesia | `telur-telur` → `telur` | bentuk ulang `x-x` → `x` |

**Test:** `RecipeJsonImportTest::test_it_matches_a_plural_food_to_its_singular` dan `test_it_does_not_fold_a_plural_when_several_rows_match` diganti dari `Ei`/`Eier` ke `egg`/`eggs`; tambah kasus `tomatoes`, `berries`, dan `telur-telur`.

**Test bahasa:** `LocaleSwitchingTest` diganti dari `de` ke `id`; tambah test bahwa `/locale/de` ditolak, dan test untuk migration L6.

## 5. Tahap 3: Redesain UI sesuai Figma

### 5.1 Design tokens

Diambil dari variabel Figma, ditulis di `resources/css/theme.css` (`@theme`) dan diimpor oleh `resources/css/app.css` serta tema Filament.

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `cobalt` | `#2140b8` | header, sidebar admin, warna primary |
| `butter` | `#ffd35a` | tombol utama, item aktif |
| `ink` | `#14203f` | teks utama |
| `muted` | `#56617a` | teks sekunder |
| `line` | `#d9e0e8` | border |
| `enamel` | `#f7f9f8` | latar halaman |
| Font judul | Bricolage Grotesque (ExtraBold) | judul, logo |
| Font teks | Instrument Sans | semua teks lain |

- Font dimuat dari **Bunny Fonts** lewat `<link>` di layout publik dan render hook `HEAD_END` di panel.
- Radius: tombol 8px, field 10px, kartu ±16px.
- Kondisi sebelum: font sistem, belum ada token warna terpusat, panel Filament hanya `Color::Amber`.
- Pertahankan dark mode: aplikasi sudah punya skrip toggle tema. Beri tiap token varian gelap dan cek kontras.

### 5.2 Cara mengerjakan satu layar

1. Buka frame di Figma; ambil desain lewat Figma MCP (`get_design_context`, skill `figma-design-to-code`).
2. Terjemahkan ke Blade + Tailwind proyek. Pakai komponen dari R8; jangan menempel kode React hasil Figma.
3. Aset statis (ikon, foto halaman login) diunduh ke `public/images/`. Foto resep tetap dinamis lewat `recipes.photo`.
4. Bandingkan hasilnya dengan screenshot Figma di 1440 px dan 390 px.

### 5.3 Daftar layar

| # | Bagian | Frame Figma | Pekerjaan |
|---|---|---|---|
| U1 | Token & build | — | `theme.css`, impor di `app.css`, Bunny Fonts |
| U2 | Daftar resep | Recipes – desktop/mobile | Header cobalt (logo, EN/ID, Dark mode, Log in/Backend), judul besar, search, chip "Max. 30 min"; sidebar filter (Difficulty, Category, Tags, Reset); "N recipes" + sort; **kartu unggulan** untuk resep pertama di halaman 1; grid 3 kolom; pagination bergaya Figma; di mobile filter jadi dialog |
| U3 | Deskripsi kartu | — | Accessor `Recipe::excerpt()` = `Str::limit(strip_tags($instructions), 140)` (tanpa kolom database baru) |
| U4 | Detail resep | Recipe detail – desktop/mobile | Tombol Back/Edit (Edit hanya bila `can('update')`), judul + meta + tag, carousel foto (Alpine), panel Ingredients cobalt dengan stepper servings (Alpine `recipeServings` yang ada), langkah Preparation bernomor |
| U5 | Halaman undangan | Public – invitation error 1/2 | Tampilan error/kedaluwarsa |
| U6 | Email undangan | Email – cookbook invitation | `resources/views/mail/cookbook-invitation.blade.php` |
| U7 | Tema Filament | Admin – … , Dialog – … | `ddev artisan make:filament-theme` (panel berid `app`, jadi menghasilkan `resources/css/filament/app/theme.css`), lalu daftarkan path itu di `vite.config.js` dan `->viteTheme()`; `AppPanelProvider`: `colors(['primary' => Color::hex('#2140b8')])`, `brandName('RecipeManager')`, font Instrument Sans; CSS sidebar cobalt + item aktif butter, topbar putih, tombol butter, tabel & modal |
| U8 | Badge kompleksitas | Admin – recipes | Enum `Complexity` mengimplementasikan `HasColor` (Simple butter, Normal cobalt, Difficult ink) |
| U9 | Halaman resource admin | Admin – Recipes/Authors/Cookbooks/Categories/Foods/Units/Ingredient attributes/Tags, Import step 1–4, Profile | Mengikuti tema U7; disesuaikan hanya bila struktur Figma berbeda (urutan kolom, tombol header "Import recipe" + "New recipe", empty state) |
| U10 | Dashboard | Admin – dashboard | `app/Filament/Pages/Dashboard.php` ("Welcome, {nama}" + tombol Import/New recipe); widget `RecipeStats` (resep `visibleTo(user())`, cookbook yang bisa diakses, undangan pending untuk cookbook milik user) dan `LatestRecipes` (5 resep terbaru); ganti `AccountWidget`/`FilamentInfoWidget` |
| U11 | Halaman auth | Admin – log in/register/forgot/reset/verify/log in from invitation | Layout dua kolom: panel foto kiri lewat render hook `SIMPLE_LAYOUT_START` + CSS tema |

**Catatan U7.** Panel ini berid `app` (route `filament.app.*`). Di `release-version` belum ada tema Filament, dan `vite.config.js` hanya memuat `app.css` dan `app.js`. Bila perintah menghasilkan path yang berbeda dari `resources/css/filament/app/theme.css`, pakai path hasil perintah lalu samakan di `vite.config.js`, `->viteTheme()`, dan `architecture-reengineering.md`.

**Catatan branch `main`.** `main` sudah punya tema Filament sendiri (`resources/css/filament/app.css`, font Inter dari Google Fonts). Itu tidak dipakai di sini dan akan berkonflik saat merge nanti; lihat risiko di `architecture-reengineering.md` bagian 7.

**Catatan implementasi U7.** `make:filament-theme` ikut menaikkan versi Tailwind di `package.json` dan `package-lock.json`. Perubahan itu dikembalikan (`git checkout -- package.json package-lock.json`, lalu `npm ci`) karena aturan proyek melarang menambah atau mengubah paket tanpa persetujuan; tema tetap ter-build dengan versi yang ada. Hanya `vite.config.js` (input tema) yang dipertahankan.

**Catatan implementasi U10.** Angka resep dan cookbook di dashboard memakai `RecipeResource::getEloquentQuery()` dan `CookbookResource::getEloquentQuery()`, bukan `visibleTo()`. `visibleTo()` ikut menghitung resep publik milik orang lain yang tidak muncul di daftar admin, sehingga angkanya tidak cocok dengan yang bisa dibuka user.

**Catatan implementasi U5.** Undangan yang tidak valid sudah diarahkan ke daftar resep dengan pesan flash `error`, tetapi pesan itu tidak pernah ditampilkan. Layout publik sekarang menampilkan pesan `error` dan `status` sebagai banner butter di bawah hero, sesuai frame Figma.

**Catatan koordinasi.** `AppPanelProvider.php` ada di `app/`. Perubahannya (warna, font, `brandName`, `viteTheme`) dikerjakan satu orang dan dikabarkan ke pemilik refactor.

**Test:**
- Dashboard tampil, dan angka statistik hanya menghitung data yang boleh dilihat user (U10).
- Halaman login dan register tetap 200, registrasi tetap berjalan (U11).
- Daftar resep menampilkan potongan deskripsi; tombol Edit hanya muncul untuk yang berhak (U3, U4).

Setelah setiap layar: `ddev npm run build` (Laragon: `npm run build`), ditambah tiga perintah di aturan umum.

## 6. Checklist

**Per item**
- [ ] PR diarahkan ke `release-version`
- [ ] Dampak (file, pemanggil, test, risiko) ditulis di deskripsi PR
- [ ] Test penjaga hijau **sebelum** mengubah kode
- [ ] Perubahan dikerjakan sesuai panduan
- [ ] Test baru ditambahkan (bila ada perilaku atau method publik baru)
- [ ] `ddev composer test`, `pint`, `phpstan` hijau (`ddev npm run build` untuk tahap 3); `git status` bersih dari file di luar item
- [ ] Cek manual
- [ ] Status di peta perubahan `architecture-reengineering.md` dicentang (pakai kode item yang sama)

**Dokumen**
- [ ] Bagian 3.2, 3.3, dan tabel metrik (bagian 6) di `architecture-reengineering.md` terisi untuk kolom **Sebelum** (diambil sebelum PR pertama digabungkan) dan **Sesudah**
- [ ] Bagian keterkaitan dengan materi EPL diperiksa ulang setelah semua tahap selesai

**Cek manual akhir**
- [ ] Tamu hanya melihat resep publik; resep privat dan fotonya 404
- [ ] Filter, sort, pagination, stepper servings, dan dark mode berjalan
- [ ] Ganti bahasa EN ↔ ID di halaman publik dan `/admin`; pesan validasi ikut berganti
- [ ] Edit resep: alternatif bahan, pindah grup, hapus foto
- [ ] Impor JSON dengan data baru dan data opsional dikosongkan
- [ ] Dashboard dan halaman login/register sesuai Figma
- [ ] Semua layar dibandingkan dengan Figma di 1440 px dan 390 px
- [ ] `ddev artisan migrate:fresh --seed` berhasil (Laragon: `php artisan migrate:fresh --seed`)
- [ ] Backup database dibuat sebelum migration L6 dijalankan di lingkungan berisi data
- [ ] Workflow CI hijau di Forgejo, dan deploy berhenti bila test gagal
