<?php

use Carbon\Carbon;

if (! function_exists('aset_today')) {
    function aset_today(): Carbon
    {
        return Carbon::parse(config('app.asset_today', now()->toDateString()))->startOfDay();
    }
}

if (! function_exists('rupiah')) {
    function rupiah($amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('date_id')) {
    function date_id($date): string
    {
        if (! $date) return '-';
        return Carbon::parse($date)->format('Y-m-d');
    }
}

if (! function_exists('date_form')) {
    function date_form($date): string
    {
        if (! $date) return '';
        return Carbon::parse($date)->format('Y-m-d');
    }
}

if (! function_exists('days_until')) {
    function days_until($date): int
    {
        return aset_today()->diffInDays(Carbon::parse($date)->startOfDay(), false);
    }
}

if (! function_exists('h_label')) {
    function h_label($date): string
    {
        $days = days_until($date);
        if ($days === 0) return 'HARI INI';
        if ($days > 0) return 'H-'.$days;
        return 'LEWAT '.abs($days).' HARI';
    }
}

if (! function_exists('status_class')) {
    function status_class(?string $status): string
    {
        return match ($status) {
            'Aktif' => 'is-green',
            'Servis' => 'is-purple',
            'Rusak / Grounded', 'Rusak/Grounded' => 'is-red',
            default => 'is-muted',
        };
    }
}

if (! function_exists('is_selected')) {
    function is_selected($a, $b): string
    {
        return (string) $a === (string) $b ? 'selected' : '';
    }
}
