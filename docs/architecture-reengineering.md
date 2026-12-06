# Arsitektur RecipeManager: Sebelum dan Sesudah Re-engineering

> **Status:** v5, implementasi selesai di branch `reengineering-version` (belum di-commit). Bagian **SEBELUM** sudah dicocokkan dengan kode di branch **`release-version`**, yang menjadi acuan seluruh re-engineering. Bagian **SESUDAH** adalah arsitektur target yang disepakati tim dan mengikuti [reengineering-guide.md](reengineering-guide.md) (kode item Q, R, L, U). Baseline Q1 diambil 2026-12-06 di Laragon: 216 test lulus, 0 gagal, PHPStan 0 error.
>
> **Catatan branch.** `main` 3 commit lebih maju dari `release-version`: `8ee2938` (CSS Filament di Vite), `d925355` (filter cookbook di daftar resep), dan `0f9898f` (sumber resep, metadata foto, unduh gambar saat impor). Perubahan itu **di luar cakupan** dokumen ini; semua PR re-engineering diarahkan ke `release-version` (lihat risiko di bagian 7).
>
> **Acuan UI:** [Figma RecipeManager](https://www.figma.com/design/2DC9bIPRwr1bEOTOzCo0Nz/Untitled?node-id=0-1)

## 1. Ringkasan

RecipeManager adalah aplikasi manajemen resep berbasis **Laravel 13** dengan dua antarmuka:

- **Halaman publik**: Blade + Tailwind (tanpa Livewire/Flux), menampilkan resep yang dipublikasikan.
- **Backend `/admin`**: **Filament 5** (yang berjalan di atas Livewire 4) untuk semua CRUD, impor resep, registrasi, dan profil.

Lingkungan pengembangan standar proyek adalah **DDEV** (PHP 8.4, nginx-fpm, MariaDB). **Laragon** (PHP 8.4, MySQL) didukung sebagai alternatif lokal; caranya ada di [panduan §1.2](reengineering-guide.md#12-menjalankan-dengan-laragon). Hasil akhir tetap divalidasi CI dengan MariaDB.

Pekerjaan dibagi menjadi tiga jalur dan empat tahap:

| Tahap | Jalur | Fokus | Dampak utama |
|---|---|---|---|
| 0 | Kualitas | Baseline, test hijau, PHPStan bersih, migration portabel, CI sebagai gerbang | Data, kualitas, CI |
| 1 | Refactor | Merapikan struktur tanpa mengubah perilaku (R1–R8) | Lapisan aplikasi dan domain |
| 2 | Bahasa | Hanya English dan Indonesia; bahasa Jerman dihapus (L1–L10) | Lokalisasi, data pengguna, layanan impor |
| 3 | UI | Redesain sesuai Figma: halaman publik, panel admin, dashboard (U1–U11) | Lapisan presentasi, build frontend |

**Urutan kerja:** 0 → 1 → 2 → 3. Tanpa test hijau, refactor dan redesain tidak bisa dibuktikan aman.

**Pembingkaian.** Tahap 0 dan 1 adalah **re-engineering**: memperbaiki struktur dan kemampuan dipelihara tanpa mengubah perilaku (R4 adalah satu-satunya perbaikan bug). Tahap 2 dan 3 adalah **evolusi** sistem di atas fondasi itu: perubahan kebutuhan (bahasa) dan peningkatan tampilan serta fitur dashboard.

| Jenis perubahan (EPL 1) | Item |
|---|---|
| Korektif | Q2, Q3, Q4, R4 |
| Preventif | Q1, Q5, R1, R2, R3, R5, R6, R7, R8 |
| Adaptif | L1–L10 |
| Perfektif | U1–U11 |

## 2. Legenda

| Warna | Arti |
|---|---|
| Abu-abu | Tetap |
| Kuning | Diubah |
| Hijau | Baru |
| Merah muda | Masalah pada kondisi awal |

## 3. Arsitektur SEBELUM (kondisi repo saat ini)

```mermaid
flowchart TB
    classDef same fill:#f3f4f6,stroke:#9ca3af,color:#111827
    classDef issue fill:#fee2e2,stroke:#dc2626,color:#111827

    subgraph Clients["Klien"]
        V["Pengunjung / Anggota<br/>(browser)"]:::same
        A["Pengguna terautentikasi<br/>(browser)"]:::same
    end

    subgraph Build["Build frontend: Vite + Tailwind 4"]
        B1["resources/css/app.css<br/>@theme: hanya breakpoint + alias warna"]:::same
        B3["resources/js/app.js"]:::same
    end

    subgraph App["Aplikasi Laravel 13 (PHP 8.4, DDEV)"]
        subgraph Pub["Antarmuka publik (Blade)"]
            R1["routes/web.php (5 route GET)<br/>/ , recipes/{recipe}, recipes/{recipe}/photos/{filename},<br/>cookbook-invitations/{token}, locale/{locale}"]:::same
            M1["Middleware SetLocale<br/>+ throttle pada undangan"]:::same
            C1["Controllers: RecipeController,<br/>CookbookInvitationController, ProfileController"]:::same
            C1X["RecipeController::index<br/>filter + sort + hitung pagination manual"]:::issue
            U1["Blade: recipes/index, recipes/show,<br/>partials, mail, filament hooks<br/>(markup Tailwind inline, tanpa layout/komponen)"]:::issue
        end

        subgraph Adm["Backend /admin (Filament 5 + Livewire 4)"]
            F1["AppPanelProvider<br/>primary = Amber, tanpa tema kustom"]:::same
            F2["Resources (8): Recipe, Cookbook, Author,<br/>Category, Food, IngredientAttribute, Tag, Unit"]:::same
            F2X["RecipeForm (524 baris)<br/>logika bahan di form, tanpa transaksi"]:::issue
            F2Y["EditRecipe<br/>foto dihapus sebelum resep tersimpan"]:::issue
            F3["Pages: ImportRecipe<br/>aturan resolusi impor di halaman"]:::issue
            F4["Auth: Register, EditProfile"]:::same
        end

        subgraph Dom["Domain dan layanan"]
            D1["Models (13)"]:::same
            D2["Policies (8)<br/>5 policy lookup identik"]:::issue
            S1["Services/CookbookSharing<br/>share, invite, accept"]:::same
            S2["Services/RecipeImport<br/>Validator, Importer, RelationResolver,<br/>Exporter, PromptBuilder"]:::same
            S3["Services/Document + Casts/AsDocuments<br/>foto resep"]:::same
            OB["Observers (6)"]:::same
            LS["Listener AcceptPendingCookbookInvitations<br/>(event Registered / Verified)"]:::same
            ML["Mail: CookbookInvitationMail"]:::same
            D5["Enums, ValueObjects, Traits/Searchable"]:::same
        end

        subgraph I18n["Lokalisasi"]
            LNG["lang/en.json, lang/de.json,<br/>lang/vendor/filament-forms/de<br/>config app.locales = en, de"]:::same
        end
    end

    subgraph Data["Penyimpanan dan proses latar"]
        DB[("MariaDB")]:::same
        FS[("Disk privat 'recipes'<br/>storage/app/private/recipes")]:::same
        SCH["Scheduler: cookbook-invitations:prune (harian)"]:::same
        MIG["Migration 2021_01_26: UPDATE...INNER JOIN<br/>(hanya MySQL/MariaDB)"]:::issue
        ENV[".env.example: DB_CONNECTION=sqlite,<br/>APP_NAME=Laravel"]:::issue
    end

    subgraph Qual["Kualitas dan CI"]
        TST["PHPUnit tests/Feature<br/>baseline: 216 lulus, 0 gagal"]
        STA["PHPStan: 0 error<br/>Pint"]
        CI[".forgejo/workflows/deploy.yml<br/>build + deploy saja, tanpa test"]:::issue
    end

    subgraph Ext["Layanan eksternal"]
        SMTP["Email (SMTP)"]:::same
        AI["Chat AI apa pun (manual, di luar sistem)"]:::same
    end

    V -->|"HTTP GET"| R1
    R1 --> M1 --> C1
    C1 --- C1X
    C1 --> U1
    C1 --> D1
    C1 --> S1
    C1 -->|"foto"| S3
    D2 -.->|"otorisasi"| C1
    D2 -.->|"otorisasi"| F2

    A -->|"HTTP /admin"| F1
    F1 --> F2 & F3 & F4
    F2 --- F2X
    F2 --- F2Y
    F2 --> D1
    F2 -->|"bagikan cookbook"| S1
    F3 --> S2
    S2 --> D1
    F3 -.->|"salin prompt"| AI
    AI -.->|"JSON ditempel manual"| F3

    S1 -->|"Mail::send (sinkron)"| ML --> SMTP
    F4 -->|"Registered"| LS --> S1
    D1 --> OB
    D1 --> DB
    S3 --> FS
    SCH --> DB
    MIG --> DB

    U1 -.->|"teks"| LNG
    F1 -.->|"teks"| LNG
    M1 -.->|"baca daftar bahasa"| LNG

    B1 --> U1
    B3 --> U1
```

### 3.1 Pemetaan folder ke lapisan

| Lapisan | Lokasi | Keterangan |
|---|---|---|
| Presentasi publik | `routes/web.php`, `app/Http/Controllers`, `app/Http/Middleware/SetLocale.php`, `resources/views` | 5 route GET; tidak ada form/POST publik |
| Presentasi admin | `app/Filament/{Resources,Pages,Auth}`, `app/Providers/Filament/AppPanelProvider.php` | Panel `/admin`; semua CRUD dan autentikasi lewat Filament |
| Layanan | `app/Services/CookbookSharing.php`, `app/Services/Document.php`, `app/Services/RecipeImport/*` | Logika berbagi cookbook, foto, dan impor/ekspor JSON sudah terpisah dari UI |
| Domain | `app/Models` (13), `Policies` (8), `Observers` (6), `Listeners`, `Mail`, `Enums`, `ValueObjects`, `Casts`, `Traits` | Otorisasi lewat Policy; `Recipe::visibleTo()` mengatur visibilitas |
| Data | MariaDB, disk `recipes` (privat) | Tabel inti: users, authors, categories, foods, units, ingredient_attributes, ingredient_groups, ingredients, recipes, tags, recipe_tag, cookbooks, cookbook_user, cookbook_invitations. Tabel `ratings`, `rating_criteria`, `media` sudah di-drop |
| Lokalisasi | `lang/{en,de}.json`, `lang/vendor/filament-forms/de/`, `config/app.php` (`locales`) | Dua bahasa: English dan Jerman |
| Build | `vite.config.js`, `resources/css/app.css`, `resources/js/app.js` | Belum ada CSS tema Filament; `vite.config.js` hanya memuat `app.css` dan `app.js` |
| Kualitas | `tests/Feature`, `phpstan.neon`, Pint, `.forgejo/workflows/deploy.yml` | `ddev composer test / pint / phpstan` |
| Dokumentasi | `docs/ai-recipe-import.md` | Dokumen impor masih berbahasa Jerman |

### 3.2 Temuan kondisi awal

1. **Test:** 216 lulus, 0 gagal (634 assertion, 53 detik) di `release-version` sebelum perubahan (Q1, Laragon, 2026-12-06). Angka awal tim (70 gagal, 163 lulus) tidak terulang di branch ini, jadi test sudah bisa dipakai sebagai jaring pengaman sejak awal. Konfirmasi akhir di MariaDB lewat CI (Q5).
2. **PHPStan:** 0 error (214 file). Error `User.php:79` yang dilaporkan tim kemungkinan berasal dari `main`, yang masih memakai `?->`; di `release-version` baris itu sudah `(string) $this->author->name`.
3. **Migration tidak portabel:** `2021_01_26_184911_add_author_id_to_ratings_table` memakai `UPDATE ... INNER JOIN` (MySQL saja), padahal `.env.example` default SQLite, sehingga `migrate:fresh` gagal di SQLite.
4. **`.env.example` tidak sesuai DDEV:** `DB_CONNECTION=sqlite` dan `APP_NAME=Laravel`.
5. **CI tanpa gerbang kualitas:** workflow hanya build dan deploy ke `main`; test, Pint, dan PHPStan tidak dijalankan.
6. **Controller publik gemuk di satu method:** `RecipeController::index` (sekitar 90 baris) mencampur parsing filter, query, dan perhitungan halaman pagination manual.
7. **View publik tanpa layout bersama:** `index.blade.php` (297 baris) dan `show.blade.php` (340 baris) memuat `<head>`, skrip dark mode, navbar, dan kelas Tailwind panjang yang berulang.
8. **Tampilan:** warna netral bawaan (zinc/gray), font sistem (deklarasi font kustom di `app.css` dikomentari), dan panel Filament hanya memakai `Color::Amber`.
9. **Duplikasi dan kelas besar:** lima policy lookup identik (Category, Food, IngredientAttribute, Tag, Unit) dan `RecipeForm` (524 baris) berisi logika domain bahan.
10. **Bug urutan penghapusan foto:** `EditRecipe` menghapus file foto sebelum resep tersimpan.
11. **Bahasa:** hanya `en` dan `de`; dokumen impor dan prompt impor masih berbahasa Jerman.
12. **Dashboard admin kosong:** hanya `AccountWidget` dan `FilamentInfoWidget` bawaan.

### 3.3 Dasar prioritas (bukti)

Prioritas refactor diambil dari ukuran, kerumitan, dan frekuensi perubahan (EPL 8 dan EPL 4), bukan hanya kesan visual. Data di bawah diambil dari `release-version` (60 commit). Churn = jumlah commit yang menyentuh file. Perintah untuk mengambil ulang:

```bash
# file yang paling sering berubah (churn)
git log release-version --format= --name-only | sort | uniq -c | sort -rn | head -15

# churn satu file
git log release-version --format=%h -- app/Filament/Resources/Recipes/Schemas/RecipeForm.php | wc -l

# ukuran file kandidat
find app -name 'RecipeForm.php' -exec wc -l {} +
find app -name 'RecipeController.php' -exec wc -l {} +
wc -l resources/views/recipes/index.blade.php resources/views/recipes/show.blade.php
```

| File atau area | Churn | LOC | Smell | Item |
|---|---|---|---|---|
| `recipes/index.blade.php`, `recipes/show.blade.php` | 12, 11 | 297, 340 | Duplicate Code | R8 |
| `RecipeForm` | 11 | 524 | Large Class, Feature Envy | R3 |
| `RecipeController` (`index` ±90 baris; `show` dan `photo`) | 7 | 149 | Long Method, Duplicate Code | R2, R6, R7 |
| `ImportRecipe` | 2 | 433 | Tanggung jawab bercampur | R5 |
| `EditRecipe` | 2 | 100 | Bug urutan | R4 |
| 5 policy lookup | 1–3 | 57 × 5 = 285 | Duplicate Code | R1 |

Sebagai pembanding, file yang paling sering berubah di seluruh repo adalah `lang/en.json` dan `lang/de.json` (18 commit), `app/Models/Recipe.php` (14), dan `app/Models/User.php` (13).

**Urutan.** Area dengan churn tinggi dan LOC besar (`RecipeForm`, view publik, `RecipeController`) memberi manfaat terbesar. Policy lookup jarang berubah, tapi murah dan aman, jadi dikerjakan pertama (R1) sebagai pemanasan untuk alur test → ubah → test. Smell yang sengaja **tidak** diperbaiki (misalnya lapisan Actions) dicatat di bagian 4.1.

## 4. Arsitektur SESUDAH (target)

```mermaid
flowchart TB
    classDef same fill:#f3f4f6,stroke:#9ca3af,color:#111827
    classDef changed fill:#fef3c7,stroke:#d97706,color:#111827
    classDef added fill:#d1fae5,stroke:#059669,color:#111827

    subgraph Clients["Klien"]
        V["Pengunjung / Anggota"]:::same
        A["Pengguna terautentikasi"]:::same
    end

    subgraph Build["Build frontend: Vite + Tailwind 4"]
        T1["resources/css/theme.css<br/>design tokens: warna, font, radius (U1)"]:::added
        B1["resources/css/app.css<br/>mengimpor theme.css"]:::changed
        B2["resources/css/filament/app/theme.css<br/>make:filament-theme (panel id app)"]:::added
        B3["resources/js/app.js"]:::same
        VC["vite.config.js<br/>+ input tema Filament"]:::changed
    end

    subgraph App["Aplikasi Laravel 13 (PHP 8.4, DDEV atau Laragon)"]
        subgraph Pub["Antarmuka publik (Blade)"]
            R1["routes/web.php"]:::same
            M1["Middleware SetLocale<br/>membaca config app.locales"]:::same
            C1["RecipeController<br/>index ramping: validasi input (whitelist sort),<br/>scope filter, paginator (R2, R6, R7)"]:::changed
            LY["components/layouts/app.blade.php<br/>head, navbar, footer bersama (R8)"]:::added
            UC["Komponen Blade: recipe-card, tag-badge,<br/>filter-chip, empty-state (R8)"]:::added
            PG["views/pagination/recipes.blade.php (R7)"]:::added
            U1["recipes/index, recipes/show,<br/>halaman undangan, email: redesain (U2 sampai U6)"]:::changed
        end

        subgraph Adm["Backend /admin (Filament 5)"]
            F1["AppPanelProvider<br/>viteTheme, warna cobalt, font, brandName (U7)"]:::changed
            F2["Resources (8): kolom, filter, form ditata;<br/>badge Complexity (U8, U9)"]:::changed
            F2X["RecipeForm ramping:<br/>memanggil method model (R3)"]:::changed
            F2Y["EditRecipe: foto dihapus di afterSave (R4)"]:::changed
            F3["ImportRecipe: tampilan 4 langkah;<br/>resolusi lewat service (R5, U9)"]:::changed
            F4["Auth: layout dua kolom (U11)"]:::changed
            DASH["Pages/Dashboard + widget<br/>RecipeStats, LatestRecipes (U10)"]:::added
        end

        subgraph Dom["Domain dan layanan"]
            D1["Models: Recipe (scope filter, nextIngredientPosition,<br/>deletePhotoFiles, excerpt), Ingredient<br/>(syncAlternatives, moveToGroup) dalam transaksi"]:::changed
            LP["Policies/LookupPolicy<br/>kelas dasar 5 policy lookup (R1)"]:::added
            D2["Policies (8)<br/>RecipePolicy::view menerima tamu (R2)"]:::changed
            S1["Services/CookbookSharing"]:::same
            S2["Services/RecipeImport<br/>RelationResolver::applyDecisions;<br/>pencocokan jamak en + id (R5, L10)"]:::changed
            S3["Services/Document"]:::same
            EV["Observers, Listener, Mail"]:::same
        end

        subgraph I18n["Lokalisasi (Tahap 2)"]
            LNG["lang/en.json, lang/id.json (de dihapus),<br/>lang/id/*.php, filament-forms/id<br/>config app.locales = en, id"]:::changed
        end
    end

    subgraph Data["Penyimpanan dan proses latar"]
        DB[("MariaDB")]:::same
        FS[("Disk privat 'recipes'")]:::same
        SCH["Scheduler"]:::same
        MIG["Migration 2021_01_26 portabel (Q3)"]:::changed
        MIG2["Migration baru: users.locale 'de' menjadi null (L6)"]:::added
        ENV[".env.example selaras DDEV (Q4)<br/>mariadb, APP_NAME=RecipeManager"]:::changed
    end

    subgraph Qual["Kualitas dan CI"]
        TST["PHPUnit: 0 gagal<br/>+ test untuk tiap item"]:::changed
        STA["PHPStan 0 error, Pint bersih"]:::changed
        CI[".forgejo/workflows/tests.yml<br/>test + pint + phpstan di setiap push/PR (Q5)"]:::added
        DEP["deploy.yml: job quality,<br/>deploy needs: quality"]:::changed
    end

    subgraph Ext["Layanan eksternal"]
        SMTP["Email (SMTP)"]:::same
        AI["Chat AI (manual), prompt impor English (L7)"]:::changed
        BNY["Bunny Fonts (CDN)<br/>Bricolage Grotesque + Instrument Sans"]:::added
    end

    V --> R1 --> M1 --> C1
    C1 --> U1
    U1 --> LY
    U1 --> UC
    U1 --> PG
    C1 --> D1
    C1 --> S1
    C1 --> S3
    D2 -.->|"otorisasi"| C1
    LP --> D2
    D2 -.->|"otorisasi"| F2

    A --> F1
    F1 --> F2 & F3 & F4 & DASH
    F2 --- F2X
    F2 --- F2Y
    F2 --> D1
    F2 --> S1
    F3 --> S2 --> D1
    DASH --> D1
    AI -.->|"JSON"| F3

    S1 --> EV --> SMTP
    D1 --> DB
    S3 --> FS
    MIG --> DB
    MIG2 --> DB

    U1 -.->|"teks"| LNG
    F1 -.->|"teks"| LNG
    M1 -.->|"baca daftar bahasa"| LNG

    LY -.->|"link font"| BNY
    F1 -.->|"render hook HEAD_END"| BNY

    T1 --> B1
    T1 --> B2
    B1 --> U1
    B3 --> U1
    B2 --> VC --> F1
    DEP -->|"job quality"| TST & STA
    CI --> TST & STA
```

### 4.1 Keputusan desain

- **Tidak menambah lapisan `app/Actions` dan tidak menambah package baru.** Logika bisnis yang kompleks (berbagi cookbook, impor JSON, foto) sudah berada di `app/Services`. Logika bahan dipindah ke model (`Ingredient`, `Recipe`). Lapisan baru hanya menambah abstraksi tanpa masalah yang diselesaikan, dan AI maupun programmer perlu waspada pada abstraksi yang tidak diperlukan.
- **Tidak menambah Form Request untuk route publik.** Semua route publik adalah GET tanpa form; validasi input di backend sudah ditangani form Filament dan `RecipeJsonValidator`. Parameter query pada `index` (sort, complexity) divalidasi dengan whitelist di controller.
- **Foto tetap di disk privat `recipes`** dan dilayani lewat route `recipes.photo` dengan pengecekan policy. Redesain UI tidak boleh memindahkannya ke `public/`.
- **Resep privat tetap menghasilkan 404, bukan 403**, supaya keberadaannya tidak bocor.
- **Tema lewat design tokens.** Satu `theme.css` dipakai oleh halaman publik dan tema Filament supaya warna dan font konsisten.
- **Pagination dipindah apa adanya** ke view, tanpa `onEachSide` bawaan Laravel, supaya tampilan tidak berubah pada tahap refactor.
- **Bahasa hanya `en` dan `id`.** `SetLocale` tidak diubah karena sudah membaca `config('app.locales')`.
- **Acuan kode `release-version`.** Perubahan di `main` tidak ditarik selama re-engineering untuk menghindari konflik di tengah tahap; penggabungan dilakukan terpisah setelah tahap 3.

## 5. Peta perubahan

Kode item sama dengan [reengineering-guide.md](reengineering-guide.md). Kolom **Smell → refactoring** memakai istilah katalog refactoring dari materi EPL; tanda "(padanan)" menunjukkan istilah yang mendekati.

| Kode | Komponen | Sebelum | Sesudah | Smell → refactoring | Jenis (EPL 1) | PIC | Status |
|---|---|---|---|---|---|---|---|
| Q1 | Baseline | Angka awal belum tercatat | Test, PHPStan, LOC, dan churn tercatat (bagian 3.2, 3.3, 6) | — | Preventif | | ✅ |
| Q2 | Test dan PHPStan | 216 lulus, 0 gagal; 0 error (Laragon) | Tetap 0 gagal, 0 error, juga di CI MariaDB | — | Korektif | | ✅ lokal (260/0); CI belum dijalankan |
| Q3 | Migration lama | `UPDATE ... INNER JOIN` (MySQL saja), `dropColumn` tanpa `dropUnique`, `DROP TEMPORARY TABLE` | Subquery portabel di 2021_01_26 dan 5 migration `2025_12_29_*`; `dropUnique` sebelum `dropColumn` di `remove_slug_columns`; `DROP TABLE` di `add_unique_index_to_recipe_tag_table`; `migrate:fresh --seed` lulus di SQLite | — | Korektif | | ✅ |
| Q4 | `.env.example` | sqlite, `APP_NAME=Laravel` | mariadb (DDEV), `APP_NAME=RecipeManager` | — | Korektif | | ✅ |
| Q5 | CI | Hanya build dan deploy | `tests.yml` (test, Pint, PHPStan); deploy `needs: quality` | — | Preventif | | ✅ |
| R1 | Policy lookup | 5 policy identik; relasi dimuat ke memori | `LookupPolicy` + `isInUse()` dengan satu query `EXISTS` | Duplicate Code → Extract Superclass (padanan) | Preventif | | ✅ |
| R2 | Visibilitas resep | Aturan ditulis ulang di `show()` dan `photo()` | `RecipePolicy::view` menerima tamu; `Gate::allows`; tetap 404 | Duplicate Code → Extract Method (padanan) | Preventif | | ✅ |
| R3 | Logika bahan | `RecipeForm` 524 baris berisi logika domain tanpa transaksi | `Ingredient::syncAlternatives/moveToGroup`, `Recipe::nextIngredientPosition`, dalam `DB::transaction` | Large Class, Feature Envy → Move Method | Preventif | | ✅ |
| R4 | Hapus foto | File dihapus sebelum save | Dihapus di `afterSave()` lewat `Recipe::deletePhotoFiles` | Perbaikan bug (bukan refactoring murni) | Korektif | | ✅ |
| R5 | Resolusi impor | Aturan di `ImportRecipe::import()` | `RelationResolver::applyDecisions()` | Long Method → Extract Method (pindah ke service) | Preventif | | ✅ |
| R6 | Filter resep | `index` ±90 baris | `Recipe::scopeFilter` + validasi whitelist di controller | Long Method → Extract Method | Preventif | | ✅ |
| R7 | Pagination | Dihitung di controller | `pagination/recipes.blade.php` | Tanggung jawab bercampur → Move Method ke view (padanan) | Preventif | | ✅ |
| R8 | Layout dan komponen | `<head>`, skrip, navbar diulang di tiap view | `layouts/app` + `recipe-card`, `tag-badge`, `filter-chip`, `empty-state` | Duplicate Code → Extract layout dan komponen (padanan) | Preventif | | ✅ |
| L1–L2 | Daftar bahasa | `en`, `de` | `en`, `id`; terjemahan Jerman dihapus | — | Adaptif | | ✅ |
| L3–L5 | Terjemahan Indonesia | Tidak ada | 166 kunci `lang/id.json` (termasuk kunci UI baru), Filament forms, `lang/id/{auth,pagination,passwords,validation}.php` | — | Adaptif | | ✅ |
| L6 | Data pengguna | `users.locale = 'de'` ada | Migration mengubah `'de'` menjadi `null` | — | Adaptif | | ✅ |
| L7–L8 | Prompt dan dokumentasi impor | Bahasa Jerman | English + ringkasan Indonesia | — | Adaptif | | ✅ |
| L9 | Switcher bahasa | "DE / EN" | "EN / ID" | — | Adaptif | | ✅ |
| L10 | Pencocokan jamak impor | Aturan Jerman | Aturan English + Indonesia | — | Adaptif | | ✅ |
| U1 | Design tokens dan font | zinc/gray, tanpa token terpusat | `theme.css` (cobalt, butter, ink, dan lainnya) + Bunny Fonts | — | Perfektif | | ✅ |
| U2–U3 | Daftar resep | Tampilan netral | Header, filter, kartu unggulan, grid, `Recipe::excerpt()` | — | Perfektif | | ✅ |
| U4 | Detail resep | Tampilan netral | Carousel, panel bahan cobalt, langkah bernomor | — | Perfektif | | ✅ |
| U5–U6 | Undangan dan email | Pesan flash `error` tidak ditampilkan di mana pun; email tema default | Banner butter di bawah hero (layout publik); tema mail `resources/views/mail/recipemanager.css` | — | Perfektif | | ✅ |
| U7–U9 | Tema Filament dan halaman admin | Hanya `Color::Amber` | Tema `resources/css/filament/app/theme.css`, badge kompleksitas, resource dan impor mengikuti Figma | — | Perfektif | | ✅ |
| U10 | Dashboard | `AccountWidget` dan `FilamentInfoWidget` | `Dashboard` + `RecipeStats` + `LatestRecipes`; hitungan resep dan cookbook memakai `getEloquentQuery()` resource-nya, jadi sama dengan daftar di admin | — | Perfektif (fitur baru) | | ✅ |
| U11 | Halaman auth | Standar Filament | Layout dua kolom dengan panel foto | — | Perfektif | | ✅ |

Setiap baris yang mengubah perilaku wajib disertai test baru atau test yang diperbarui di `tests/Feature`.

## 6. Metrik sebelum dan sesudah

Isi kolom **Sebelum** dari branch dasar sebelum PR pertama digabungkan, dan kolom **Sesudah** di akhir. Angka yang sudah diketahui dicantumkan.

| Metrik | Sebelum | Sesudah | Cara mengambil |
|---|---|---|---|
| Test lulus / gagal | 216 / 0 (634 assertion) | 260 / 0 (746 assertion) | `ddev composer test` |
| Pass rate test | 100% (216 dari 216) | 100% (260 dari 260) | lulus dibagi jumlah test dieksekusi |
| Waktu eksekusi test | 53 detik (Laragon) | ±65 detik (Laragon; 44 test lebih banyak) | keluaran `ddev composer test` |
| Error PHPStan | 0 | 0 | `ddev composer phpstan` |
| LOC `RecipeForm` | 524 | 466 | `wc -l` |
| Baris `RecipeController::index` | ±90 | 48 | hitung manual atau `wc -l` pada method |
| LOC `index.blade.php` / `show.blade.php` | 297 / 340 | 177 / 170 (+ layout dan 7 komponen) | `wc -l` |
| LOC `ImportRecipe` / `EditRecipe` | 433 / 100 | 404 / 110 | `wc -l` |
| Policy lookup identik | 5 (total 285 LOC) | 1 kelas dasar (66 LOC) + 5 subclass (15 LOC); total 141 LOC | `ls app/Policies`, `wc -l` |
| Churn kandidat refactor | lihat bagian 3.3 | diukur ulang setelah merge | `git log release-version --format=%h -- <file> \| wc -l` |
| Jumlah smell terdaftar (bagian 3.3) | 6 baris | 6 ditangani | hitung baris tabel 3.3 yang sudah ditangani |
| Bahasa didukung | de, en | en, id | `config/app.php` |
| Gerbang CI sebelum deploy | Tidak ada | test, Pint, PHPStan | `.forgejo/workflows` |

## 7. Risiko dan rollback

| Risiko | Pencegahan | Pemulihan |
|---|---|---|
| Perilaku berubah tanpa disengaja | Test penjaga dijalankan sebelum dan sesudah tiap item; satu item satu commit | `git revert <commit item>` |
| Data `users.locale` berubah (L6) | Migration hanya menyentuh baris `'de'`; backup database sebelum dijalankan di lingkungan berisi data (`ddev export-db --file=backup.sql.gz`) | Pulihkan dari backup. Migration tidak dapat membalik nilai lama secara otomatis, jadi catat itu di `down()` atau komentar migration |
| Foto resep hilang saat save gagal (R4) | Penghapusan dipindah ke `afterSave()` dan diuji dengan `Storage::fake('recipes')` | Foto yang sudah terhapus tidak kembali; sebab itu urutan dibalik |
| Resep privat atau fotonya terlihat tamu (R2, R8, U4) | Tetap 404; test `RecipeVisibilityTest` dan `PublicRecipesViewTest` | `git revert` |
| Deploy kode yang gagal test | Job `deploy` memakai `needs: quality`. Deploy hanya dari `main`, jadi selama re-engineering di `release-version` gerbangnya adalah `tests.yml` | Revert commit, lalu deploy ulang |
| Konflik file bersama (`AppPanelProvider`, `vite.config.js`, `app.css`) | Satu pemilik per file; sinkron dengan `release-version` secara berkala | Resolusi merge terkontrol |
| `ddev composer pint` mengubah file di luar item | Periksa `git status` setelah menjalankan Pint | `git restore <file>` |
| `release-version` tertinggal 3 commit dari `main` | Semua PR diarahkan ke `release-version`; jangan merge `main` di tengah tahap | Merge terpisah setelah tahap 3, dengan resolusi konflik di `RecipeForm`, `recipes/*.blade.php`, `AppPanelProvider`, `vite.config.js`, dan `RecipeImporter` (di `main` sudah ada tema Filament `resources/css/filament/app.css` dan font Inter) |
| Beda lingkungan: Laragon (MySQL 8) dan DDEV/CI (MariaDB) | CI dengan MariaDB jadi acuan akhir | Perbaiki test yang hanya gagal di salah satu lingkungan, dan catat di PR |

## 8. Keterkaitan dengan materi EPL

| Materi | Konsep | Bukti di proyek |
|---|---|---|
| EPL 1 Evolusi | Jenis perubahan, change request → impact analysis | Jenis perubahan per item (bagian 1 dan 5); kolom **Dampak** pada tiap item di panduan |
| EPL 2 Program understanding | Repository mapping, architecture recovery, *Claim → Evidence* | Diagram sebelum, pemetaan folder (3.1), dan bukti pada 3.3 |
| EPL 4 Defect | Metrik sebagai indikator risiko; defect density dan pass rate | Dasar prioritas (3.3) dan tabel metrik (6) |
| EPL 5 Regression testing | Pilih tes berdasarkan dampak, gerbang CI, tes yang dapat dipercaya | Test penjaga per item, CI `needs: quality`, baseline 216 test hijau sebagai jaring pengaman |
| EPL 7 Software repository | Pesan commit spesifik, branch, review, riwayat sebagai bukti | Satu item satu commit dengan kode item; churn dari `git log` |
| EPL 8 Reengineering | Pahami → Nilai → Rencanakan → Ubah → Verifikasi; bertahap, bukan rewrite | Bagian 3 (pahami dan nilai), urutan tahap (rencana), R1–R8 (ubah), test dan CI (verifikasi) |
| Slide AI Refactoring dan Code Smell | Smell → refactoring; validasi lebih dari "kode terlihat bagus" | Kolom Smell → refactoring (5) dan tabel metrik (6) |
| EPL 9 Migrasi | Inventarisasi, risiko, validasi, rollback | Hanya bagian kecil: migration portabel (Q3), migrasi data `locale` (L6), penyelarasan lingkungan (Q4); risiko dan rollback di bagian 7 |

## 9. Cara verifikasi

```bash
ddev start
ddev composer test       # target: 0 gagal
ddev composer pint       # memperbaiki file; periksa git status sesudahnya
ddev composer phpstan    # target: 0 error
ddev artisan migrate:fresh --seed
ddev npm run build
```

Setara di Laragon (persiapan database dan file hosts ada di [panduan §1.2](reengineering-guide.md#12-menjalankan-dengan-laragon)):

```bash
composer test
composer pint
composer phpstan
php artisan migrate:fresh --seed
npm run build
```

Cek manual:

- `/` dan `/recipes/{id}` sebagai tamu: hanya resep yang dipublikasikan yang tampil, foto resep privat menghasilkan 404.
- `/admin` hanya bisa diakses setelah login; registrasi mandiri berjalan.
- Undangan cookbook: email terkirim, tautan undangan menambahkan anggota.
- Ganti bahasa EN ↔ ID di halaman publik dan `/admin`.

## 10. Cara menampilkan diagram

- **GitHub/Forgejo:** Mermaid tampil otomatis.
- **VS Code:** pasang extension `bierner.markdown-mermaid`, lalu `Ctrl+Shift+V`.
