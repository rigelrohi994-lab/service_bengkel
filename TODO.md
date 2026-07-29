# Rencana Implementasi - Backend API (CRUD JSON)

## ✅ Completed
- [x] Database connection (Database.php - PDO Singleton)
- [x] Config database.php, app.php, session.php
- [x] `database/migration.sql` - Schema lengkap tabel
- [x] `database/seed.sql` - Data dummy untuk testing
- [x] `bootstrap/autoload.php` - Autoloader PSR-4
- [x] `config/security.php` - Konfigurasi keamanan
- [x] `src/Helpers/SecurityHelper.php` - Helper keamanan
- [x] `.gitignore` - Aturan lengkap
- [x] `src/Models/User.php` - Model User
- [x] `src/Models/Pelanggan.php` - Model Pelanggan
- [x] `src/Models/Kendaraan.php` - Model Kendaraan
- [x] `src/Models/ServiceOrder.php` - Model Service Order
- [x] `src/Models/Transaksi.php` - Model Transaksi
- [x] `src/Core/Database.php` - Koneksi database PDO Singleton
- [x] `src/Core/BaseModel.php` - Base model CRUD
- [x] `src/Core/Controller.php` - Base controller
- [x] `src/Core/Router.php` - Router sederhana
- [x] `src/Core/Session.php` - Session manager
- [x] `src/Core/View.php` - View renderer
- [x] `src/Helpers/AuthHelper.php` - Auth helper
- [x] `src/Helpers/ValidationHelper.php` - Validation helper
- [x] `README.md` - Dokumentasi lengkap + panduan push GitHub

## 🔄 In Progress
- [ ] `src/Models/StokAksesoris.php` - Model untuk tabel stok_aksesoris
- [ ] `src/Helpers/ApiHelper.php` - Helper untuk API (JWT-like token, response)
- [ ] `api/index.php` - Entry point API
- [ ] `routes/api.php` - Daftar route API
- [ ] `src/Controllers/Api/AuthApiController.php` - Auth endpoints
- [ ] `src/Controllers/Api/PelangganApiController.php` - Pelanggan CRUD
- [ ] `src/Controllers/Api/KendaraanApiController.php` - Kendaraan CRUD
- [ ] `src/Controllers/Api/StokAksesorisApiController.php` - Stok aksesoris CRUD
- [ ] `src/Controllers/Api/ServiceApiController.php` - Service order CRUD
- [ ] `src/Controllers/Api/TransaksiApiController.php` - Transaksi CRUD
- [ ] `src/Controllers/Api/DashboardApiController.php` - Dashboard stats

