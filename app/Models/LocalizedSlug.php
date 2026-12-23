<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LocalizedSlug extends Model
{
    protected $fillable = [
        'locale',
        'slug',
    ];

    public function sluggable(): MorphTo
    {
        return $this->morphTo();
    }
}
