<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedSlugs;
use App\Models\Concerns\HasPublicationStatus;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasLocalizedSlugs, HasPublicationStatus, HasTranslations, SoftDeletes;

    protected $fillable = [
        'slug',
        'icon',
        'featured',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function media(): MorphToMany
    {
        return $this->morphToMany(Media::class, 'mediaable')
            ->withPivot(['role', 'sort_order'])
            ->orderByPivot('sort_order');
    }

    public function seoMetadata(): MorphMany
    {
        return $this->morphMany(SeoMetadata::class, 'seoable');
    }
}
