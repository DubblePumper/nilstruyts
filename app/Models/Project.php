<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['title', 'category', 'role', 'description', 'image', 'video', 'year', 'status', 'is_published'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $attributes = ['is_published' => false];

    protected static function booted(): void
    {
        static::creating(function (self $project): void {
            $base = rtrim(substr(Str::slug($project->title), 0, 225), '-');
            if ($base === '') {
                $base = 'project';
            }

            $slug = $base;
            $counter = 2;

            while (self::query()->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$counter++;
            }

            $project->slug = $slug;
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'year' => 'integer',
        ];
    }

    /** @param Builder<Project> $query */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }
}
