<?php

namespace App\Models;

class Article extends Post
{
    protected $table = 'posts';

    public function getMorphClass(): string
    {
        return Post::class;
    }
}
