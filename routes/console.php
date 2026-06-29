<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('aset:info', function () {
    $this->info('Aset Kendaraan Dinas Laravel Herd');
})->purpose('Menampilkan informasi aplikasi aset kendaraan');
