<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->updateMorphTypes('translations', 'translatable_type', [
            'App\\Models\\Article' => 'App\\Models\\Post',
            'App\\Models\\Graphic' => 'App\\Models\\DesignWork',
        ]);
        $this->updateMorphTypes('mediaables', 'mediaable_type', [
            'App\\Models\\Article' => 'App\\Models\\Post',
            'App\\Models\\Graphic' => 'App\\Models\\DesignWork',
        ]);
        $this->updateMorphTypes('seo_metadata', 'seoable_type', [
            'App\\Models\\Article' => 'App\\Models\\Post',
            'App\\Models\\Graphic' => 'App\\Models\\DesignWork',
        ]);

        DB::table('categories')->where('type', 'article')->update(['type' => 'post']);
        DB::table('categories')->where('type', 'graphic')->update(['type' => 'design']);
    }

    public function down(): void
    {
        $this->updateMorphTypes('translations', 'translatable_type', [
            'App\\Models\\Post' => 'App\\Models\\Article',
            'App\\Models\\DesignWork' => 'App\\Models\\Graphic',
        ]);
        $this->updateMorphTypes('mediaables', 'mediaable_type', [
            'App\\Models\\Post' => 'App\\Models\\Article',
            'App\\Models\\DesignWork' => 'App\\Models\\Graphic',
        ]);
        $this->updateMorphTypes('seo_metadata', 'seoable_type', [
            'App\\Models\\Post' => 'App\\Models\\Article',
            'App\\Models\\DesignWork' => 'App\\Models\\Graphic',
        ]);

        DB::table('categories')->where('type', 'post')->update(['type' => 'article']);
        DB::table('categories')->where('type', 'design')->update(['type' => 'graphic']);
    }

    private function updateMorphTypes(string $table, string $column, array $types): void
    {
        foreach ($types as $from => $to) {
            DB::table($table)->where($column, $from)->update([$column => $to]);
        }
    }
};
