# Sistem Pemeliharaan Aset Kendaraan Dinas - DISNAV

Laravel Herd project untuk Sistem Pemeliharaan Aset Kendaraan Dinas. Tampilan dibuat mengikuti referensi Google AI Studio/PDF dengan font Arial dan skala compact.

## Perubahan versi ini

- Menu **Dokumen Kendaraan** sudah digabung ke halaman **Kendaraan Dinas** pada bagian **Arsip & Dokumen Legal Kendaraan**.
- Menu terpisah Dokumen Kendaraan di sidebar sudah dihapus.
- Bagian **Konsol Pencadangan Database** di Pengaturan sudah dihapus.
- Data kendaraan, pemegang, dan SK pemegang dimasukkan dari file SK KADISNAV.
- Data pembayaran pajak, pergantian plat/TNKB, STNK, BPKB, KIR, dan kuitansi belum diisi karena membutuhkan bukti resmi.

## Database phpMyAdmin / MySQL

Buat database di phpMyAdmin:

```sql
CREATE DATABASE kendaraan_dinas_disnav CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Pastikan `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kendaraan_dinas_disnav
DB_USERNAME=root
DB_PASSWORD=
```

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan optimize:clear
php artisan migrate:fresh --seed
php artisan storage:link
```

## Login

- Username: `admin`
- Email: `admin@asetkendaraan.test`
- Password: `navigasi`
