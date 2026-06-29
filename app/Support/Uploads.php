<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class Uploads
{
    public static function publicFile(?UploadedFile $file, string $directory): ?array
    {
        if (! $file) {
            return null;
        }

        $destination = public_path($directory);
        if (! is_dir($destination)) {
            mkdir($destination, 0775, true);
        }

        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $name = now()->format('YmdHis').'_'.($base ?: 'berkas').'.'.$file->getClientOriginalExtension();
        $file->move($destination, $name);
        $path = trim($directory, '/').'/'.$name;

        return [
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'size' => self::humanSize($file->getSize()),
        ];
    }

    public static function humanSize(?int $bytes): string
    {
        if (! $bytes) {
            return '0 KB';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $value = $bytes;
        $i = 0;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }

        return round($value, $i === 0 ? 0 : 1).' '.$units[$i];
    }
}
