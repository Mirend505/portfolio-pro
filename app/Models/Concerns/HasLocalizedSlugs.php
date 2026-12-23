<?php

namespace App\Models\Concerns;

use App\Models\LocalizedSlug;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasLocalizedSlugs
{
    public function localizedSlugs(): MorphMany
    {
        return $this->morphMany(LocalizedSlug::class, 'sluggable');
    }

    public function localizedSlug(string $locale): ?string
    {
        $slugs = $this->relationLoaded('localizedSlugs')
            ? $this->getRelation('localizedSlugs')
            : $this->localizedSlugs()->get();

        return $slugs->firstWhere('locale', $locale)?->slug;
    }
}
