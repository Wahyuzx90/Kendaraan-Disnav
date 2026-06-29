<?php

define('LARAVEL_START', microtime(true));

$autoload = __DIR__.'/../vendor/autoload.php';
if (! file_exists($autoload)) {
    $html = file_get_contents(__DIR__.'/../resources/views/app.blade.php');
    $html = str_replace("{{ asset('css/app.css') }}", 'css/app.css', $html);
    $html = str_replace("{{ asset('js/app.js') }}", 'js/app.js', $html);
    $html = str_replace('{{ csrf_token() }}', '', $html);
    echo $html;
    exit;
}

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require $autoload;

$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Illuminate\Http\Request::capture());
