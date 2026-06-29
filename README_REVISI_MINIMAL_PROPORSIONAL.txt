REVISI MINIMAL PROPORSIONAL

Perubahan ukuran diterapkan ke seluruh layout, bukan hanya dashboard:
- Sidebar diperkecil menjadi sekitar 220px.
- Topbar diperkecil menjadi sekitar 54px.
- Font dasar menjadi sekitar 12px.
- Menu sidebar, tombol, dropdown, form, tabel, card dashboard, card kendaraan, modal detail, dan form input ikut diperkecil.
- Mode form tetap fokus: ketika form registrasi/edit/input terbuka, sidebar dan topbar disembunyikan.
- Data operasional tetap kosong setelah migrate:fresh --seed; hanya akun admin dan setting dasar.

Setelah ekstrak jalankan:
composer install
php artisan optimize:clear
php artisan migrate:fresh --seed
php artisan storage:link

Jika CSS lama masih muncul di browser, buka InPrivate/Incognito atau hapus cache situs dari Site Settings.
