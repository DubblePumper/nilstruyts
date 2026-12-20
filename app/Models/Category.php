<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['name'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $attributes = ['show_when_empty' => false];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['show_when_empty' => 'boolean'];
    }

    /** @return HasMany<Project, $this> */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'category', 'name');
    }

    protected function name(): Attribute
    {
        return Attribute::set(function (string $name): array {
            $name = Str::squish($name);

            return ['name' => $name, 'normalized_name' => Str::lower($name)];
        });
    }

    public static function resolveName(string $name): string
    {
        return self::query()->where('normalized_name', Str::lower(Str::squish($name)))
            ->firstOrCreate([], ['name' => $name])->name;
    }

    public function saveName(string $name): void
    {
        DB::transaction(function () use ($name): void {
            if ($this->exists) {
                $this->refresh();
            }

            $this->name = $name;
            if ($this->exists && $this->isDirty('name')) {
                Project::query()->where('category', $this->getOriginal('name'))->update(['category' => $this->name]);
                $this->show_when_empty = false;
            }

            $this->save();
        });
    }
}
