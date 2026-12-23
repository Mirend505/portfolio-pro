<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Media extends Model
{
    use HasTranslations;

    protected $fillable = [
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
        'width',
        'height',
        'variants',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'variants' => 'array',
        ];
    }

    public function projects(): MorphToMany
    {
        return $this->morphedByMany(Project::class, 'mediaable')
            ->withPivot(['role', 'sort_order']);
    }

    public function posts(): MorphToMany
    {
        return $this->morphedByMany(Post::class, 'mediaable')
            ->withPivot(['role', 'sort_order']);
    }

    public function designWorks(): MorphToMany
    {
        return $this->morphedByMany(DesignWork::class, 'mediaable')
            ->withPivot(['role', 'sort_order']);
    }

    public function previewPath(): string
    {
        return $this->variants['thumbnail']['path'] ?? $this->path;
    }
}
