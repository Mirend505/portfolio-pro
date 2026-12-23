<?php

namespace App\Models;

class Graphic extends DesignWork
{
    protected $table = 'design_works';

    public function getMorphClass(): string
    {
        return DesignWork::class;
    }
}
