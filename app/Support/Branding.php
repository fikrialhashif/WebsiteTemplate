<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

final class Branding
{
    public static function name(): string
    {
        return (string) Setting::get('branding.app_name', config('app.name'));
    }

    public static function logoUrl(): ?string
    {
        $path = Setting::get('branding.logo_path');

        if (blank($path)) {
            return null;
        }

        return Storage::disk('branding')->url($path);
    }

    public static function storeLogo(UploadedFile $file): string
    {
        $image = (new ImageManager(new Driver))->decodePath($file->getPathname())->scaleDown(1024, 1024);
        $format = function_exists('imagewebp') ? Format::WEBP : Format::PNG;
        $extension = $format === Format::WEBP ? 'webp' : 'png';
        $encoded = $image->encodeUsingFormat($format);
        $path = 'logos/'.Str::uuid().'.'.$extension;

        Storage::disk('branding')->put($path, $encoded->toString());

        return $path;
    }
}
