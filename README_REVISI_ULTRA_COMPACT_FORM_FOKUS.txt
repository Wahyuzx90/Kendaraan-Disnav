Revisi Ultra Compact + Form Fokus

Perubahan:
- Ukuran seluruh layout diperkecil lagi untuk browser zoom 100%.
- Sidebar, topbar, font, card, tabel, form, dropdown, tombol, modal, dan detail ikut diperkecil.
- Berlaku untuk semua menu, bukan hanya dashboard.
- Mode form fokus diperkuat: saat drawer form registrasi/edit/input terbuka, sidebar dan topbar disembunyikan dan hanya form yang tampil.
- Data operasional tetap kosong; seeder hanya membuat akun admin dan pengaturan dasar.

Jalankan:
composer install
php artisan optimize:clear
php artisan migrate:fresh --seed
php artisan storage:link

Jika CSS lama masih muncul, buka via InPrivate/Incognito atau hapus cache situs.
