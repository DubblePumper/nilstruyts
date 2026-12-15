<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

#[Fillable(['brand', 'tagline', 'intro', 'about', 'email', 'phone', 'domain', 'logo', 'portrait', 'showreel'])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    public static function current(): self
    {
        return self::query()->first() ?? new self(File::json(database_path('seeders/portfolio.json'), JSON_THROW_ON_ERROR)['settings']);
    }
}
