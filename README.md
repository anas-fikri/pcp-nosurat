# NoSurat v4.0 - Sistem Manajemen Surat

Sistem penomoran dan manajemen surat digital untuk organisasi dengan fitur multi-organization, multi-department, dan role-based access control.

## 🚀 Fitur Utama

- **Penomoran Surat Otomatis** - Format standar dengan counter per departemen per tahun
- **Multi-Organization** - Mendukung banyak organisasi dalam satu sistem
- **Role-Based Access Control** - Super Admin, Admin, dan User dengan akses berbeda
- **Master Data Lengkap** - Organisasi, Departemen, Cabang, Jabatan, Jenis Surat
- **Dashboard Intuitif** - Statistik dan aksi cepat
- **Herozi Admin Template** - UI modern dengan Bootstrap 5

## 📋 Format Penomoran Surat

```
{5 digit nomor urut}/{kode surat}/{kode org}/{kode dept}/{kode cabang}/{bulan romawi}/{tahun}
```

**Contoh:** `00001/SKP/YTP/HRD/JKT/I/2026`

| Komponen | Deskripsi | Contoh |
|----------|-----------|--------|
| Nomor Urut | 5 digit per departemen per tahun | 00001 |
| Kode Surat | 3 huruf jenis surat | SKP |
| Kode Org | 3 huruf organisasi | YTP |
| Kode Dept | 3 huruf departemen | HRD |
| Kode Cabang | 3 huruf cabang | JKT |
| Bulan | Romawi I-XII | I |
| Tahun | 4 digit | 2026 |

## 🔐 Login Credentials

### Default Users

| Role | Email | Password | Akses |
|------|-------|----------|-------|
| **Super Admin** | superadmin@nosurat.com | password | Semua fitur + semua organisasi |
| **Admin** | admin@ytp.co.id | password | Master data + surat (organisasi sendiri) |
| **User** | user@ytp.co.id | password | Surat saja (departemen sendiri) |

## 🛠️ Instalasi

### Prerequisites
- PHP 8.2+
- MySQL 8.0+
- Composer
- Laravel 12.x

### Langkah Instalasi

```bash
# 1. Clone repository
git clone <repo-url> nosurat-v4
cd nosurat-v4

# 2. Install dependencies
composer install

# 3. Copy environment file
cp .env.example .env

# 4. Generate application key
php artisan key:generate

# 5. Konfigurasi database di .env
# DB_DATABASE=nosurat_v4
# DB_USERNAME=root
# DB_PASSWORD=

# 6. Jalankan migrations
php artisan migrate

# 7. Jalankan seeder
php artisan db:seed --class=NoSuratSeeder

# 8. Clear cache
php artisan optimize:clear

# 9. Jalankan server
php artisan serve
```

## 📁 Struktur Project

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/          # Controllers untuk Admin (Master Data)
│   │   │   ├── DashboardController.php
│   │   │   ├── OrganizationController.php
│   │   │   ├── DepartmentController.php
│   │   │   ├── BranchController.php
│   │   │   └── LetterTypeController.php
│   │   └── User/           # Controllers untuk User (Surat)
│   │       ├── DashboardController.php
│   │       ├── LetterController.php
│   │       └── ProfileController.php
│   └── Middleware/
│       ├── AdminOnly.php       # Akses admin saja
│       └── OrganizationScope.php   # Scope per organisasi
├── Models/
│   ├── Organization.php
│   ├── Department.php
│   ├── Branch.php
│   ├── Position.php
│   ├── LetterType.php
│   ├── Letter.php
│   ├── LetterNumberingConfig.php
│   └── User.php
└── Services/
    └── LetterNumberingService.php  # Logic penomoran surat

database/
├── migrations/          # 8 migration files
└── seeders/
    └── NoSuratSeeder.php   # Sample data

resources/views/
├── admin/               # Views untuk Admin
│   ├── dashboard.blade.php
│   ├── organizations/
│   ├── departments/
│   ├── branches/
│   ├── letter-types/
│   └── settings/
├── user/                # Views untuk User
│   ├── dashboard.blade.php
│   ├── letters/
│   └── profile/
└── partials/
    └── sidebar-menu-items.blade.php  # Menu sidebar
```

## 🔗 Routes

### Admin Routes (requires admin access)
| Method | URI | Description |
|--------|-----|-------------|
| GET | /admin/dashboard | Admin Dashboard |
| RESOURCE | /admin/organizations | CRUD Organisasi |
| RESOURCE | /admin/departments | CRUD Departemen |
| RESOURCE | /admin/branches | CRUD Cabang |
| RESOURCE | /admin/letter-types | CRUD Jenis Surat |
| GET | /admin/settings | Pengaturan Sistem |

### User Routes
| Method | URI | Description |
|--------|-----|-------------|
| GET | /user/dashboard | User Dashboard |
| RESOURCE | /user/letters | CRUD Surat |
| POST | /user/letters/preview-number | Preview Nomor Surat |
| GET | /user/profile | Profil User |

## 🎨 Menu System

### User Menu
- Dashboard
- Surat
  - Semua Surat
  - Buat Surat Baru
  - Draft Surat
  - Menunggu Persetujuan
- Profil

### Admin Menu (visible untuk admin/super admin)
- Admin Dashboard
- Master Data
  - Organisasi
  - Departemen
  - Cabang
  - Jenis Surat
- Pengaturan

## 📊 Sample Data

Seeder menyediakan sample data:

**Organisasi:**
- YTP - PT Yapindo Transportama
- PBA - PT Pinastika Berkah Andalan

**Departemen:**
- HRD, Finance, Operations (YTP)
- Administration, Marketing (PBA)

**Cabang:**
- Jakarta (JKT), Surabaya (SBY) - YTP
- Head Office (HBO) - PBA

**Jenis Surat:**
- SKP - Surat Keputusan
- SPT - Surat Perintah Tugas
- MEM - Memo Internal
- SPK - Surat Perintah Kerja

## 🧪 Testing Letter Number

```bash
php artisan tinker
>>> $service = app(App\Services\LetterNumberingService::class);
>>> $result = $service->generateLetterNumber(1, 1, 1, 1, new DateTime());
>>> dd($result['number']);
# Output: "00001/SKP/YTP/HRD/JKT/I/2026"
```

## 📝 Tech Stack

- **Backend:** Laravel 12.x, PHP 8.2+
- **Database:** MySQL 8.0+
- **Frontend:** Herozi Admin Template, Bootstrap 5
- **Icons:** Remix Icons

## 📄 License

MIT License

---

**NoSurat v4.0** - Letter Management System
© 2026 - Built with ❤️ using Laravel
