<?php

namespace App\Models;

use App\Services\SettingService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /** URL gambar QRIS di public/images/qris-washgo.{png,jpg,jpeg,webp}; null bila belum diunggah. */
    public static function qrisUrl(): ?string
    {
        foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
            if (is_file(public_path("images/qris-washgo.$ext"))) {
                return asset("images/qris-washgo.$ext");
            }
        }

        return null;
    }

    /** Pintasan: Setting::read('business_name'). */
    public static function read(string $key, mixed $default = null): mixed
    {
        return app(SettingService::class)->get($key, $default);
    }
}
