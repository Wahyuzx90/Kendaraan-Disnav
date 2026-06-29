<?php

namespace App\Support;

use App\Models\VehicleService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AssetNotifications
{
    public const CURRENT_DATE_STR = '2026-06-08';

    public static function anchor(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::CURRENT_DATE_STR)->startOfDay();
    }

    public static function daysUntil($date): ?int
    {
        if (! $date) {
            return null;
        }

        return self::anchor()->diffInDays(CarbonImmutable::parse($date)->startOfDay(), false);
    }

    public static function generate($vehicles, $services = null): Collection
    {
        $services = $services instanceof Collection ? $services : VehicleService::query()->get();
        $items = collect();

        foreach ($vehicles as $vehicle) {
            $label = trim(($vehicle->brand_model ?? '-') . ' (' . ($vehicle->police_number ?? '-') . ')');

            $taxDays = self::daysUntil($vehicle->tax_due_date);
            if ($taxDays !== null && $taxDays <= 30) {
                $severity = 'info';
                $message = '';
                $taxDate = optional($vehicle->tax_due_date)->format('Y-m-d') ?: (string) $vehicle->tax_due_date;

                if ($taxDays < 0) {
                    $severity = 'critical';
                    $message = 'Pajak kendaraan LEWAT JATUH TEMPO (' . abs($taxDays) . ' hari lalu)! Segera lakukan pembayaran.';
                } elseif ($taxDays <= 1) {
                    $severity = 'critical';
                    $message = 'Pajak jatuh tempo BESOK (H-1)! Pajak harus dibayar maksimal tanggal ' . $taxDate . '.';
                } elseif ($taxDays <= 7) {
                    $severity = 'critical';
                    $message = 'Pajak jatuh tempo H-7 (' . $taxDays . ' hari lagi!): Batas pembayaran ' . $taxDate . '.';
                } elseif ($taxDays <= 14) {
                    $severity = 'warning';
                    $message = 'Pajak jatuh tempo H-14 (' . $taxDays . ' hari lagi): Batas pembayaran ' . $taxDate . '.';
                } else {
                    $severity = 'info';
                    $message = 'Pajak jatuh tempo H-30 (' . $taxDays . ' hari lagi): Ingat pembayaran sebelum ' . $taxDate . '.';
                }

                $items->push([
                    'id' => 'tax-' . $vehicle->id . '-' . $taxDays,
                    'type' => 'tax',
                    'type_label' => 'Pajak',
                    'route' => 'tax-payments.index',
                    'severity' => $severity,
                    'vehicle' => $vehicle,
                    'vehicle_id' => $vehicle->id,
                    'vehicle_label' => $label,
                    'days' => $taxDays,
                    'due' => $taxDate,
                    'message' => $message,
                ]);
            }

            $plateDays = self::daysUntil($vehicle->plate_due_date);
            if ($plateDays !== null && $plateDays <= 60) {
                $severity = 'info';
                $message = '';
                $plateDate = optional($vehicle->plate_due_date)->format('Y-m-d') ?: (string) $vehicle->plate_due_date;

                if ($plateDays < 0) {
                    $severity = 'critical';
                    $message = 'Masa berlaku plat nomor (TNKB) LEWAT JATUH TEMPO (' . abs($plateDays) . ' hari)! Segera urus plat baru.';
                } elseif ($plateDays <= 7) {
                    $severity = 'critical';
                    $message = 'Pergantian plat H-7 (' . $plateDays . ' hari lagi!): Segera jadwalkan ke SAMSAT.';
                } elseif ($plateDays <= 14) {
                    $severity = 'critical';
                    $message = 'Pergantian plat H-14 (' . $plateDays . ' hari lagi): Persiapkan berkas TNKB baru.';
                } elseif ($plateDays <= 30) {
                    $severity = 'warning';
                    $message = 'Pergantian plat H-30 (' . $plateDays . ' hari lagi): Ingat masa berlaku plat habis tanggal ' . $plateDate . '.';
                } else {
                    $severity = 'info';
                    $message = 'Pergantian plat H-60 (' . $plateDays . ' hari lagi): Masa berlaku plat habis tanggal ' . $plateDate . '.';
                }

                $items->push([
                    'id' => 'plate-' . $vehicle->id . '-' . $plateDays,
                    'type' => 'plate',
                    'type_label' => 'Plat TNKB',
                    'route' => 'plate-renewals.index',
                    'severity' => $severity,
                    'vehicle' => $vehicle,
                    'vehicle_id' => $vehicle->id,
                    'vehicle_label' => $label,
                    'days' => $plateDays,
                    'due' => $plateDate,
                    'message' => $message,
                ]);
            }

            if (($vehicle->status ?? null) === 'Servis') {
                $items->push([
                    'id' => 'svc-active-' . $vehicle->id,
                    'type' => 'service',
                    'type_label' => 'Servis',
                    'route' => 'services.index',
                    'severity' => 'warning',
                    'vehicle' => $vehicle,
                    'vehicle_id' => $vehicle->id,
                    'vehicle_label' => $label,
                    'days' => 0,
                    'due' => self::CURRENT_DATE_STR,
                    'message' => 'Kendaraan sedang berada di bengkel untuk pemeliharaan/perbaikan.',
                ]);
            }

            $vehicleServices = $services->where('vehicle_id', $vehicle->id)->sortByDesc('service_date')->values();
            if ($vehicleServices->isNotEmpty()) {
                $last = $vehicleServices->first();
                $daysSince = CarbonImmutable::parse($last->service_date)->startOfDay()->diffInDays(self::anchor(), false);
                if ($daysSince >= 180) {
                    $items->push([
                        'id' => 'svc-reminder-' . $vehicle->id,
                        'type' => 'service',
                        'type_label' => 'Servis',
                        'route' => 'services.index',
                        'severity' => 'info',
                        'vehicle' => $vehicle,
                        'vehicle_id' => $vehicle->id,
                        'vehicle_label' => $label,
                        'days' => -$daysSince,
                        'due' => optional($last->service_date)->format('Y-m-d') ?: (string) $last->service_date,
                        'message' => 'Rekomendasi servis berkala: Sudah ' . round($daysSince / 30) . ' bulan (' . $daysSince . ' hari) sejak servis terakhir di ' . $last->workshop_name . '.',
                    ]);
                }
            } else {
                $items->push([
                    'id' => 'svc-none-' . $vehicle->id,
                    'type' => 'service',
                    'type_label' => 'Servis',
                    'route' => 'services.index',
                    'severity' => 'info',
                    'vehicle' => $vehicle,
                    'vehicle_id' => $vehicle->id,
                    'vehicle_label' => $label,
                    'days' => 0,
                    'due' => self::CURRENT_DATE_STR,
                    'message' => 'Belum ada riwayat servis berkala terekam di sistem.',
                ]);
            }
        }

        $rank = ['critical' => 3, 'warning' => 2, 'info' => 1];

        return $items->sort(function ($a, $b) use ($rank) {
            $diff = ($rank[$b['severity']] ?? 0) <=> ($rank[$a['severity']] ?? 0);
            return $diff !== 0 ? $diff : (($a['days'] ?? 0) <=> ($b['days'] ?? 0));
        })->values();
    }
}
