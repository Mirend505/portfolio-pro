<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\PersonalProfile;
use App\Models\Post;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_in_french(): void
    {
        $paths = [
            '/fr',
            '/fr/a-propos',
            '/fr/competences',
            '/fr/projets',
            '/fr/services',
            '/fr/galerie',
            '/fr/actualites',
            '/fr/contact',
            '/fr/mentions-legales',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_public_pages_render_in_english(): void
    {
        $paths = [
            '/en',
            '/en/a-propos',
            '/en/competences',
            '/en/projets',
            '/en/services',
            '/en/galerie',
            '/en/actualites',
            '/en/contact',
            '/en/mentions-legales',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_public_pages_render_localized_metadata_and_alternates(): void
    {
        $response = $this->get('/fr/projets');
        $response
            ->assertOk()
            ->assertSee('<title>Projets web | Personal Portfolio</title>', false)
            ->assertSee('<meta name="description" content="Projets web publiés, leur contexte, leurs objectifs et les solutions présentées.">', false)
            ->assertSee('<link rel="canonical" href="http://localhost:8000/fr/projets">', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="http://localhost:8000/en/projets">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="http://localhost:8000/fr/projets">', false)
            ->assertSee('"@type":"WebPage"', false);

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);

        $structuredData = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('https://schema.org', $structuredData['@context']);
        $this->assertSame('http://localhost:8000/fr', $structuredData['@graph'][0]['url']);
        $this->assertSame('WebPage', $structuredData['@graph'][1]['@type']);
    }

    public function test_project_detail_uses_translated_slugs_for_alternates_and_breadcrumbs(): void
    {
        $project = Project::query()->create([
            'slug' => 'projet-fr',
            'status' => 'published',
        ]);
        $project->translations()->createMany([
            ['locale' => 'fr', 'field' => 'title', 'value' => 'Projet bilingue'],
            ['locale' => 'en', 'field' => 'title', 'value' => 'Bilingual project'],
            ['locale' => 'fr', 'field' => 'summary', 'value' => 'Résumé du projet.'],
            ['locale' => 'en', 'field' => 'summary', 'value' => 'Project summary.'],
        ]);
        $project->localizedSlugs()->createMany([
            ['locale' => 'fr', 'slug' => 'projet-fr'],
            ['locale' => 'en', 'slug' => 'project-en'],
        ]);

        $this->get('/fr/projets/projet-fr')
            ->assertOk()
            ->assertSee('<link rel="alternate" hreflang="en" href="http://localhost:8000/en/projets/project-en">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="http://localhost:8000/fr/projets/projet-fr">', false)
            ->assertSee('aria-label="Fil d’Ariane"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_project_page_does_not_advertise_an_unavailable_translation(): void
    {
        $project = Project::query()->create([
            'slug' => 'projet-fr',
            'status' => 'published',
        ]);
        $project->translations()->create([
            'locale' => 'fr',
            'field' => 'title',
            'value' => 'Projet uniquement français',
        ]);
        $project->localizedSlugs()->create([
            'locale' => 'fr',
            'slug' => 'projet-fr',
        ]);

        $this->get('/fr/projets/projet-fr')
            ->assertOk()
            ->assertSee('<link rel="alternate" hreflang="fr"', false)
            ->assertDontSee('hreflang="en"', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="http://localhost:8000/fr/projets/projet-fr">', false)
            ->assertSee('<span aria-disabled="true">EN</span>', false);
    }

    public function test_profile_schema_uses_only_saved_profile_information(): void
    {
        $profile = PersonalProfile::query()->create([
            'profile_key' => 'primary',
            'full_name' => 'Portfolio Owner',
            'email' => 'owner@example.test',
        ]);
        $profile->translations()->create([
            'locale' => 'fr',
            'field' => 'headline',
            'value' => 'Développeur full-stack',
        ]);

        $this->get('/fr/a-propos')
            ->assertOk()
            ->assertSee('"@type":"ProfilePage"', false)
            ->assertSee('"@type":"Person"', false)
            ->assertSee('"name":"Portfolio Owner"', false)
            ->assertSee('"email":"mailto:owner@example.test"', false)
            ->assertDontSee('sameAs', false);
    }

    public function test_sitemap_lists_indexable_localized_content_and_omits_drafts_and_noindex_locales(): void
    {
        $project = Project::query()->create([
            'slug' => 'published-project',
            'status' => 'published',
        ]);
        $project->translations()->createMany([
            ['locale' => 'fr', 'field' => 'title', 'value' => 'Projet publié'],
            ['locale' => 'en', 'field' => 'title', 'value' => 'Published project'],
        ]);
        $project->localizedSlugs()->createMany([
            ['locale' => 'fr', 'slug' => 'projet-publie'],
            ['locale' => 'en', 'slug' => 'published-project'],
        ]);
        $project->seoMetadata()->create([
            'locale' => 'fr',
            'robots' => 'noindex, nofollow',
        ]);

        $draft = Project::query()->create([
            'slug' => 'draft-project',
            'status' => 'draft',
        ]);
        $draft->translations()->createMany([
            ['locale' => 'fr', 'field' => 'title', 'value' => 'Projet brouillon'],
            ['locale' => 'en', 'field' => 'title', 'value' => 'Draft project'],
        ]);
        $draft->localizedSlugs()->createMany([
            ['locale' => 'fr', 'slug' => 'projet-brouillon'],
            ['locale' => 'en', 'slug' => 'draft-project'],
        ]);

        $post = Post::query()->create([
            'slug' => 'public-post',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $post->translations()->createMany([
            ['locale' => 'fr', 'field' => 'title', 'value' => 'Article publié'],
            ['locale' => 'en', 'field' => 'title', 'value' => 'Published article'],
        ]);
        $post->localizedSlugs()->createMany([
            ['locale' => 'fr', 'slug' => 'article-publie'],
            ['locale' => 'en', 'slug' => 'published-article'],
        ]);
        $scheduledPost = Post::query()->create([
            'slug' => 'scheduled-post',
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);
        $scheduledPost->translations()->createMany([
            ['locale' => 'fr', 'field' => 'title', 'value' => 'Article programmé'],
            ['locale' => 'en', 'field' => 'title', 'value' => 'Scheduled article'],
        ]);
        $scheduledPost->localizedSlugs()->createMany([
            ['locale' => 'fr', 'slug' => 'article-programme'],
            ['locale' => 'en', 'slug' => 'scheduled-article'],
        ]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('http://localhost:8000/fr', false)
            ->assertSee('http://localhost:8000/en/projets/published-project', false)
            ->assertDontSee('http://localhost:8000/fr/projets/projet-publie', false)
            ->assertDontSee('draft-project', false)
            ->assertDontSee('scheduled-article', false)
            ->assertSee('http://localhost:8000/fr/actualites/article-publie', false)
            ->assertSee('hreflang="en"', false);
    }

    public function test_robots_endpoint_points_to_the_generated_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /admin', false)
            ->assertSee('Sitemap: http://localhost:8000/sitemap.xml', false);
    }

    public function test_contact_form_rejects_an_empty_payload(): void
    {
        $this->post('/fr/contact', [])
            ->assertSessionHasErrors(['name', 'email', 'message']);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_valid_contact_form_records_a_message(): void
    {
        $response = $this->post('/fr/contact', [
            'name' => 'Test Contact',
            'email' => 'contact@example.test',
            'phone' => '+33 1 23 45 67 89',
            'subject' => 'Question de démonstration',
            'message' => 'Ceci est un message de test suffisamment détaillé.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('contact_success', true);

        $message = ContactMessage::query()->first();

        $this->assertNotNull($message);
        $this->assertSame('Test Contact', $message->name);
        $this->assertSame('contact@example.test', $message->email);
        $this->assertSame('fr', $message->locale);
        $this->assertSame('new', $message->status);
    }

    public function test_honeypot_field_rejects_submission(): void
    {
        $this->post('/fr/contact', [
            'name' => 'Test Contact',
            'email' => 'contact@example.test',
            'message' => 'Ceci est un message de test suffisamment détaillé.',
            'website' => 'https://spam.example',
        ])->assertSessionHasErrors('website');

        $this->assertDatabaseCount('contact_messages', 0);
    }
}
