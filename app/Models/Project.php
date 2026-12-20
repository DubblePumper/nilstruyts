<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Fillable(['title', 'category', 'role', 'description', 'image', 'video', 'year', 'status', 'is_published'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    public const int GALLERY_LIMIT = 40;

    protected $attributes = ['is_published' => false, 'gallery' => '[]', 'sort_order' => 0];

    public function coverImage(): ?string
    {
        return $this->image ?? collect($this->gallery)->first()['url'] ?? null;
    }

    protected static function booted(): void
    {
        static::saving(function (self $project): void {
            if ($project->isDirty('category')) {
                $project->category = Category::resolveName($project->category);
            }
        });

        static::creating(function (self $project): void {
            $project->sort_order = self::query()->max('sort_order') + 1;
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
            'gallery' => 'array',
            'sort_order' => 'integer',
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

    /** @param Builder<Project> $query */
    #[Scope]
    protected function inDisplayOrder(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    public function moveToPosition(int $position): void
    {
        DB::transaction(function () use ($position): void {
            $this->refresh();
            $target = self::query()->inDisplayOrder()->offset($position - 1)->value('sort_order');
            if ($target === null) {
                throw ValidationException::withMessages(['position' => 'Die plaats bestaat niet meer. Vernieuw de lijst en probeer opnieuw.']);
            }

            $current = $this->sort_order;
            if ($current === $target) {
                return;
            }

            $between = self::query()->whereKeyNot($this->id)
                ->whereBetween('sort_order', [min($current, $target), max($current, $target)]);
            if ($current > $target) {
                $between->increment('sort_order');
            } else {
                $between->decrement('sort_order');
            }

            $this->sort_order = $target;
            $this->save();
        }, 3);
    }
}
