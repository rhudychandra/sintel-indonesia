PT Sinar Telekom Indonesia - Inventory (Minimal Backend)

Instruksi singkat untuk menjalankan project lokal dengan XAMPP (PHP + MySQL).

1. Tempatkan folder `sintel-indonesia` di folder htdocs XAMPP (sudah ada di repo ini).
2. Buat database dan tabel menggunakan file SQL: `db/schema.sql`.

Contoh menggunakan terminal MySQL (root tanpa password di XAMPP):

```bash
# masuk ke mysql
mysql -u root
# jalankan SQL
source /Applications/XAMPP/xamppfiles/htdocs/sintel-indonesia/db/schema.sql
```

3. Periksa konfigurasi database di `api/db.php` dan sesuaikan `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` jika perlu.
4. Buka di browser: http://localhost/sintel-indonesia/

API endpoints:
- `api/ping.php` - health check
- `api/login.php` - POST username,password -> JSON session
- `api/logout.php` - GET -> destroy session
- `api/stock.php` - GET/POST stock entries
- `api/sales.php` - GET/POST sales entries

Keamanan: ini contoh minimal untuk pengembangan lokal. Jangan gunakan konfigurasi ini di production tanpa perbaikan keamanan (CSRF, password hashing, prepared statements sudah digunakan, input validation, HTTPS, dsb.).
