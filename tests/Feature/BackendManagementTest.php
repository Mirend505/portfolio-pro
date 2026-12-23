<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DesignWork;
use App\Models\LocalizedSlug;
use App\Models\Media;
use App\Models\Post;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackendManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_bilingual_project_content(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $tag = Tag::query()->create(['slug' => 'laravel']);

        $response = $this->actingAs($administrator)->post('/admin/content/projects', [
            'status' => 'draft',
            'translations' => [
                'fr' => ['title' => 'Projet de démonstration', 'slug' => 'projet-demo', 'summary' => 'Résumé français.'],
                'en' => ['title' => 'Demonstration project', 'slug' => 'demo-project', 'summary' => 'English summary.'],
            ],
            'tag_ids' => [$tag->id],
            'technologies' => ['Laravel', 'MySQL'],
        ]);

        $response->assertRedirect('/admin/content/projects');

        $project = Project::query()->firstOrFail();
        $this->assertSame('draft', $project->status);
        $this->assertSame('projet-demo', $project->localizedSlug('fr'));
        $this->assertSame('demo-project', $project->localizedSlug('en'));
        $this->assertSame('Projet de démonstration', $project->translated('fr', 'title'));
        $this->assertSame('Demonstration project', $project->translated('en', 'title'));
        $this->assertSame(['Laravel', 'MySQL'], $project->technologies->pluck('name')->all());
        $this->assertTrue($project->tags->contains($tag));
    }

    public function test_published_project_requires_both_locales(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);

        $this->actingAs($administrator)
            ->post('/admin/content/projects', [
                'status' => 'published',
                'translations' => [
                    'fr' => ['title' => 'Projet incomplet', 'slug' => 'projet-incomplet'],
                ],
            ])
            ->assertSessionHasErrors(['translations.en.title', 'translations.en.slug']);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_duplicate_localized_slug_is_rejected_without_partial_content(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);

        $payload = [
            'status' => 'draft',
            'translations' => [
                'fr' => ['title' => 'Original', 'slug' => 'slug-fr'],
                'en' => ['title' => 'Original EN', 'slug' => 'slug-en'],
            ],
        ];

        $this->actingAs($administrator)->post('/admin/content/projects', $payload)->assertRedirect();

        $duplicate = $payload;
        $duplicate['translations']['fr'] = ['title' => 'Autre projet', 'slug' => 'slug-fr'];
        $duplicate['translations']['en'] = ['title' => 'Another project', 'slug' => 'another-project'];

        $this->post('/admin/content/projects', $duplicate)
            ->assertSessionHasErrors('translations.fr.slug');

        $this->assertDatabaseCount('projects', 1);
        $this->assertSame(1, LocalizedSlug::query()->where('locale', 'fr')->where('slug', 'slug-fr')->count());
    }

    public function test_public_project_routes_require_published_localized_content(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $payload = [
            'status' => 'published',
            'translations' => [
                'fr' => ['title' => 'Projet visible', 'slug' => 'projet-visible'],
                'en' => ['title' => 'Visible project', 'slug' => 'visible-project'],
            ],
        ];

        $this->actingAs($administrator)->post('/admin/content/projects', $payload)->assertRedirect();

        $this->get('/fr/projets')->assertOk()->assertSee('Projet visible');
        $this->get('/en/projets')->assertOk()->assertSee('Visible project');
        $this->get('/en/projets/visible-project')->assertOk()->assertSee('Visible project');
        $this->get('/fr/projets/visible-project')->assertNotFound();
    }

    public function test_project_admin_fields_are_published_on_the_bilingual_detail_page(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('portfolio/project-cover.webp', 'cover image');
        $administrator = User::factory()->create(['role' => 'admin']);
        $category = Category::query()->create(['slug' => 'web-apps', 'type' => 'project']);
        $category->translations()->createMany([
            ['locale' => 'fr', 'field' => 'title', 'value' => 'Applications web'],
            ['locale' => 'en', 'field' => 'title', 'value' => 'Web applications'],
        ]);
        $tag = Tag::query()->create(['slug' => 'client-portal']);
        $media = Media::query()->create([
            'disk' => 'public',
            'path' => 'portfolio/project-cover.webp',
            'original_name' => 'project-cover.webp',
            'mime_type' => 'image/webp',
            'size' => 11,
            'width' => 1200,
            'height' => 800,
        ]);
        $media->translations()->createMany([
            ['locale' => 'fr', 'field' => 'alt_text', 'value' => 'Aperçu de l’application'],
            ['locale' => 'en', 'field' => 'alt_text', 'value' => 'Application preview'],
        ]);

        $this->actingAs($administrator)
            ->post('/admin/content/projects', [
                'status' => 'published',
                'category_id' => $category->id,
                'project_url' => 'https://project.example.test',
                'repository_url' => 'https://github.com/example/project',
                'started_at' => '2024-03-01',
                'completed_at' => '2025-02-01',
                'technologies' => ['Laravel', 'MySQL'],
                'tag_ids' => [$tag->id],
                'media_ids' => [$media->id],
                'cover_media_id' => $media->id,
                'translations' => [
                    'fr' => [
                        'title' => 'Projet éditorial',
                        'slug' => 'projet-editorial',
                        'summary' => 'Résumé du projet.',
                        'description' => 'Présentation détaillée.',
                        'context' => 'Contexte professionnel.',
                        'objectives' => 'Objectif principal.',
                        'problems' => 'Problématique initiale.',
                        'solutions' => 'Solution livrée.',
                    ],
                    'en' => [
                        'title' => 'Editorial project',
                        'slug' => 'editorial-project',
                        'summary' => 'Project summary.',
                        'description' => 'Detailed presentation.',
                        'context' => 'Professional context.',
                        'objectives' => 'Primary objective.',
                        'problems' => 'Initial challenge.',
                        'solutions' => 'Delivered solution.',
                    ],
                ],
                'seo' => [
                    'fr' => ['title' => 'SEO projet FR', 'description' => 'Description SEO française.'],
                    'en' => ['title' => 'Project SEO EN', 'description' => 'English SEO description.'],
                ],
            ])
            ->assertRedirect('/admin/content/projects');

        $project = Project::query()->firstOrFail();
        $this->assertSame('Contexte professionnel.', $project->translated('fr', 'context'));
        $this->assertSame('Delivered solution.', $project->translated('en', 'solutions'));
        $this->assertSame('2024-03-01', $project->started_at->toDateString());
        $this->assertSame('cover', $project->media()->firstOrFail()->pivot->role);

        $this->get('/fr/projets/projet-editorial')
            ->assertOk()
            ->assertSee('Présentation détaillée')
            ->assertSee('Objectif principal.')
            ->assertSee('https://project.example.test')
            ->assertSee('Aperçu de l’application')
            ->assertSee('SEO projet FR')
            ->assertSee('Description SEO française.');

        $this->get('/fr/projets?category='.$category->id.'&tag=client-portal')
            ->assertOk()
            ->assertSee('Projet éditorial');

        $this->get('/fr/projets?tag=non-existent-tag')
            ->assertOk()
            ->assertDontSee('Projet éditorial');
    }

    public function test_category_type_must_match_the_project_type(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $category = Category::query()->create([
            'slug' => 'design-identity',
            'type' => 'design',
        ]);

        $this->actingAs($administrator)
            ->post('/admin/content/projects', [
                'status' => 'draft',
                'category_id' => $category->id,
                'translations' => [
                    'fr' => ['title' => 'Projet', 'slug' => 'projet'],
                    'en' => ['title' => 'Project', 'slug' => 'project'],
                ],
            ])
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_administrator_can_create_a_bilingual_post_and_publish_it_in_both_locales(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $category = Category::query()->create([
            'slug' => 'news',
            'type' => 'post',
        ]);

        $this->actingAs($administrator)
            ->post('/admin/content/posts', [
                'status' => 'published',
                'category_id' => $category->id,
                'translations' => [
                    'fr' => ['title' => 'Actualite publiee', 'slug' => 'actualite-publiee', 'content' => 'Contenu francais.'],
                    'en' => ['title' => 'Published update', 'slug' => 'published-update', 'content' => 'English content.'],
                ],
                'seo' => [
                    'fr' => ['title' => 'SEO francais'],
                    'en' => ['title' => 'English SEO'],
                ],
            ])
            ->assertRedirect('/admin/content/posts');

        $post = Post::query()->firstOrFail();

        $this->assertNotNull($post->published_at);
        $this->assertSame('SEO francais', $post->seoMetadata()->where('locale', 'fr')->value('title'));
        $this->get('/fr/actualites/actualite-publiee')->assertOk()->assertSee('Actualite publiee');
        $this->get('/en/actualites/published-update')->assertOk()->assertSee('Published update');
    }

    public function test_public_graphics_gallery_filters_and_opens_uploaded_media(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('portfolio/identity.webp', 'design image');
        Storage::disk('public')->put('portfolio/thumbnails/identity.webp', 'thumbnail image');
        $category = Category::query()->create(['slug' => 'identity', 'type' => 'design']);
        $category->translations()->createMany([
            ['locale' => 'fr', 'field' => 'title', 'value' => 'Identité visuelle'],
            ['locale' => 'en', 'field' => 'title', 'value' => 'Visual identity'],
        ]);
        $tag = Tag::query()->create(['slug' => 'branding']);
        $tag->translations()->createMany([
            ['locale' => 'fr', 'field' => 'title', 'value' => 'Marque'],
            ['locale' => 'en', 'field' => 'title', 'value' => 'Branding'],
        ]);
        $media = Media::query()->create([
            'disk' => 'public',
            'path' => 'portfolio/identity.webp',
            'original_name' => 'identity.webp',
            'mime_type' => 'image/webp',
            'size' => 12,
            'width' => 800,
            'height' => 600,
            'variants' => ['thumbnail' => ['path' => 'portfolio/thumbnails/identity.webp']],
        ]);
        $media->translations()->createMany([
            ['locale' => 'fr', 'field' => 'alt_text', 'value' => 'Composition de marque'],
            ['locale' => 'en', 'field' => 'alt_text', 'value' => 'Brand composition'],
        ]);
        $designWork = DesignWork::query()->create([
            'category_id' => $category->id,
            'slug' => 'brand-composition',
            'status' => 'published',
            'year' => 2025,
        ]);
        $designWork->translations()->createMany([
            ['locale' => 'fr', 'field' => 'title', 'value' => 'Composition de marque'],
            ['locale' => 'en', 'field' => 'title', 'value' => 'Brand composition'],
            ['locale' => 'fr', 'field' => 'description', 'value' => 'Création graphique.'],
            ['locale' => 'en', 'field' => 'description', 'value' => 'Graphic work.'],
        ]);
        $designWork->localizedSlugs()->createMany([
            ['locale' => 'fr', 'slug' => 'composition-marque'],
            ['locale' => 'en', 'slug' => 'brand-composition'],
        ]);
        $designWork->media()->attach($media, ['role' => 'cover', 'sort_order' => 0]);
        $designWork->tags()->attach($tag);

        $this->get('/fr/galerie?category='.$category->id.'&tag=branding')
            ->assertOk()
            ->assertSee('Composition de marque')
            ->assertSee('Identité visuelle')
            ->assertSee('data-lightbox', false)
            ->assertSee('data-lightbox-src="/storage/portfolio/identity.webp"', false)
            ->assertSee('src="/storage/portfolio/thumbnails/identity.webp"', false)
            ->assertSee('alt="Composition de marque"', false);

        $this->get('/fr/galerie?category=999')
            ->assertOk()
            ->assertDontSee('Composition de marque');
    }

    public function test_public_article_markdown_is_rendered_safely_with_related_articles(): void
    {
        $category = Category::query()->create(['slug' => 'journal', 'type' => 'post']);
        $tag = Tag::query()->create(['slug' => 'craft']);
        $article = Post::query()->create([
            'category_id' => $category->id,
            'slug' => 'first-note',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $article->translations()->createMany([
            ['locale' => 'fr', 'field' => 'title', 'value' => 'Première note'],
            ['locale' => 'fr', 'field' => 'summary', 'value' => 'Résumé de la première note.'],
            ['locale' => 'fr', 'field' => 'content', 'value' => "**Texte mis en valeur**\n\n<script>alert('xss')</script>"],
            ['locale' => 'en', 'field' => 'title', 'value' => 'First note'],
        ]);
        $article->localizedSlugs()->createMany([
            ['locale' => 'fr', 'slug' => 'premiere-note'],
            ['locale' => 'en', 'slug' => 'first-note'],
        ]);
        $article->tags()->attach($tag);
        $article->seoMetadata()->create([
            'locale' => 'fr',
            'title' => 'Journal optimisé',
            'description' => 'Description de partage.',
        ]);

        $relatedArticle = Post::query()->create([
            'category_id' => $category->id,
            'slug' => 'second-note',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $relatedArticle->translations()->createMany([
            ['locale' => 'fr', 'field' => 'title', 'value' => 'Deuxième note'],
            ['locale' => 'en', 'field' => 'title', 'value' => 'Second note'],
        ]);
        $relatedArticle->localizedSlugs()->createMany([
            ['locale' => 'fr', 'slug' => 'deuxieme-note'],
            ['locale' => 'en', 'slug' => 'second-note'],
        ]);

        $this->get('/fr/actualites/premiere-note')
            ->assertOk()
            ->assertSee('<strong>Texte mis en valeur</strong>', false)
            ->assertDontSee('<script>alert', false)
            ->assertSee('Deuxième note')
            ->assertSee('Journal optimisé')
            ->assertSee('Description de partage.')
            ->assertSee('content="article"', false)
            ->assertSee('"@type":"Article"', false)
            ->assertSee('"datePublished"', false);

        $this->get('/fr/actualites?category='.$category->id.'&tag=craft')
            ->assertOk()
            ->assertSee('Première note')
            ->assertDontSee('Deuxième note');
    }

    public function test_administrator_can_create_a_translated_content_category(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);

        $this->actingAs($administrator)
            ->post('/admin/content/categories', [
                'type' => 'project',
                'translations' => [
                    'fr' => ['title' => 'Applications web', 'slug' => 'applications-web'],
                    'en' => ['title' => 'Web applications', 'slug' => 'web-applications'],
                ],
            ])
            ->assertRedirect('/admin/content/categories');

        $category = Category::query()->firstOrFail();

        $this->assertSame('project', $category->type);
        $this->assertSame('Applications web', $category->translated('fr', 'title'));
        $this->assertSame('Web applications', $category->translated('en', 'title'));
    }
}
