<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait HasPublicationStatus
{
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', 'archived');
    }

    public function scopeAvailableIn(Builder $query, string $locale): Builder
    {
        return $query
            ->whereHas('translations', function (Builder $translationQuery) use ($locale): void {
                $translationQuery
                    ->where('locale', $locale)
                    ->where('field', 'title')
                    ->whereNotNull('value')
                    ->where('value', '!=', '');
            })
            ->whereHas('localizedSlugs', function (Builder $slugQuery) use ($locale): void {
                $slugQuery->where('locale', $locale);
            });
    }
}
