<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 20)->default('editor');
        });

        Schema::table('personal_profiles', function (Blueprint $table): void {
            $table->string('profile_key', 20)->default('primary')->unique();
        });

        Schema::rename('articles', 'posts');
        Schema::rename('graphics', 'design_works');
        Schema::rename('settings', 'site_settings');

        Schema::create('tags', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('taggables', function (Blueprint $table): void {
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('taggable_id');
            $table->string('taggable_type', 100);
            $table->primary(['tag_id', 'taggable_id', 'taggable_type']);
            $table->index(['taggable_type', 'taggable_id']);
        });

        Schema::create('localized_slugs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sluggable_id');
            $table->string('sluggable_type', 100);
            $table->string('locale', 5);
            $table->string('slug', 100);
            $table->timestamps();
            $table->unique(['locale', 'slug']);
            $table->unique(['sluggable_type', 'sluggable_id', 'locale'], 'localized_slugs_owner_locale_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('localized_slugs');
        Schema::dropIfExists('taggables');
        Schema::dropIfExists('tags');

        Schema::rename('site_settings', 'settings');
        Schema::rename('design_works', 'graphics');
        Schema::rename('posts', 'articles');

        Schema::table('personal_profiles', function (Blueprint $table): void {
            $table->dropUnique(['profile_key']);
            $table->dropColumn('profile_key');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('role');
        });
    }
};
