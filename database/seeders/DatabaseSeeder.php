<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@asetkendaraan.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('navigasi'),
                'role' => 'admin',
            ]
        );

        $settings = [
            'instansi_name' => 'Distrik Navigasi Tipe A Kelas I Palembang',
            'instansi_address' => 'Jl. Blinyu No. 9 Boom Baru, Palembang 30115',
            'instansi_head_name' => '',
            'instansi_head_nip' => '',
            'instansi_phone' => '',
            'instansi_email' => '',
            'app_footer' => 'Sistem Pengendali Aset v1.0',
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
