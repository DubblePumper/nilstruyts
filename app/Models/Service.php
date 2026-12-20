<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'description'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    /** @param Builder<Service> $query */
    #[Scope]
    protected function inDisplayOrder(Builder $query): void
    {
        $query->orderByRaw('case when lower(title) = ? then 0 else 1 end', ['fotografie'])->orderBy('id');
    }

    public function icon(): string
    {
        return match (mb_strtolower($this->title)) {
            'fotografie', 'fotoreportage' => 'photo',
            'camerawerk' => 'camera',
            'videomontage' => 'cut',
            'liveproductie' => 'live',
            default => 'film',
        };
    }
}
